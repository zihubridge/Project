<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\SwapOrder;
use App\Services\Swap\SwapPairCatalog;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SwapPageController extends Controller
{
    public function index(SwapPairCatalog $pairs): View
    {
        return view('pages.swap', [
            'recentSwaps' => $this->recentSwaps(),
            'featuredPairs' => $pairs->featured(),
        ]);
    }

    /** SEO landing page for one pair, e.g. /swap/btc-to-usdt. Same widget, preselected. */
    public function pair(string $pair, SwapPairCatalog $pairs): View
    {
        $data = $pairs->find($pair);
        abort_if($data === null, 404);

        return view('pages.swap', [
            'recentSwaps' => $this->recentSwaps(),
            'featuredPairs' => $pairs->featured(),
            'pair' => $data,
            'pairIsLive' => $pairs->isLive($data),
            'pairIsAvailable' => $pairs->isAvailable($data),
            'relatedPairs' => $pairs->related($data),
        ]);
    }

    /** Directory of every pair page (helps users and crawlers find them). */
    public function pairs(SwapPairCatalog $pairs): View
    {
        return view('pages.pairs', [
            'pairs' => $pairs->all(),
        ]);
    }

    private function recentSwaps()
    {
        return SwapOrder::with(['sourceNetwork', 'destinationNetwork', 'sourceAsset', 'destinationAsset'])
            ->where('status', 'COMPLETED')
            ->orderByDesc('completed_at')
            ->limit(6)
            ->get();
    }

    public function show(string $uuid): View|Response
    {
        // Unknown or malformed exchange ID: branded "Exchange not found" page (404).
        if (!Str::isUuid($uuid)) {
            return response()->view('errors.swap-not-found', ['uuid' => $uuid], 404);
        }

        $order = SwapOrder::with([
            'provider',
            'sourceNetwork',
            'destinationNetwork',
            'sourceAsset',
            'destinationAsset',
            'steps',
            'histories',
        ])->where('swap_uuid', $uuid)->first();

        if (!$order) {
            return response()->view('errors.swap-not-found', ['uuid' => $uuid], 404);
        }

        return view('pages.swap-status', [
            'order' => $order,
        ]);
    }

    public function history(): View
    {
        return view('pages.history');
    }
}

