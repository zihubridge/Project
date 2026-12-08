<?php

namespace Database\Seeders;

use App\Models\BlockchainNetwork;
use App\Models\CryptoAsset;
use App\Models\FallbackRoute;
use App\Models\SwapProvider;
use Illuminate\Database\Seeder;

/**
 * Seeds the Stellar multi-hop fallback routes.
 *
 * NEAR Intents has no XLM liquidity ("No liquidity available" for ETH -> XLM),
 * but it does quote ETH/USDC/etc -> USDC on Stellar. So the primary route is:
 *   source (any chain) --NEAR Intents--> USDC (Stellar) --SDEX path payment--> XLM / any Stellar asset
 * The XLM-intermediate route is kept as a lower-priority backup.
 *
 * Must run AFTER `php artisan swap:sync-catalog` (assets must exist). The sync command now runs it automatically.
 * Min/max amounts are in INTERMEDIATE asset units.
 */
class FallbackRouteSeeder extends Seeder
{
    /** Circle USDC issuer on Stellar mainnet. */
    public const STELLAR_USDC_ISSUER = 'GA5ZSEJYB37JRC5AVCIA5MOP4RHTM335X2KGX3IHOJAPP5RE34K4KZVN';

    public function run(): void
    {
        $stellarNetwork = BlockchainNetwork::where('slug', 'stellar')->first();
        if (!$stellarNetwork) {
            return;
        }

        $nearIntentsProvider = SwapProvider::where('slug', 'near_intents')->first()
            ?: SwapProvider::first();
        if (!$nearIntentsProvider) {
            return;
        }

        $usdcAsset = CryptoAsset::where('blockchain_network_id', $stellarNetwork->id)
            ->where('symbol', 'USDC')
            ->where('contract_or_issuer', self::STELLAR_USDC_ISSUER)
            ->first();

        $xlmAsset = CryptoAsset::where('blockchain_network_id', $stellarNetwork->id)
            ->where(function ($q) {
                $q->where('symbol', 'XLM')->orWhere('is_native', true);
            })
            ->first();

        $common = [
            'first_leg_provider_id' => $nearIntentsProvider->id,
            'max_slippage_bps' => 300,
            'required_wallet_type' => 'stellar_freighter',
            'is_enabled' => true,
        ];

        if ($usdcAsset) {
            FallbackRoute::updateOrCreate(
                [
                    'destination_network_id' => $stellarNetwork->id,
                    'destination_token_id' => null,
                    'intermediate_asset_id' => $usdcAsset->id,
                    'second_leg_adapter_key' => 'stellar_sdex',
                ],
                $common + [
                    'priority' => 5,
                    'min_amount' => 1.0,       // 1 USDC
                    'max_amount' => 50000.0,   // 50k USDC
                    'account_requirements_note' => 'Stellar account must be activated and have a USDC trustline (leg 1 delivers USDC), plus a trustline for the final asset if it is not XLM.',
                    'notes' => 'Primary Stellar fallback: NEAR Intents -> USDC (Stellar), then SDEX path payment USDC -> destination asset.',
                ]
            );
        }

        if ($xlmAsset) {
            FallbackRoute::updateOrCreate(
                [
                    'destination_network_id' => $stellarNetwork->id,
                    'destination_token_id' => null,
                    'intermediate_asset_id' => $xlmAsset->id,
                    'second_leg_adapter_key' => 'stellar_sdex',
                ],
                $common + [
                    'priority' => 20,
                    'min_amount' => 5.0,        // 5 XLM
                    'max_amount' => 500000.0,
                    'account_requirements_note' => 'Stellar account must be activated and have trustline established',
                    'notes' => 'Backup Stellar fallback via native XLM (only works when NEAR Intents has XLM liquidity).',
                ]
            );
        }
    }
}
