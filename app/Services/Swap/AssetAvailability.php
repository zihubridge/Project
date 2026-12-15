<?php

namespace App\Services\Swap;

use App\Models\CryptoAsset;
use App\Models\ProviderSupportedAsset;
use App\Services\Providers\ProviderHealth;
use App\Services\Providers\SwapProviderRegistry;
use Throwable;

/**
 * Which catalog assets can be quoted right now.
 *
 * An asset is available when at least one registered, enabled provider that is not marked down
 * (see ProviderHealth) lists it. Assets on a network with fallback routes (e.g. Stellar) also count
 * when the default provider is up, because the first leg goes through it.
 * Coins stay in the catalog either way; the widget just shows them as "unavailable".
 */
class AssetAvailability
{
    /** @var array<int, true>|null */
    private ?array $available = null;

    public function __construct(private readonly SwapProviderRegistry $registry) {}

    /** @return string[] slugs of providers that are registered and not marked down */
    public function upProviderSlugs(): array
    {
        return array_values(array_filter(
            array_keys($this->registry->all()),
            fn (string $slug) => !ProviderHealth::isDown($slug)
        ));
    }

    public function isAvailable(int $assetId): bool
    {
        $map = $this->availableIds();

        // Could not work it out: do not block anything.
        return $map === null || isset($map[$assetId]);
    }

    /** @return array<int, true>|null asset id => true; null if it could not be computed */
    public function availableIds(): ?array
    {
        if ($this->available !== null) {
            return $this->available;
        }

        try {
            $up = $this->upProviderSlugs();
            $ids = [];

            if ($up) {
                ProviderSupportedAsset::query()
                    ->where('is_active', true)
                    ->whereHas('provider', fn ($q) => $q->whereIn('slug', $up)->where('is_enabled', true))
                    ->pluck('crypto_asset_id')
                    ->each(function ($id) use (&$ids) {
                        $ids[(int) $id] = true;
                    });
            }

            $default = (string) config('services.swap.default_provider', 'near_intents');
            if (in_array($default, $up, true)) {
                CryptoAsset::query()
                    ->where('is_enabled', true)
                    ->whereHas('network.fallbackRoutes', fn ($q) => $q->where('is_enabled', true))
                    ->pluck('id')
                    ->each(function ($id) use (&$ids) {
                        $ids[(int) $id] = true;
                    });
            }

            return $this->available = $ids;
        } catch (Throwable) {
            return null;
        }
    }
}
