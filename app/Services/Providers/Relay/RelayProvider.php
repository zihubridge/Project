<?php

namespace App\Services\Providers\Relay;

use App\Enums\SwapStatus;
use App\Models\BlockchainNetwork;
use App\Models\CryptoAsset;
use App\Models\SwapOrder;
use App\Services\Providers\Contracts\SwapExecutionProviderInterface;
use App\Services\Providers\DTOs\NormalizedAssetData;
use App\Services\Providers\DTOs\NormalizedQuoteData;
use App\Services\Providers\DTOs\NormalizedSwapIntentData;
use App\Services\Providers\DTOs\NormalizedSwapStatusData;
use App\Services\Providers\DTOs\QuoteRequestData;
use App\Services\Providers\DTOs\SwapInitiationData;
use App\Services\Swap\AmountNormalizer;
use App\Services\Swap\ChainMetadataCatalog;
use Carbon\Carbon;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Relay (relay.link) cross-chain provider, using Relay "deposit addresses":
 * the user sends funds to a one-time address, Relay solvers deliver on the destination chain,
 * and failed fills are refunded to refundTo. No wallet connection needed (same flow as NEAR Intents).
 *
 * - Preview quotes: POST /price (no key needed).
 * - Deposit address: POST /quote/v2 with useDepositAddress=true (needs RELAY_API_KEY).
 * - Status: GET /intents/status/v3?requestId=...
 */
class RelayProvider implements SwapExecutionProviderInterface
{
    public const SLUG = 'relay';
    public const DISPLAY_NAME = 'Relay';

    /**
     * Relay chain id => our network slug. Slugs match the NEAR Intents ones so the same
     * coins (e.g. USDC on Base) are shared, and both providers can quote the same pair.
     */
    public const CHAIN_MAP = [
        1 => 'eth',
        10 => 'op',
        25 => 'cronos',
        56 => 'bsc',
        100 => 'gnosis',
        130 => 'unichain',
        137 => 'pol',
        143 => 'monad',
        146 => 'sonic',
        196 => 'xlayer',
        324 => 'zksync',
        480 => 'world',
        2020 => 'ronin',
        5000 => 'mantle',
        8453 => 'base',
        9745 => 'plasma',
        42161 => 'arb',
        42220 => 'celo',
        43114 => 'avax',
        57073 => 'ink',
        59144 => 'linea',
        80094 => 'bera',
        534352 => 'scroll',
        8253038 => 'btc',
        728126428 => 'tron',
        792703809 => 'sol',
    ];

    /** Addresses used only to price a route before the user has typed theirs. */
    private const PREVIEW_ADDRESSES = [
        'evm' => '0x71C7656EC7ab88b098defB751B7401B5f6d8976F',
        // Relay checks the BTC sender balance, so the preview sender must hold BTC (genesis address).
        'bvm' => '1A1zP1eP5QGefi2DMPTfTL5SLmv7DivfNa',
        'svm' => '9WzDXwBbmkg8ZTbNMqUxvQRAyrZzDsGYdLVL9zYtAWWM',
        'tvm' => 'TR7NHqjeKQxGTCi8q8ZY4pL8otSzgjLj6t',
    ];

    public function getProviderSlug(): string
    {
        return self::SLUG;
    }

    public function getDisplayName(): string
    {
        return self::DISPLAY_NAME;
    }

    /**
     * @return array<int, NormalizedAssetData>
     */
    public function fetchSupportedAssets(): array
    {
        $normalized = [];

        foreach (self::CHAIN_MAP as $chainId => $slug) {
            $response = $this->client()->post('/currencies/v2', [
                'chainIds' => [$chainId],
                'depositAddressOnly' => true,
                'verified' => true,
                'limit' => 100,
            ]);

            if ($response->failed() || !is_array($response->json())) {
                Log::info('Relay currencies lookup failed', ['chain' => $chainId, 'http' => $response->status()]);
                continue;
            }

            $meta = ChainMetadataCatalog::resolveNetworkMetadata($slug);
            $network = BlockchainNetwork::where('slug', $slug)->first();
            $seen = [];

            foreach ($response->json() as $item) {
                if (!is_array($item) || (int) ($item['chainId'] ?? 0) !== $chainId) {
                    continue;
                }

                $address = trim((string) ($item['address'] ?? ''));
                $decimals = isset($item['decimals']) ? (int) $item['decimals'] : -1;
                $symbol = self::normalizeSymbol((string) ($item['symbol'] ?? ''));
                if ($address === '' || $symbol === '' || $decimals < 0) {
                    continue;
                }

                $isNative = (bool) ($item['metadata']['isNative'] ?? false) || self::isNativeAddress($address);
                $contract = $isNative ? null : ($meta['chain_family'] === 'evm' ? strtolower($address) : $address);

                // Re-use the coin row NEAR Intents already created (same contract, any letter case),
                // so the catalog shows one coin with two providers instead of a duplicate.
                if ($network) {
                    $existing = CryptoAsset::where('blockchain_network_id', $network->id)
                        ->when(
                            $contract === null,
                            fn ($q) => $q->where('is_native', true),
                            fn ($q) => $q->whereRaw('LOWER(contract_or_issuer) = ?', [strtolower($contract)])
                        )
                        ->first();
                    if ($existing) {
                        $symbol = $existing->symbol;
                        $contract = $existing->contract_or_issuer;
                    }
                }

                $key = $symbol . '|' . ($contract ?? '');
                if (isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;

                $normalized[] = new NormalizedAssetData(
                    providerAssetId: "{$chainId}:{$address}",
                    networkSlug: $slug,
                    networkDisplayName: $meta['display_name'],
                    chainFamily: $meta['chain_family'],
                    symbol: $symbol,
                    displayName: "{$symbol} ({$meta['display_name']})",
                    decimals: $decimals,
                    isNative: $isNative,
                    contractOrIssuer: $contract,
                    priceUsd: null,
                    priceUpdatedAt: null,
                    logoUrl: null,
                    rawMetadata: [
                        'chainId' => $chainId,
                        'address' => $address,
                        'symbol' => $item['symbol'] ?? null,
                        'name' => $item['name'] ?? null,
                        'decimals' => $decimals,
                        'vmType' => $item['vmType'] ?? null,
                    ],
                );
            }
        }

        if (empty($normalized)) {
            throw new RuntimeException('Relay returned no supported tokens.');
        }

        return $normalized;
    }

    public function requestQuote(QuoteRequestData $request): NormalizedQuoteData
    {
        [$originChain, $originCurrency] = self::splitAssetId($request->originProviderAssetId);
        [$destChain, $destCurrency] = self::splitAssetId($request->destinationProviderAssetId);

        $payload = [
            'user' => $this->previewOrReal($request->refundAddress, $request->originNetworkSlug, $originChain, true),
            'originChainId' => $originChain,
            'originCurrency' => $originCurrency,
            'destinationChainId' => $destChain,
            'destinationCurrency' => $destCurrency,
            'recipient' => $this->previewOrReal($request->recipientAddress, $request->destinationNetworkSlug, $destChain),
            'amount' => $request->amountInBaseUnits,
            'tradeType' => 'EXACT_INPUT',
            'slippageTolerance' => (string) $request->slippageBps,
        ];
        $payload += $this->appFeePayload();

        $json = $this->decode($this->client()->post('/price', $payload), 'Unable to obtain a Relay quote for this route.');

        return $this->normalizeQuote($json, $request->amountInBaseUnits, $request->originDecimals, $request->destinationDecimals, $request->slippageBps, $originChain);
    }

    public function initiateSwap(SwapInitiationData $request): NormalizedSwapIntentData
    {
        if (trim((string) config('services.relay.api_key')) === '') {
            throw new RuntimeException('Relay is not configured (RELAY_API_KEY missing).');
        }

        [$originChain, $originCurrency] = self::splitAssetId($request->originProviderAssetId);
        [$destChain, $destCurrency] = self::splitAssetId($request->destinationProviderAssetId);
        $ttlMinutes = max(5, (int) config('services.swap.quote_ttl_minutes', 15));

        $payload = [
            // Bitcoin deposit-address quotes check the sender balance; the deposit itself can come from any wallet.
            'user' => $originChain === 8253038 ? self::PREVIEW_ADDRESSES['bvm'] : $request->refundAddress,
            'originChainId' => $originChain,
            'originCurrency' => $originCurrency,
            'destinationChainId' => $destChain,
            'destinationCurrency' => $destCurrency,
            'recipient' => $request->recipientAddress,
            'amount' => $request->amountInBaseUnits,
            'tradeType' => 'EXACT_INPUT',
            'slippageTolerance' => (string) $request->slippageBps,
            'useDepositAddress' => true,
            'strict' => true,
            'refundTo' => $request->refundAddress,
            'referrer' => (string) config('services.relay.referrer', 'zihubridge.com'),
        ];
        $payload += $this->appFeePayload();

        $json = $this->decode($this->client()->post('/quote/v2', $payload), 'Relay could not create a deposit address for this route.');

        $step = collect($json['steps'] ?? [])->first(fn ($s) => is_array($s) && !empty($s['depositAddress']));
        $depositAddress = is_array($step) ? trim((string) $step['depositAddress']) : '';
        $requestId = is_array($step) ? (string) ($step['requestId'] ?? '') : '';
        if ($depositAddress === '' || $requestId === '') {
            throw new RuntimeException('Relay did not return a deposit address.');
        }

        $quote = $this->normalizeQuote($json, $request->amountInBaseUnits, $request->originDecimals, $request->destinationDecimals, $request->slippageBps, $originChain);

        return new NormalizedSwapIntentData(
            depositAddress: $depositAddress,
            depositMemo: null,
            amountInHuman: $quote->amountInHuman,
            amountInBaseUnits: $quote->amountInBaseUnits,
            expectedAmountOutHuman: $quote->expectedAmountOutHuman,
            minAmountOutHuman: $quote->minAmountOutHuman,
            expiresAt: Carbon::now('UTC')->addMinutes($ttlMinutes),
            estimatedDurationSeconds: $quote->estimatedDurationSeconds,
            providerContext: [
                'relay_request_id' => $requestId,
                'origin_chain_id' => $originChain,
                'details' => $json['details'] ?? null,
                'fees' => $json['fees'] ?? null,
            ],
        );
    }

    public function submitDepositTransaction(SwapOrder $order, string $txHash): bool
    {
        $chainId = (int) ($order->provider_context_json['origin_chain_id'] ?? 0);
        if ($chainId === 0) {
            return false;
        }

        try {
            return $this->client()->post('/transactions/index', [
                'chainId' => (string) $chainId,
                'txHash' => trim($txHash),
            ])->successful();
        } catch (\Throwable $e) {
            Log::info('Relay deposit tx index failed', ['swap_uuid' => $order->swap_uuid, 'error' => $e->getMessage()]);

            return false;
        }
    }

    public function fetchSwapStatus(SwapOrder $order): NormalizedSwapStatusData
    {
        $requestId = (string) ($order->provider_context_json['relay_request_id'] ?? '');
        if ($requestId === '') {
            throw new RuntimeException('Relay request id missing on this order.');
        }

        $response = $this->client()->retry(2, 200, throw: false)->get('/intents/status/v3', ['requestId' => $requestId]);

        // Relay may not know the request until a deposit is seen.
        if ($response->status() === 404) {
            return new NormalizedSwapStatusData(
                normalizedStatus: $this->pendingState($order),
                providerStatus: 'waiting',
                rawPayload: [],
            );
        }

        $json = $this->decode($response, 'Failed to query Relay swap status.');
        $raw = strtolower(trim((string) ($json['status'] ?? 'waiting')));

        $inHash = self::firstString($json['inTxHashes'] ?? []);
        $outHash = self::firstString($json['txHashes'] ?? []);

        $status = match ($raw) {
            'success' => SwapStatus::COMPLETED,
            'refund' => SwapStatus::REFUNDED,
            'failure' => SwapStatus::FAILED,
            'pending', 'submitted' => SwapStatus::PROCESSING,
            'depositing' => SwapStatus::DEPOSIT_DETECTED,
            default => $inHash ? SwapStatus::DEPOSIT_DETECTED : $this->pendingState($order),
        };

        $failure = null;
        if ($status === SwapStatus::FAILED) {
            $failure = 'Relay could not complete the swap (' . ($json['failReason'] ?? 'UNKNOWN') . ').';
        } elseif ($status === SwapStatus::REFUNDED) {
            $failure = 'The swap could not be filled and was refunded to your refund address.';
        }

        return new NormalizedSwapStatusData(
            normalizedStatus: $status,
            providerStatus: strtoupper($raw),
            sourceTxHash: $inHash,
            destinationTxHash: $status === SwapStatus::REFUNDED ? null : $outHash,
            refundTxHash: $status === SwapStatus::REFUNDED ? $outHash : null,
            failureReason: $failure,
            rawPayload: $json,
        );
    }

    // ------------------------------------------------------------------

    /**
     * @param array<string, mixed> $json
     */
    private function normalizeQuote(array $json, string $amountInBase, int $originDecimals, int $destDecimals, int $slippageBps, int $originChain = 0): NormalizedQuoteData
    {
        $in = $json['details']['currencyIn'] ?? [];
        $out = $json['details']['currencyOut'] ?? [];

        $amountInBase = (string) ($in['amount'] ?? $amountInBase);
        $amountOutBase = (string) ($out['amount'] ?? '0');
        $minOutBase = (string) ($out['minimumAmount'] ?? $amountOutBase);

        $amountInHuman = AmountNormalizer::toHumanUnits($amountInBase, $originDecimals);
        $amountOutHuman = AmountNormalizer::toHumanUnits($amountOutBase, $destDecimals);
        $minOutHuman = AmountNormalizer::toHumanUnits($minOutBase, $destDecimals);

        if (bccomp($amountOutHuman, '0', 18) <= 0) {
            throw new RuntimeException('No liquidity available for the requested swap amount.');
        }

        $fees = [];
        foreach (['gas', 'relayer', 'relayerService', 'swap', 'execution', 'platform', 'app'] as $k) {
            if (isset($json['fees'][$k]['amountUsd'])) {
                $fees[$k . '_usd'] = (string) $json['fees'][$k]['amountUsd'];
            } elseif (isset($json['fees'][$k]['usd'])) {
                $fees[$k . '_usd'] = (string) $json['fees'][$k]['usd'];
            }
        }
        $fees['partner_fee_bps'] = $this->appFeeBps();
        $fees['slippage_tolerance_bps'] = $slippageBps;

        return new NormalizedQuoteData(
            providerSlug: self::SLUG,
            amountInHuman: $amountInHuman,
            amountInBaseUnits: $amountInBase,
            expectedAmountOutHuman: $amountOutHuman,
            expectedAmountOutBaseUnits: $amountOutBase,
            minAmountOutHuman: $minOutHuman,
            minAmountOutBaseUnits: $minOutBase,
            exchangeRate: AmountNormalizer::calculateExchangeRate($amountInHuman, $amountOutHuman),
            slippageBps: $slippageBps,
            platformFeeBps: $this->appFeeBps(),
            amountInUsd: isset($in['amountUsd']) ? (string) $in['amountUsd'] : null,
            amountOutUsd: isset($out['amountUsd']) ? (string) $out['amountUsd'] : null,
            // Relay's estimate starts after the deposit confirms; Bitcoin needs 1-2 blocks first.
            estimatedDurationSeconds: max($originChain === 8253038 ? 1800 : 30, (int) ($json['details']['timeEstimate'] ?? 60)),
            expiresAt: Carbon::now('UTC')->addMinutes(max(5, (int) config('services.swap.quote_ttl_minutes', 15))),
            feeBreakdown: $fees,
            providerRawPayload: ['details' => $json['details'] ?? null, 'fees' => $json['fees'] ?? null],
        );
    }

    /**
     * Relay app fee: same bps as the platform fee, paid to an EVM address (claimed as USDC).
     *
     * @return array<string, mixed>
     */
    private function appFeePayload(): array
    {
        $bps = $this->appFeeBps();
        $recipient = $this->feeRecipient();

        return $bps > 0 ? ['appFees' => [['recipient' => $recipient, 'fee' => (string) $bps]]] : [];
    }

    /** RELAY_FEE_RECIPIENT, else the admin fee recipient when it is an EVM address. */
    private function feeRecipient(): string
    {
        $recipient = trim((string) config('services.relay.fee_recipient'));
        if ($recipient !== '') {
            return $recipient;
        }

        try {
            $db = \App\Models\PlatformFeeConfiguration::getActive();
            $dbRecipient = trim((string) ($db?->fee_recipient ?? ''));
            if (preg_match('/^0x[a-fA-F0-9]{40}$/', $dbRecipient)) {
                return $dbRecipient;
            }
        } catch (\Throwable) {
            //
        }

        return '';
    }

    private function appFeeBps(): int
    {
        $recipient = $this->feeRecipient();
        if (!preg_match('/^0x[a-fA-F0-9]{40}$/', $recipient)) {
            return 0;
        }

        try {
            $db = \App\Models\PlatformFeeConfiguration::getActive();
            if ($db) {
                return $db->is_enabled ? (int) $db->fee_bps : 0;
            }
        } catch (\Throwable) {
            // fall through
        }

        return max(0, (int) config('services.relay.fee_bps', 0));
    }

    private function previewOrReal(?string $candidate, string $networkSlug, int $chainId, bool $isSender = false): string
    {
        $vm = match (true) {
            $chainId === 8253038 => 'bvm',
            $chainId === 792703809 => 'svm',
            $chainId === 728126428 => 'tvm',
            default => 'evm',
        };

        $candidate = trim((string) $candidate);
        $regex = ChainMetadataCatalog::resolveNetworkMetadata($networkSlug)['address_regex'] ?? null;

        // Relay checks the BTC sender balance, so a BTC sender is always the (funded) preview address.
        if ($candidate === '' || ($isSender && $vm === 'bvm')) {
            return self::PREVIEW_ADDRESSES[$vm];
        }
        if (is_string($regex) && $regex !== '' && @preg_match($regex, $candidate) !== 1) {
            return self::PREVIEW_ADDRESSES[$vm];
        }

        return $candidate;
    }

    private function pendingState(SwapOrder $order): SwapStatus
    {
        if ($order->source_tx_hash) {
            return SwapStatus::DEPOSIT_SUBMITTED;
        }

        if ($order->deposit_expires_at && $order->deposit_expires_at->isPast()) {
            return SwapStatus::EXPIRED;
        }

        return SwapStatus::DEPOSIT_PENDING;
    }

    /**
     * @return array<string, mixed>
     */
    private function decode(Response $response, string $fallbackMessage): array
    {
        $json = $response->json();

        if ($response->failed() || !is_array($json)) {
            $message = is_array($json) ? (string) ($json['message'] ?? $fallbackMessage) : $fallbackMessage;
            throw new RuntimeException($message, $response->status());
        }

        return $json;
    }

    private function client(): PendingRequest
    {
        $request = Http::baseUrl(rtrim((string) config('services.relay.base_url', 'https://api.relay.link'), '/'))
            ->acceptJson()
            ->asJson()
            ->timeout((int) config('services.relay.timeout_seconds', 20));

        $key = trim((string) config('services.relay.api_key'));

        return $key !== '' ? $request->withHeaders(['x-api-key' => $key]) : $request;
    }

    /**
     * "8453:0xabc..." => [8453, "0xabc..."]
     *
     * @return array{0: int, 1: string}
     */
    private static function splitAssetId(string $assetId): array
    {
        $pos = strpos($assetId, ':');
        if ($pos === false) {
            throw new RuntimeException("Invalid Relay asset id [{$assetId}].");
        }

        return [(int) substr($assetId, 0, $pos), substr($assetId, $pos + 1)];
    }

    private static function isNativeAddress(string $address): bool
    {
        return in_array($address, [
            '0x0000000000000000000000000000000000000000',
            '11111111111111111111111111111111',
            'bc1qqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqqmql8k8',
            'T9yD14Nj9j7xAB4dbGeiX9h8unkKHxuWwb',
        ], true);
    }

    private static function normalizeSymbol(string $symbol): string
    {
        $s = strtoupper(trim(str_replace('₮', 'T', $symbol)));

        return preg_match('/^[A-Z0-9.$_\-]{1,32}$/', $s) ? $s : '';
    }

    private static function firstString(mixed $list): ?string
    {
        if (!is_array($list)) {
            return null;
        }
        foreach ($list as $v) {
            if (is_string($v) && trim($v) !== '') {
                return trim($v);
            }
        }

        return null;
    }
}
