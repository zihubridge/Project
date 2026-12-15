<?php

namespace App\Services\Swap;

use App\Models\BlockchainNetwork;
use App\Models\CryptoAsset;
use App\Models\ProviderSupportedAsset;
use App\Models\SwapProvider;
use App\Services\Providers\Contracts\SwapExecutionProviderInterface;
use App\Services\Providers\SwapProviderRegistry;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CatalogSyncService
{
    public const CACHE_KEY_NETWORKS = 'swap_catalog:networks:v1';

    public function __construct(
        private readonly SwapProviderRegistry $registry,
    ) {}

    /**
     * Synchronize the supported networks and assets from the active execution provider(s).
     *
     * @return array{providers_synced: int, networks_upserted: int, assets_upserted: int, failed: array<string, string>}
     */
    public function syncAllProviders(): array
    {
        $providersSynced = 0;
        $networksUpserted = 0;
        $assetsUpserted = 0;

        $failed = [];

        // One provider being down (e.g. NEAR 1Click HTTP 521) must not stop the others from syncing.
        // Its existing catalog rows are left untouched.
        foreach ($this->registry->all() as $slug => $providerService) {
            try {
                $stats = $this->syncProvider($providerService);
                \App\Services\Providers\ProviderHealth::record($slug);
            } catch (\Throwable $e) {
                \App\Services\Providers\ProviderHealth::record($slug, $e);
                $failed[$slug] = $e->getMessage();
                Log::warning("Catalog sync failed for provider {$slug}", ['error' => $e->getMessage()]);
                continue;
            }
            $providersSynced++;
            $networksUpserted += $stats['networks_upserted'];
            $assetsUpserted += $stats['assets_upserted'];
        }

        Cache::forget(self::CACHE_KEY_NETWORKS);

        if ($providersSynced === 0 && !empty($failed)) {
            throw new \RuntimeException(implode(' | ', array_map(fn ($k, $v) => "{$k}: {$v}", array_keys($failed), $failed)));
        }

        return [
            'providers_synced' => $providersSynced,
            'networks_upserted' => $networksUpserted,
            'assets_upserted' => $assetsUpserted,
            'failed' => $failed,
        ];
    }

    /**
     * @return array{networks_upserted: int, assets_upserted: int}
     */
    public function syncProvider(SwapExecutionProviderInterface $providerService): array
    {
        $assets = $providerService->fetchSupportedAssets();
        $now = Carbon::now();

        return DB::transaction(function () use ($providerService, $assets, $now) {
            $providerModel = SwapProvider::updateOrCreate(
                ['slug' => $providerService->getProviderSlug()],
                [
                    'display_name' => $providerService->getDisplayName(),
                    'driver_class' => $providerService::class,
                    'is_enabled' => true,
                    'last_catalog_synced_at' => $now,
                ]
            );

            $seenProviderAssetIds = [];
            $networkCache = [];
            $assetsCount = 0;

            foreach ($assets as $assetDto) {
                if (!isset($networkCache[$assetDto->networkSlug])) {
                    $meta = ChainMetadataCatalog::resolveNetworkMetadata($assetDto->networkSlug);

                    $network = BlockchainNetwork::updateOrCreate(
                        ['slug' => $assetDto->networkSlug],
                        [
                            'display_name' => $assetDto->networkDisplayName ?: $meta['display_name'],
                            'chain_family' => $assetDto->chainFamily ?: $meta['chain_family'],
                            'native_symbol' => $meta['native_symbol'],
                            'evm_chain_id' => $meta['evm_chain_id'],
                            'requires_memo_or_tag' => $meta['requires_memo_or_tag'],
                            'address_regex' => $meta['address_regex'],
                            'explorer_tx_url_pattern' => $meta['explorer_tx_url_pattern'],
                            'explorer_address_url_pattern' => $meta['explorer_address_url_pattern'],
                            'is_enabled' => true,
                        ]
                    );

                    $networkCache[$assetDto->networkSlug] = $network;
                }

                /** @var BlockchainNetwork $network */
                $network = $networkCache[$assetDto->networkSlug];

                $attributes = [
                    'display_name' => $assetDto->displayName,
                    'is_native' => $assetDto->isNative,
                    'decimals' => $assetDto->decimals,
                    'is_enabled' => true,
                ];

                // Providers without prices (e.g. Relay) must not wipe the price another provider set.
                if ($assetDto->priceUsd !== null) {
                    $attributes['current_price_usd'] = $assetDto->priceUsd;
                    $attributes['price_updated_at'] = $assetDto->priceUpdatedAt ? Carbon::parse($assetDto->priceUpdatedAt) : $now;
                }

                // NEAR Intents /v0/tokens has no icon field. Use the provider icon if it ever sends one,
                // otherwise a static symbol-based icon below. Never overwrite an existing logo (e.g. set in admin) with null.
                if ($assetDto->logoUrl) {
                    $attributes['logo_url'] = $assetDto->logoUrl;
                }

                $cryptoAsset = CryptoAsset::updateOrCreate(
                    [
                        'blockchain_network_id' => $network->id,
                        'symbol' => $assetDto->symbol,
                        'contract_or_issuer' => $assetDto->contractOrIssuer,
                    ],
                    $attributes
                );

                // Fill missing logos, and replace the old third-party PNG links (most of them 404).
                if (empty($cryptoAsset->logo_url) || self::isLegacyLogoUrl($cryptoAsset->logo_url)) {
                    $logo = self::symbolLogoUrl($assetDto->symbol)
                        ?? ($network->slug === 'near' ? $this->nearTokenIcon((string) $assetDto->contractOrIssuer, $assetDto->symbol) : null);
                    $cryptoAsset->forceFill(['logo_url' => $logo])->save();
                }

                ProviderSupportedAsset::updateOrCreate(
                    [
                        'swap_provider_id' => $providerModel->id,
                        'provider_asset_id' => $assetDto->providerAssetId,
                    ],
                    [
                        'crypto_asset_id' => $cryptoAsset->id,
                        'provider_chain_key' => $assetDto->networkSlug,
                        'is_active' => true,
                        'provider_metadata_json' => $assetDto->rawMetadata,
                        'last_seen_at' => $now,
                    ]
                );

                $seenProviderAssetIds[] = $assetDto->providerAssetId;
                $assetsCount++;
            }

            $this->shareLogosAcrossChains();

            if (!empty($seenProviderAssetIds)) {
                ProviderSupportedAsset::where('swap_provider_id', $providerModel->id)
                    ->whereNotIn('provider_asset_id', $seenProviderAssetIds)
                    ->update(['is_active' => false]);
            }

            return [
                'networks_upserted' => count($networkCache),
                'assets_upserted' => $assetsCount,
            ];
        });
    }

    /**
     * Self-hosted coin icon (public/assets/coins/{symbol}.svg), or null when we have none.
     */
    public static function symbolLogoUrl(string $symbol): ?string
    {
        $key = self::symbolKey($symbol);
        if ($key === '') {
            return null;
        }

        return file_exists(public_path("assets/coins/{$key}.svg")) ? "/assets/coins/{$key}.svg" : null;
    }

    /**
     * "$WIF" -> wif, "USDC(DEPRECATED)" -> usdc, "XPL_" -> xpl, "wNEAR" -> near.
     */
    public static function symbolKey(string $symbol): string
    {
        $s = strtolower(trim($symbol));
        $s = preg_replace('/\s*\(.*\)\s*$/', '', $s);
        $s = rtrim(ltrim($s, '$'), '_');
        $s = preg_replace('/\.e$/', '', $s);
        $s = $s === 'wnear' ? 'near' : $s;

        return preg_replace('/[^a-z0-9_-]/', '', $s) ?? '';
    }

    public static function isLegacyLogoUrl(?string $url): bool
    {
        return $url !== null && str_contains($url, 'cryptocurrency-icons');
    }

    /**
     * NEAR fungible tokens carry their own icon in ft_metadata (usually a data: URI).
     * It is saved once as public/assets/coins/{symbol}.svg and the local path is returned.
     */
    private function nearTokenIcon(string $contract, string $symbol): ?string
    {
        $key = self::symbolKey($symbol);
        if ($key === '' || $contract === '' || !preg_match('/^[a-z0-9._-]{2,64}$/', $contract)) {
            return null;
        }

        $icon = Cache::remember('near_ft_icon:v1:' . $contract, now()->addDays(7), function () use ($contract) {
            try {
                $res = Http::timeout(6)->post(config('services.near.rpc_url', 'https://free.rpc.fastnear.com'), [
                    'jsonrpc' => '2.0',
                    'id' => 'zb',
                    'method' => 'query',
                    'params' => [
                        'request_type' => 'call_function',
                        'finality' => 'final',
                        'account_id' => $contract,
                        'method_name' => 'ft_metadata',
                        'args_base64' => base64_encode('{}'),
                    ],
                ]);
                $bytes = $res->json('result.result');
                if (!is_array($bytes)) {
                    return '';
                }
                $meta = json_decode(implode(array_map('chr', $bytes)), true);

                return is_array($meta) ? (string) ($meta['icon'] ?? '') : '';
            } catch (\Throwable $e) {
                Log::info('NEAR ft_metadata icon lookup failed', ['contract' => $contract, 'error' => $e->getMessage()]);

                return '';
            }
        });

        if (!preg_match('#^data:image/(png|jpeg|jpg|webp|gif|svg\+xml)(;base64)?,#i', $icon) || strlen($icon) > 120000) {
            return (str_starts_with($icon, 'https://') && strlen($icon) <= 191) ? $icon : null;
        }

        // Keep the token's image inside an <image> tag: it then renders as a static picture
        // and any script in a third-party SVG never runs on our domain.
        if (preg_match('#^data:image/svg\+xml,#i', $icon)) {
            $icon = 'data:image/svg+xml;base64,' . base64_encode(rawurldecode(substr($icon, strpos($icon, ',') + 1)));
        }
        $href = htmlspecialchars($icon, ENT_QUOTES | ENT_XML1);
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" width="64" height="64" viewBox="0 0 64 64">'
            . '<image width="64" height="64" preserveAspectRatio="xMidYMid slice" href="' . $href . '" xlink:href="' . $href . '"/></svg>';

        $path = public_path("assets/coins/{$key}.svg");
        try {
            if (!file_exists($path)) {
                file_put_contents($path, $svg);
            }
        } catch (\Throwable $e) {
            Log::info('Could not save token icon', ['symbol' => $key, 'error' => $e->getMessage()]);

            return null;
        }

        return "/assets/coins/{$key}.svg";
    }

    /**
     * Same coin on another chain (e.g. RHEA on BSC) reuses the logo found for it elsewhere.
     */
    private function shareLogosAcrossChains(): void
    {
        $byKey = [];
        foreach (CryptoAsset::whereNotNull('logo_url')->get(['symbol', 'logo_url']) as $a) {
            if (!self::isLegacyLogoUrl($a->logo_url)) {
                $byKey[self::symbolKey($a->symbol)] ??= $a->logo_url;
            }
        }

        CryptoAsset::query()
            ->where(fn ($q) => $q->whereNull('logo_url')->orWhere('logo_url', 'like', '%cryptocurrency-icons%'))
            ->get()
            ->each(function (CryptoAsset $a) use ($byKey) {
                $logo = $byKey[self::symbolKey($a->symbol)] ?? null;
                if ($logo !== ($a->logo_url ?: null)) {
                    $a->forceFill(['logo_url' => $logo])->save();
                }
            });
    }

    /**
     * Ensure catalog has been synced at least once; if empty, attempt live sync.
     */
    public function ensureCatalogAvailable(): void
    {
        if (ProviderSupportedAsset::where('is_active', true)->exists()) {
            return;
        }

        try {
            $this->syncAllProviders();
        } catch (\Throwable $e) {
            Log::warning('Automatic catalog synchronization failed', [
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Get all active blockchain networks that have at least one active provider-supported asset.
     */
    public function getActiveNetworks(): Collection
    {
        $this->ensureCatalogAvailable();

        return BlockchainNetwork::query()
            ->where('is_enabled', true)
            ->whereHas('assets', function ($q) {
                $q->where('is_enabled', true)
                    ->where(function ($sub) {
                        $sub->whereHas('providerMappings', function ($mq) {
                            $mq->where('is_active', true)
                                ->whereHas('provider', fn ($pq) => $pq->where('is_enabled', true));
                        })->orWhereHas('network.fallbackRoutes', function ($fq) {
                            $fq->where('is_enabled', true);
                        });
                    });
            })
            ->withCount(['assets as active_assets_count' => function ($q) {
                $q->where('is_enabled', true)
                    ->where(function ($sub) {
                        $sub->whereHas('providerMappings', fn ($mq) => $mq->where('is_active', true))
                            ->orWhereHas('network.fallbackRoutes', fn ($fq) => $fq->where('is_enabled', true));
                    });
            }])
            ->orderBy('display_name')
            ->get();
    }

    /**
     * Get active provider-supported assets, optionally filtered by network slug and search query.
     */
    public function getActiveAssets(?string $networkSlug = null, ?string $search = null): Collection
    {
        $this->ensureCatalogAvailable();

        $query = CryptoAsset::query()
            ->with(['network', 'providerMappings' => function ($q) {
                $q->where('is_active', true)->with('provider');
            }])
            ->where('is_enabled', true)
            ->whereHas('network', function ($nq) use ($networkSlug) {
                $nq->where('is_enabled', true);
                if ($networkSlug !== null && trim($networkSlug) !== '') {
                    $nq->where('slug', strtolower(trim($networkSlug)));
                }
            })
            ->where(function ($sub) {
                $sub->whereHas('providerMappings', function ($mq) {
                    $mq->where('is_active', true)
                        ->whereHas('provider', fn ($pq) => $pq->where('is_enabled', true));
                })->orWhereHas('network.fallbackRoutes', function ($fq) {
                    $fq->where('is_enabled', true);
                });
            });

        if ($search !== null && trim($search) !== '') {
            $term = '%' . trim($search) . '%';
            $query->where(function ($sq) use ($term) {
                $sq->where('symbol', 'like', $term)
                    ->orWhere('display_name', 'like', $term)
                    ->orWhere('contract_or_issuer', 'like', $term);
            });
        }

        return $query
            ->orderBy('symbol')
            ->orderBy('display_name')
            ->get();
    }
}

