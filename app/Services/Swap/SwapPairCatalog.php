<?php

namespace App\Services\Swap;

use App\Models\CryptoAsset;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Builds the SEO pair landing pages (/swap/{from}-to-{to}) from config/swap_pairs.php.
 */
class SwapPairCatalog
{
    /** @return array<string, array> slug => pair */
    public function all(): array
    {
        $coins = config('swap_pairs.coins', []);
        $out = [];

        foreach (config('swap_pairs.pairs', []) as [$fromKey, $toKey]) {
            if (!isset($coins[$fromKey], $coins[$toKey]) || $fromKey === $toKey) {
                continue;
            }
            $slug = $fromKey . '-to-' . $toKey;
            $out[$slug] = $this->build($slug, $fromKey, $toKey, $coins[$fromKey], $coins[$toKey]);
        }

        return $out;
    }

    public function find(string $slug): ?array
    {
        return $this->all()[$slug] ?? null;
    }

    /** @return array<int, array> */
    public function featured(): array
    {
        $all = $this->all();

        $list = array_values(array_filter(array_map(fn ($s) => $all[$s] ?? null, config('swap_pairs.featured', []))));

        // Hide pairs that cannot be quoted right now (provider outage); keep the list if all are hit.
        $working = array_values(array_filter($list, fn ($p) => $this->isAvailable($p)));

        return $working ?: $list;
    }

    /** Pairs whose two assets are live in the catalog. */
    public function live(): array
    {
        return array_filter($this->all(), fn ($p) => $this->isLive($p));
    }

    /** Live pairs that can also be quoted right now (no provider outage on either coin). For the sitemap. */
    public function available(): array
    {
        return array_filter($this->live(), fn ($p) => $this->isAvailable($p));
    }

    /** Both coins have a provider that is up right now. Temporary: comes back when the provider does. */
    public function isAvailable(array $pair): bool
    {
        $keys = $this->liveAssetKeys();
        if (!$keys) {
            return true;
        }

        $availability = app(AssetAvailability::class);
        foreach (['from', 'to'] as $side) {
            $ids = $keys[$pair[$side]['network'] . '|' . $pair[$side]['symbol']] ?? [];
            $any = false;
            foreach ($ids as $id) {
                if ($availability->isAvailable((int) $id)) {
                    $any = true;
                    break;
                }
            }
            if (!$any) {
                return false;
            }
        }

        return true;
    }

    public function isLive(array $pair): bool
    {
        $keys = $this->liveAssetKeys();

        // Catalog not reachable or not synced yet: do not hide pages.
        if (!$keys) {
            return true;
        }

        return isset($keys[$pair['from']['network'] . '|' . $pair['from']['symbol']])
            && isset($keys[$pair['to']['network'] . '|' . $pair['to']['symbol']]);
    }

    /** Related pages: same source or same destination, plus the reverse pair. */
    public function related(array $pair, int $limit = 8): array
    {
        $all = $this->all();
        $reverse = $pair['to_key'] . '-to-' . $pair['from_key'];
        $list = [];

        if (isset($all[$reverse])) {
            $list[$reverse] = $all[$reverse];
        }
        foreach ($all as $slug => $p) {
            if ($slug === $pair['slug'] || isset($list[$slug])) {
                continue;
            }
            if ($p['from_key'] === $pair['from_key'] || $p['to_key'] === $pair['to_key']) {
                $list[$slug] = $p;
            }
        }

        return array_slice(array_values($list), 0, $limit);
    }

    /** @return array<string, int[]>|null "network|SYMBOL" => asset ids */
    private function liveAssetKeys(): ?array
    {
        try {
            return Cache::remember('seo:swap-pairs:live-assets:v2', 3600, function () {
                return CryptoAsset::query()
                    ->where('crypto_assets.is_enabled', true)
                    ->whereHas('network', fn ($q) => $q->where('is_enabled', true))
                    ->with('network:id,slug')
                    ->get(['id', 'blockchain_network_id', 'symbol'])
                    ->groupBy(fn ($a) => ($a->network?->slug) . '|' . strtoupper($a->symbol))
                    ->map(fn ($group) => $group->pluck('id')->map(fn ($id) => (int) $id)->all())
                    ->all();
            });
        } catch (Throwable) {
            return null;
        }
    }

    private function build(string $slug, string $fromKey, string $toKey, array $f, array $t): array
    {
        $sameCoin = $f['ticker'] === $t['ticker'];
        $from = $f + ['key' => $fromKey];
        $to = $t + ['key' => $toKey];

        // Labels like "USDT TRC20" for same-coin bridge pages, "BTC" otherwise.
        $fromLabel = $sameCoin ? $f['ticker'] . ' ' . $this->shortNet($f) : $f['ticker'];
        $toLabel = $sameCoin ? $t['ticker'] . ' ' . $this->shortNet($t) : $t['ticker'];

        if ($sameCoin) {
            $title = ($this->shortNet($f) !== $this->plainNet($f) && $this->shortNet($t) !== $this->plainNet($t))
                ? "Bridge {$f['ticker']} {$this->shortNet($f)} to {$this->shortNet($t)} ({$this->plainNet($f)} to {$this->plainNet($t)})"
                : "Bridge {$f['ticker']} from {$this->plainNet($f)} to {$this->plainNet($t)}, No KYC";
            $h1 = "Bridge {$f['ticker']} from {$this->plainNet($f)} to {$this->plainNet($t)}";
            $description = "Move {$f['ticker']} from {$f['network_name']} to {$t['network_name']} in one step. Non-custodial, no sign-up, no KYC. Live quote, locked minimum and auto refund.";
        } else {
            $title = "Swap {$f['ticker']} to {$t['ticker']}: {$f['name']} to {$t['name']}, No KYC";
            $h1 = "Swap {$f['ticker']} to {$t['ticker']}";
            $description = "Exchange {$f['name']} ({$f['ticker']}) for {$t['name']} ({$t['ticker']}) in minutes. Non-custodial, no account, no KYC. Live rate and auto refund to your wallet.";
        }

        $memoNote = in_array($t['network'], ['xrp', 'stellar', 'ton'], true)
            ? "{$t['network_name']} deposits to exchanges often need a destination tag or memo. If you send to an exchange account, add it in the widget."
            : null;

        $faqs = [
            ["How do I swap {$fromLabel} to {$toLabel}?",
                "Pick {$f['ticker']} on {$f['network_name']} as the coin you send and {$t['ticker']} on {$t['network_name']} as the coin you get. Enter the amount, paste your {$t['network_name']} address, and send {$f['ticker']} to the one-time deposit address. {$t['ticker']} arrives in your wallet automatically."],
            ["Do I need an account or KYC to exchange {$f['ticker']} for {$t['ticker']}?",
                'No. ZihuBridge has no sign-up and no KYC on our side. You only need a wallet address to receive the coins.'],
            ["How long does a {$fromLabel} to {$toLabel} swap take?",
                "Most swaps finish in a few minutes. {$f['network_name']} needs to confirm your deposit first ({$f['speed']}), then {$t['ticker']} is sent on {$t['network_name']} ({$t['speed']}). The widget shows an estimate with each quote."],
            ["What if the {$f['ticker']} to {$t['ticker']} rate changes?",
                'Every quote locks a minimum amount you will receive, based on your slippage. If it cannot be met, the swap is not filled and your deposit is refunded to your refund address.'],
            ["Is it safe to swap {$f['ticker']} to {$t['ticker']} on ZihuBridge?",
                'ZihuBridge is non-custodial. We never hold your coins: each order uses a one-time deposit address from a solver network such as NEAR Intents, and solvers deliver straight to your wallet.'],
        ];

        return [
            'slug' => $slug,
            'url' => url('/swap/' . $slug),
            'from_key' => $fromKey,
            'to_key' => $toKey,
            'from' => $from,
            'to' => $to,
            'from_label' => $fromLabel,
            'to_label' => $toLabel,
            'same_coin' => $sameCoin,
            'title' => $title,
            'h1' => $h1,
            'description' => $description,
            'memo_note' => $memoNote,
            'faqs' => $faqs,
        ];
    }

    private function shortNet(array $c): string
    {
        // "Tron (TRC20)" -> "TRC20", "Base" -> "Base"
        return preg_match('/\(([^)]+)\)/', $c['network_name'], $m) ? $m[1] : $c['network_name'];
    }

    private function plainNet(array $c): string
    {
        return trim(preg_replace('/\s*\([^)]*\)/', '', $c['network_name']));
    }
}
