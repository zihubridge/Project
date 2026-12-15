<?php

namespace App\Services\Swap;

use App\Models\CryptoAsset;
use App\Models\ProviderSupportedAsset;
use App\Models\SwapQuote;
use App\Services\Providers\DTOs\QuoteRequestData;
use App\Services\Providers\ProviderHealth;
use App\Services\Providers\SwapProviderRegistry;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

class QuoteService
{
    public function __construct(
        private readonly SwapProviderRegistry $registry,
        private readonly ChainAddressValidator $addressValidator,
        private readonly MultiHopRoutingService $multiHopService,
    ) {}

    public function createQuote(
        int $sourceAssetId,
        int $destinationAssetId,
        string $amountInHuman,
        int $slippageBps = 100,
        ?string $recipientAddress = null,
        ?string $refundAddress = null,
    ): SwapQuote {
        if ($sourceAssetId === $destinationAssetId) {
            throw new InvalidArgumentException('Source and destination assets must be different.');
        }

        if ($slippageBps < 1 || $slippageBps > 5000) {
            throw new InvalidArgumentException('Slippage tolerance must be between 1 bps (0.01%) and 5000 bps (50%).');
        }

        $sourceAsset = CryptoAsset::with('network')->where('is_enabled', true)->find($sourceAssetId);
        $destAsset = CryptoAsset::with('network')->where('is_enabled', true)->find($destinationAssetId);

        if (!$sourceAsset || !$sourceAsset->network || !$sourceAsset->network->is_enabled) {
            throw new InvalidArgumentException('Selected source asset or network is not currently available.');
        }

        if (!$destAsset || !$destAsset->network || !$destAsset->network->is_enabled) {
            throw new InvalidArgumentException('Selected destination asset or network is not currently available.');
        }

        if ($recipientAddress !== null && trim($recipientAddress) !== '') {
            $check = $this->addressValidator->validate($destAsset->network, $recipientAddress);
            if (!$check['valid']) {
                throw new InvalidArgumentException($check['message']);
            }
        }

        if ($refundAddress !== null && trim($refundAddress) !== '') {
            $check = $this->addressValidator->validate($sourceAsset->network, $refundAddress);
            if (!$check['valid']) {
                throw new InvalidArgumentException($check['message']);
            }
        }

        // Same-chain Stellar swaps (e.g. USDC <-> XLM on Stellar) cannot go through NEAR Intents
        // (it has no liquidity/quoting for these pairs) and there is no single-leg SDEX order flow yet.
        if ((int) $sourceAsset->blockchain_network_id === (int) $destAsset->blockchain_network_id
            && strtolower((string) $sourceAsset->network->chain_family) === 'stellar') {
            throw new RuntimeException(
                "Same-chain Stellar swaps ({$sourceAsset->symbol} -> {$destAsset->symbol}) are not supported yet. "
                . 'Pick a source asset on another chain, or swap directly on the Stellar DEX in your wallet.'
            );
        }

        $amountBaseUnits = AmountNormalizer::toBaseUnits($amountInHuman, $sourceAsset->decimals);
        $directFailureReason = null;

        // A coin whose only provider is down (e.g. NEAR Intents outage) cannot be quoted right now.
        $availability = app(AssetAvailability::class);
        foreach ([$sourceAsset, $destAsset] as $asset) {
            if (!$availability->isAvailable((int) $asset->id)) {
                throw new RuntimeException(
                    "{$asset->symbol} on {$asset->network->display_name} is temporarily unavailable. Please pick another coin or try again later."
                );
            }
        }

        // Clear message for amounts far below / above what solvers accept.
        $this->assertAmountWithinLimits($amountInHuman, $sourceAsset, false);

        $defaultSlug = $this->registry->getDefault()->getProviderSlug();
        [$sourceMapping, $destMapping] = $this->providerMappings($defaultSlug, $sourceAsset->id, $destAsset->id);

        // ---------------------------------------------------------------------
        // Priority 1: Direct Provider Route (ask every enabled provider, keep the best output)
        // ---------------------------------------------------------------------
        $best = null;
        $directErrors = [];
        $trustlineError = null;

        foreach ($this->registry->all() as $slug => $providerService) {
            if (ProviderHealth::isDown($slug)) {
                $directErrors[] = "{$slug}: provider temporarily down";
                continue;
            }

            [$src, $dst] = $slug === $defaultSlug
                ? [$sourceMapping, $destMapping]
                : $this->providerMappings($slug, $sourceAsset->id, $destAsset->id);

            if (!$src || !$dst) {
                continue;
            }

            $quoteRequest = new QuoteRequestData(
                originProviderAssetId: $src->provider_asset_id,
                destinationProviderAssetId: $dst->provider_asset_id,
                originNetworkSlug: $sourceAsset->network->slug,
                destinationNetworkSlug: $destAsset->network->slug,
                amountInHuman: AmountNormalizer::trimTrailingZeros($amountInHuman),
                amountInBaseUnits: $amountBaseUnits,
                originDecimals: $sourceAsset->decimals,
                destinationDecimals: $destAsset->decimals,
                slippageBps: $slippageBps,
                swapType: 'EXACT_INPUT',
                recipientAddress: $recipientAddress ? trim($recipientAddress) : null,
                refundAddress: $refundAddress ? trim($refundAddress) : null,
            );

            try {
                $normalizedQuote = $providerService->requestQuote($quoteRequest);
                ProviderHealth::record($slug);
            } catch (\Throwable $e) {
                ProviderHealth::record($slug, $e);
                $msg = $e->getMessage();
                if (stripos($msg, 'trustline') !== false) {
                    $trustlineError ??= $e;
                }
                $directErrors[] = "{$slug}: {$msg}";
                \Illuminate\Support\Facades\Log::info("Direct quote failed ({$slug}) {$sourceAsset->symbol} -> {$destAsset->symbol}: {$msg}");
                continue;
            }

            if ($best === null || bccomp($normalizedQuote->expectedAmountOutHuman, $best[0]->expectedAmountOutHuman, 18) > 0) {
                $best = [$normalizedQuote, $src];
            }
        }

        if ($best !== null) {
            [$normalizedQuote, $src] = $best;

            $quote = SwapQuote::create([
                'quote_uuid' => (string) Str::uuid(),
                'swap_provider_id' => $src->swap_provider_id,
                'source_asset_id' => $sourceAsset->id,
                'destination_asset_id' => $destAsset->id,
                'swap_type' => 'EXACT_INPUT',
                'is_multi_hop' => false,
                'amount_in' => $normalizedQuote->amountInHuman,
                'amount_in_base_units' => $normalizedQuote->amountInBaseUnits,
                'expected_amount_out' => $normalizedQuote->expectedAmountOutHuman,
                'expected_amount_out_base_units' => $normalizedQuote->expectedAmountOutBaseUnits,
                'min_amount_out' => $normalizedQuote->minAmountOutHuman,
                'min_amount_out_base_units' => $normalizedQuote->minAmountOutBaseUnits,
                'exchange_rate' => $normalizedQuote->exchangeRate,
                'amount_in_usd' => $normalizedQuote->amountInUsd,
                'amount_out_usd' => $normalizedQuote->amountOutUsd ?? $this->estimateUsd($normalizedQuote->expectedAmountOutHuman, $destAsset),
                'slippage_bps' => $normalizedQuote->slippageBps,
                'platform_fee_bps' => $normalizedQuote->platformFeeBps,
                'estimated_duration_seconds' => $normalizedQuote->estimatedDurationSeconds,
                'expires_at' => $normalizedQuote->expiresAt,
                'fee_breakdown_json' => $normalizedQuote->feeBreakdown,
                'provider_quote_payload_json' => $normalizedQuote->providerRawPayload,
            ]);

            return $quote->load(['provider', 'sourceAsset.network', 'destinationAsset.network', 'intermediateAsset.network']);
        }

        // If a provider reported that the recipient wallet lacks a required trustline, do NOT fall back
        // to multi-hop (a fallback route cannot bypass the destination chain's trustline rule).
        if ($trustlineError !== null) {
            throw new RuntimeException(
                AmountNormalizer::humanizeProviderError(
                    rawMessage: $trustlineError->getMessage(),
                    originSymbol: $sourceAsset->symbol,
                    originDecimals: $sourceAsset->decimals,
                    originNetworkName: $sourceAsset->network->display_name,
                    destSymbol: $destAsset->symbol,
                    destNetworkName: $destAsset->network->display_name,
                    recipientAddress: $recipientAddress,
                ),
                0,
                $trustlineError
            );
        }

        $directFailureReason = $directErrors ? implode(' | ', $directErrors) : null;

        // ---------------------------------------------------------------------
        // Priority 2: Destination Blockchain Multi-Hop Fallback
        // ---------------------------------------------------------------------
        try {
            if (ProviderHealth::isDown($defaultSlug)) {
                throw new RuntimeException('Default provider is down; skipping multi-hop fallback.');
            }
            $fallback = $this->multiHopService->discoverBestFallbackRoute(
                sourceAsset: $sourceAsset,
                destAsset: $destAsset,
                amountInHuman: $amountInHuman,
                slippageBps: $slippageBps,
                recipientAddress: $recipientAddress,
                refundAddress: $refundAddress
            );
        } catch (\Throwable $fallbackException) {
            if (stripos($fallbackException->getMessage(), 'trustline') !== false) {
                throw $fallbackException;
            }
            $fallback = null;
        }

        if ($fallback !== null) {
            $quote = SwapQuote::create([
                'quote_uuid' => (string) Str::uuid(),
                'swap_provider_id' => $sourceMapping ? $sourceMapping->swap_provider_id : ($destMapping?->swap_provider_id ?? 1),
                'source_asset_id' => $sourceAsset->id,
                'destination_asset_id' => $destAsset->id,
                'swap_type' => 'EXACT_INPUT',
                'is_multi_hop' => true,
                'intermediate_asset_id' => $fallback->intermediateAsset->id,
                'intermediate_amount' => $fallback->intermediateAmountHuman,
                'intermediate_amount_base_units' => $fallback->intermediateAmountBaseUnits,
                'second_leg_adapter_key' => $fallback->secondLegAdapterKey,
                'amount_in' => $fallback->leg1Quote->amountInHuman,
                'amount_in_base_units' => $fallback->leg1Quote->amountInBaseUnits,
                'expected_amount_out' => $fallback->finalExpectedAmountOutHuman,
                'expected_amount_out_base_units' => $fallback->finalExpectedAmountOutBaseUnits,
                'min_amount_out' => $fallback->finalMinAmountOutHuman,
                'min_amount_out_base_units' => $fallback->finalMinAmountOutBaseUnits,
                'exchange_rate' => $fallback->overallExchangeRate,
                'amount_in_usd' => $fallback->leg1Quote->amountInUsd,
                'amount_out_usd' => $this->estimateUsd($fallback->finalExpectedAmountOutHuman, $destAsset),
                'slippage_bps' => $slippageBps,
                'platform_fee_bps' => $fallback->platformFeeBps,
                'estimated_duration_seconds' => $fallback->totalDurationSeconds,
                'expires_at' => $fallback->leg1Quote->expiresAt,
                'fee_breakdown_json' => $fallback->leg1Quote->feeBreakdown,
                'routing_metadata_json' => $fallback->routingMetadata,
                'provider_quote_payload_json' => [
                    'leg1' => $fallback->leg1Quote->providerRawPayload,
                    'leg2' => $fallback->leg2Quote->rawPathPayload,
                ],
            ]);

            return $quote->load(['provider', 'sourceAsset.network', 'destinationAsset.network', 'intermediateAsset.network']);
        }

        // ---------------------------------------------------------------------
        // Priority 3: No Valid Route
        // ---------------------------------------------------------------------
        $reasons = array_filter([
            $directFailureReason ? "direct: {$directFailureReason}" : null,
            $this->multiHopService->lastFailureReason ? "fallback: {$this->multiHopService->lastFailureReason}" : null,
        ]);
        \Illuminate\Support\Facades\Log::warning("No route {$sourceAsset->symbol} -> {$destAsset->symbol}", $reasons);

        // Amount-related provider errors (min / max) get a specific message.
        $minMessage = $this->minAmountMessageFromErrors($directErrors, $sourceAsset);
        if ($minMessage !== null) {
            throw new RuntimeException($minMessage);
        }
        $this->assertAmountWithinLimits($amountInHuman, $sourceAsset, true);

        // Details stay in the log; users get a clean message.
        throw new RuntimeException(
            "No route is available right now to swap {$sourceAsset->symbol} ({$sourceAsset->network->display_name}) "
            . "into {$destAsset->symbol} ({$destAsset->network->display_name}). Try a different amount or pair, or try again later."
        );
    }

    /**
     * Throws a clear "too small / too large" message based on the catalog USD price.
     * $afterNoRoute: also apply the soft upper check (only once no provider could quote it).
     */
    private function assertAmountWithinLimits(string $amountInHuman, CryptoAsset $asset, bool $afterNoRoute): void
    {
        $price = $asset->current_price_usd;
        if ($price === null || !is_numeric($price) || (float) $price <= 0 || !is_numeric($amountInHuman)) {
            return;
        }

        $usd = (float) $amountInHuman * (float) $price;
        $minUsd = (float) config('services.swap.min_amount_usd', 1);
        $maxUsd = (float) config('services.swap.max_amount_usd', 250000);
        $net = $asset->network?->display_name ?? '';

        if ($minUsd > 0 && $usd < $minUsd) {
            $min = AmountNormalizer::roundForDisplay((string) ($minUsd / (float) $price), true);
            throw new InvalidArgumentException(
                "Amount is too small. The minimum is about {$min} {$asset->symbol} ({$net}), around \$" . rtrim(rtrim(number_format($minUsd, 2, '.', ''), '0'), '.') . '.'
            );
        }

        if ($maxUsd > 0 && $usd > $maxUsd && $afterNoRoute) {
            $max = AmountNormalizer::roundForDisplay((string) ($maxUsd / (float) $price), false);
            throw new RuntimeException(
                "Amount is too large for the liquidity available right now. Try up to about {$max} {$asset->symbol} ({$net}), around \$" . number_format($maxUsd, 0, '.', ',') . ', or split it into smaller swaps.'
            );
        }
    }

    /** Turns provider "amount too low" errors into a message with the minimum amount. */
    private function minAmountMessageFromErrors(array $errors, CryptoAsset $asset): ?string
    {
        foreach ($errors as $error) {
            if (preg_match('/try at least\s+(\d+)/i', $error, $m)) {
                $min = AmountNormalizer::roundForDisplay(AmountNormalizer::toHumanUnits($m[1], $asset->decimals), true);

                return "Amount is too small for this route. The minimum is about {$min} {$asset->symbol}.";
            }
        }

        foreach ($errors as $error) {
            if (preg_match('/amount (is )?too (low|small)|AMOUNT_TOO_LOW|below (the )?minimum|does not cover fees|cover (the )?fees/i', $error)) {
                $price = $asset->current_price_usd;
                $minUsd = max(1.0, (float) config('services.swap.min_amount_usd', 1)) * 5;
                if ($price !== null && is_numeric($price) && (float) $price > 0) {
                    $min = AmountNormalizer::roundForDisplay((string) ($minUsd / (float) $price), true);

                    return "Amount is too small to cover network fees on this route. Try at least about {$min} {$asset->symbol}.";
                }

                return 'Amount is too small to cover network fees on this route. Try a larger amount.';
            }
        }

        return null;
    }

    /**
     * Active source/destination mappings for one enabled provider.
     *
     * @return array{0: ?ProviderSupportedAsset, 1: ?ProviderSupportedAsset}
     */
    private function providerMappings(string $providerSlug, int $sourceAssetId, int $destAssetId): array
    {
        $find = fn (int $assetId) => ProviderSupportedAsset::query()
            ->whereHas('provider', fn ($q) => $q->where('slug', $providerSlug)->where('is_enabled', true))
            ->where('crypto_asset_id', $assetId)
            ->where('is_active', true)
            ->with('provider')
            ->first();

        return [$find($sourceAssetId), $find($destAssetId)];
    }

    /**
     * USD value from the catalog price (synced from NEAR Intents /v0/tokens). Null if unknown.
     */
    private function estimateUsd(?string $amountHuman, CryptoAsset $asset): ?string
    {
        $price = $asset->current_price_usd;
        if ($amountHuman === null || $price === null || !is_numeric($price) || (float) $price <= 0 || !is_numeric($amountHuman)) {
            return null;
        }

        return bcmul((string) $amountHuman, (string) $price, 2);
    }
}
