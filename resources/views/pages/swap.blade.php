@extends('layout.master')

@php
    // $pair is set on pair landing pages (/swap/btc-to-usdt), null on the homepage.
    $pair = $pair ?? null;
    $pairIsLive = $pairIsLive ?? true;
    $relatedPairs = $relatedPairs ?? [];
    $featuredPairs = $featuredPairs ?? app(\App\Services\Swap\SwapPairCatalog::class)->featured();
    $pairIsAvailable = $pairIsAvailable ?? true;
    // Same value the providers charge (admin Platform fees page), so stats and quotes always match.
    $platformFeeLabel = \App\Models\PlatformFeeConfiguration::publicFeeLabel();

    $homeFaqs = [
        ['Do I need an account?', 'No. Pick your pair, paste your address and send the deposit. There is no sign-up and no KYC on our side.'],
        ['Does ZihuBridge hold my funds?', 'No. Each exchange uses a one-time deposit address from the NEAR Intents network, and solvers deliver directly to your wallet.'],
        ['What if the price moves?', 'Every quote locks a guaranteed minimum based on your slippage. If a solver cannot meet it, the order is not filled and your deposit is refunded.'],
        ['How long does an exchange take?', 'Most finish in a few minutes. It depends on confirmation times of the networks involved. The widget shows an estimate with each quote.'],
        ['What are the fees?', 'A ' . $platformFeeLabel . ' platform fee plus solver fees, all included in the quote you see. Network gas on the sending side is paid from your wallet.'],
        ['How do I track my exchange?', 'Paste the exchange ID from your order page into the tracker above, or open Track & history.'],
    ];
    // One list feeds both the visible FAQ and the FAQPage schema.
    $pageFaqs = $pair ? $pair['faqs'] : $homeFaqs;
@endphp

@section('title', $pair ? $pair['title'] : 'ZihuBridge: Cross-Chain Crypto Swap Without Sign-Up or KYC')
@section('description', $pair ? $pair['description'] : 'Non-custodial cross-chain swap for BTC, ETH, SOL, USDT, USDC, XRP and 100+ coins. No account, no KYC, coins go straight to your wallet in minutes.')
@if ($pair && !$pairIsLive)
    @section('robots', 'noindex, follow')
@endif

@push('schema')
@php
    $orgId = rtrim(config('app.url') ?: url('/'), '/') . '/#organization';
    $seoSchema = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'WebApplication',
                'name' => 'ZihuBridge Cross-Chain Swap',
                'url' => url('/'),
                'applicationCategory' => 'FinanceApplication',
                'operatingSystem' => 'Any (web browser)',
                'description' => 'Non-custodial cross-chain crypto swap. Exchange coins between Bitcoin, Ethereum, Solana, Tron, Stellar, XRP Ledger, NEAR and more without an account.',
                'publisher' => ['@id' => $orgId],
            ],
            [
                '@type' => 'FAQPage',
                'mainEntity' => array_map(fn ($f) => [
                    '@type' => 'Question',
                    'name' => $f[0],
                    'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]],
                ], $pageFaqs),
            ],
        ],
    ];
    if ($pair) {
        $seoSchema['@graph'][] = [
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => url('/')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Swap pairs', 'item' => route('swap.pairs')],
                ['@type' => 'ListItem', 'position' => 3, 'name' => $pair['h1'], 'item' => $pair['url']],
            ],
        ];
    }
@endphp
<script type="application/ld+json">{!! json_encode($seoSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush

@php
    // Homepage "Top pairs": two columns from config/swap_pairs.php 'featured'.
    [$pairs, $pairs2] = array_pad(array_chunk($featuredPairs, (int) ceil(max(count($featuredPairs), 1) / 2)), 2, []);
@endphp

@section('hero')
    <section class="relative pt-6 pb-16 sm:pt-10 sm:pb-24">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            <div class="text-center max-w-3xl mx-auto">
                <h1 class="text-[36px] sm:text-[52px] lg:text-[60px] leading-[1.05] text-white">
                    {{ $pair ? $pair['h1'] : 'Swap crypto across chains' }}
                </h1>
                <p class="mt-4 text-base sm:text-lg text-band-ink-2">
                    @if ($pair)
                        Send {{ $pair['from']['name'] }} ({{ $pair['from']['ticker'] }}) on {{ $pair['from']['network_name'] }}, get {{ $pair['to']['name'] }} ({{ $pair['to']['ticker'] }}) on {{ $pair['to']['network_name'] }}. No sign-up, no KYC, non-custodial.
                    @else
                        Non-custodial cross-chain swaps for BTC, ETH, SOL, USDT and 100+ coins. No sign-up, no KYC. Your coins go straight to your wallet.
                    @endif
                </p>
            </div>

            <!-- ============================ EXCHANGE WIDGET ============================ -->
            <div id="swapTerminalApp" class="card card-lift relative mt-10 max-w-[980px] mx-auto p-4 sm:p-6 text-ink"
                @if ($pair)
                    data-source-network="{{ $pair['from']['network'] }}" data-source-symbol="{{ $pair['from']['symbol'] }}"
                    data-dest-network="{{ $pair['to']['network'] }}" data-dest-symbol="{{ $pair['to']['symbol'] }}"
                @endif>

                <div class="flex flex-wrap items-center justify-between gap-3 px-1 pb-4">
                    <div class="flex items-center gap-2">
                        <span class="text-lg font-heading font-semibold">Exchange</span>
                        <span class="hidden sm:inline-flex items-center gap-1.5 text-xs text-ink-4">
                            <span class="w-1.5 h-1.5 rounded-full bg-ok"></span> Live quotes
                        </span>
                    </div>

                    <div class="flex items-center gap-1 rounded-xl bg-surface-2 border border-line p-1 text-xs">
                        <span class="text-ink-4 pl-2 pr-1 font-medium">Slippage</span>
                        <button type="button" data-slippage-bps="50"
                            class="slippage-btn px-3 py-1 rounded-full text-ink-3 hover:text-ink transition text-xs font-medium tabular-nums cursor-pointer">0.5%</button>
                        <button type="button" data-slippage-bps="100"
                            class="slippage-btn px-3 py-1 rounded-full bg-ink text-canvas font-semibold text-xs tabular-nums cursor-pointer">1.0%</button>
                        <button type="button" data-slippage-bps="200"
                            class="slippage-btn px-3 py-1 rounded-full text-ink-3 hover:text-ink transition text-xs font-medium tabular-nums cursor-pointer">2.0%</button>
                    </div>
                </div>

                @if ($pair && !$pairIsAvailable)
                    <div class="mb-4 p-3 rounded-xl bg-amber-500/10 border border-amber-500/30 text-sm text-amber-200">
                        {{ $pair['from_label'] }} to {{ $pair['to_label'] }} is temporarily unavailable because a liquidity provider is down. It comes back automatically. You can pick another pair below meanwhile.
                    </div>
                @endif

                <!-- Send / Receive -->
                <div class="relative grid grid-cols-1 md:grid-cols-2 gap-2 md:gap-3">

                    <div class="swap-field p-4 sm:p-5">
                        <div class="flex items-center justify-between text-sm">
                            <span class="font-medium text-ink-3">You send</span>
                            <span id="sourceAssetPriceLabel" class="tabular-nums text-xs text-ink-4"></span>
                        </div>
                        <label for="swapAmountInput" class="sr-only">Amount to send</label>
                        <input id="swapAmountInput" type="text" inputmode="decimal" value="1" placeholder="0.00"
                            class="mt-2 w-full bg-transparent text-ink placeholder-ink-5 focus:outline-none" />
                        <div id="amountInUsdEstimate" class="text-xs tabular-nums text-ink-4 h-4"></div>
                        <div class="mt-4 grid grid-cols-2 gap-2">
                            <div>
                                <label for="sourceNetworkSelect" class="block mb-1 px-1 text-[11px] font-medium uppercase tracking-wide text-ink-4">1. Network</label>
                                <div class="relative">
                                    <img id="sourceNetworkLogo" src="data:," alt="" class="coin coin-sm absolute left-3 top-1/2 -translate-y-1/2 hidden pointer-events-none" />
                                    <select id="sourceNetworkSelect" aria-label="Send network" class="swap-select w-full pl-3 py-2.5 text-sm font-semibold focus:outline-none">
                                        <option value="">Loading networks…</option>
                                    </select>
                                </div>
                            </div>
                            <div>
                                <label for="sourceAssetSelect" class="block mb-1 px-1 text-[11px] font-medium uppercase tracking-wide text-ink-4">2. Coin</label>
                                <div class="relative">
                                    <img id="sourceAssetLogo" src="data:," alt="" class="coin coin-sm absolute left-3 top-1/2 -translate-y-1/2 hidden pointer-events-none" />
                                    <select id="sourceAssetSelect" aria-label="Coin to send" class="swap-select w-full pl-3 py-2.5 text-sm font-semibold focus:outline-none">
                                        <option value="">Select coin</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <button id="flipSwapDirectionBtn" type="button" aria-label="Reverse swap direction"
                        class="absolute left-1/2 top-1/2 -translate-x-1/2 -translate-y-1/2 z-10 w-11 h-11 rounded-xl bg-brand text-white flex items-center justify-center shadow-lg shadow-brand/30 ring-4 ring-surface hover:bg-brand-hover transition cursor-pointer md:-rotate-90">
                        <x-icon name="swap" :size="20" />
                    </button>

                    <div class="swap-field p-4 sm:p-5">
                        <div class="flex items-center justify-between text-sm">
                            <span class="font-medium text-ink-3">You get <span class="text-ink-5 font-normal">(estimated)</span></span>
                            <span id="destAssetPriceLabel" class="tabular-nums text-xs text-ink-4"></span>
                        </div>
                        <label for="estimatedOutputInput" class="sr-only">Estimated amount you get</label>
                        <input id="estimatedOutputInput" type="text" readonly placeholder="0.00"
                            class="mt-2 w-full bg-transparent placeholder-ink-5 focus:outline-none" />
                        <div id="amountOutUsdEstimate" class="text-xs tabular-nums text-ink-4 h-4"></div>
                        <div class="mt-4 grid grid-cols-2 gap-2">
                            <div>
                                <label for="destNetworkSelect" class="block mb-1 px-1 text-[11px] font-medium uppercase tracking-wide text-ink-4">1. Network</label>
                                <div class="relative">
                                    <img id="destNetworkLogo" src="data:," alt="" class="coin coin-sm absolute left-3 top-1/2 -translate-y-1/2 hidden pointer-events-none" />
                                    <select id="destNetworkSelect" aria-label="Receive network" class="swap-select w-full pl-3 py-2.5 text-sm font-semibold focus:outline-none">
                                        <option value="">Loading networks…</option>
                                    </select>
                                </div>
                            </div>
                            <div>
                                <label for="destAssetSelect" class="block mb-1 px-1 text-[11px] font-medium uppercase tracking-wide text-ink-4">2. Coin</label>
                                <div class="relative">
                                    <img id="destAssetLogo" src="data:," alt="" class="coin coin-sm absolute left-3 top-1/2 -translate-y-1/2 hidden pointer-events-none" />
                                    <select id="destAssetSelect" aria-label="Coin to get" class="swap-select w-full pl-3 py-2.5 text-sm font-semibold focus:outline-none">
                                        <option value="">Select coin</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Addresses -->
                <div class="mt-3 grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div>
                        <div class="flex items-center justify-between mb-1.5 px-1 text-sm">
                            <label for="recipientAddressInput" class="font-medium text-ink-2">
                                Your <span id="recipientNetworkLabel" class="text-ink">destination</span> address
                            </label>
                            <div class="flex items-center gap-2">
                                <span id="recipientValidationBadge" class="tabular-nums text-xs"></span>
                                <button type="button" data-paste-copy-target="#recipientAddressInput" title="Paste address"
                                    class="text-ink-4 hover:text-ink transition text-xs inline-flex items-center gap-1 cursor-pointer">
                                    <x-icon name="paste" :size="15" /><span>Paste</span>
                                </button>
                            </div>
                        </div>
                        <input id="recipientAddressInput" type="text" placeholder="Where should we send your coins?"
                            class="swap-input w-full px-3.5 py-3 text-sm font-mono placeholder:font-sans placeholder-ink-5" />

                        <div id="recipientMemoContainer" class="hidden mt-3">
                            <label for="recipientMemoInput" class="block mb-1.5 px-1 text-sm font-medium text-ink-2">Memo / destination tag</label>
                            <input id="recipientMemoInput" type="text" placeholder="Required by most exchanges"
                                class="swap-input w-full px-3.5 py-2.5 text-sm font-mono placeholder:font-sans placeholder-ink-5" />
                        </div>
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1.5 px-1 text-sm">
                            <label for="refundAddressInput" class="font-medium text-ink-2">
                                Refund address on <span id="refundNetworkLabel" class="text-ink">source chain</span>
                            </label>
                            <div class="flex items-center gap-2">
                                <button type="button" id="useConnectedWalletForRefundBtn"
                                    class="hidden text-brand hover:underline text-xs font-medium cursor-pointer">Use my wallet</button>
                                <button type="button" data-paste-copy-target="#refundAddressInput" title="Paste address"
                                    class="text-ink-4 hover:text-ink transition text-xs inline-flex items-center gap-1 cursor-pointer">
                                    <x-icon name="paste" :size="15" /><span>Paste</span>
                                </button>
                            </div>
                        </div>
                        <input id="refundAddressInput" type="text" placeholder="Used only if the swap can't be completed"
                            class="swap-input w-full px-3.5 py-3 text-sm font-mono placeholder:font-sans placeholder-ink-5" />
                        <p id="refundValidationMessage" class="mt-1.5 px-1 text-xs text-ink-4">
                            If the price moves past your slippage or the quote expires, you get refunded here.
                        </p>
                    </div>
                </div>

                <!-- Quote details -->
                <div id="quoteDetailsCard" class="hidden mt-4 rounded-2xl bg-surface-2 border border-line p-4 text-sm tabular-nums">
                    <dl class="quote-details grid grid-cols-2 md:grid-cols-5 gap-x-4 gap-y-3 [&>div]:min-w-0 [&_dd]:break-words [&_dd]:[overflow-wrap:anywhere]">
                        <div><dt class="text-xs text-ink-4">Provider</dt><dd id="quoteProviderBadge" class="mt-0.5 font-medium text-ink"></dd></div>
                        <div><dt class="text-xs text-ink-4">Rate</dt><dd id="quoteRateText" class="mt-0.5 text-ink"></dd></div>
                        <div><dt class="text-xs text-ink-4">Guaranteed minimum</dt><dd id="quoteMinOutText" class="mt-0.5 font-semibold text-emerald-400"></dd></div>
                        <div><dt class="text-xs text-ink-4">Platform fee</dt><dd id="quoteFeeText" class="mt-0.5 text-ink"></dd></div>
                        <div><dt class="text-xs text-ink-4">Estimated time</dt><dd id="quoteEtaText" class="mt-0.5 text-ink"></dd></div>
                    </dl>
                </div>

                <div id="swapErrorBanner" class="hidden mt-4 p-3 rounded-xl bg-rose-950/60 border border-rose-500/40 text-sm text-rose-200"></div>

                <div class="mt-5 flex flex-col-reverse sm:flex-row gap-2.5">
                    <button id="refreshQuoteBtn" type="button" class="btn btn-soft h-14 px-6 text-sm sm:w-48">
                        Refresh quote
                    </button>
                    <button id="initiateSwapBtn" type="button" disabled
                        class="btn btn-primary h-14 flex-1 text-base disabled:opacity-50 disabled:cursor-not-allowed">
                        Exchange now
                    </button>
                </div>

                <p class="mt-3 text-center text-xs text-ink-4">
                    By exchanging you agree to the <a href="{{ route('terms') }}" class="underline hover:text-ink">Terms of Service</a>.
                </p>
            </div>

            <!-- Trust strip -->
            <ul class="mt-8 max-w-[980px] mx-auto grid grid-cols-2 md:grid-cols-4 gap-3 text-sm text-band-ink-2">
                <li class="flex items-center gap-2.5"><x-icon name="eye-off" class="text-cyan" /> No account needed</li>
                <li class="flex items-center gap-2.5"><x-icon name="shield" class="text-cyan" /> Non-custodial</li>
                <li class="flex items-center gap-2.5"><x-icon name="lock" class="text-cyan" /> Minimum locked in</li>
                <li class="flex items-center gap-2.5"><x-icon name="refund" class="text-cyan" /> Automatic refunds</li>
            </ul>
        </div>
    </section>
@endsection

@section('content')
<main class="text-ink">

    @if ($pair)
        @include('pages.partials.pair-content', ['pair' => $pair, 'relatedPairs' => $relatedPairs])
    @endif

    <!-- Stats + tracker -->
    <section class="border-b border-line bg-surface">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
            <dl class="grid grid-cols-3 gap-6 sm:gap-12">
                <div><dt class="text-xs text-ink-4">Networks</dt><dd class="text-2xl font-heading font-semibold tabular-nums"><span id="statActiveNetworks">--</span></dd></div>
                <div><dt class="text-xs text-ink-4">Coins</dt><dd class="text-2xl font-heading font-semibold tabular-nums"><span id="statActiveAssets">--</span></dd></div>
                <div><dt class="text-xs text-ink-4">Platform fee</dt><dd class="text-2xl font-heading font-semibold tabular-nums">{{ $platformFeeLabel }}</dd></div>
            </dl>
            <form id="quickTrackSwapForm" class="flex w-full lg:w-[460px] gap-2">
                <label for="quickTrackSwapInput" class="sr-only">Exchange ID</label>
                <div class="relative flex-1">
                    <x-icon name="search" :size="18" class="absolute left-3 top-1/2 -translate-y-1/2 text-ink-4" />
                    <input id="quickTrackSwapInput" type="text" placeholder="Track an exchange: paste its ID"
                        class="swap-input w-full pl-10 pr-3 py-3 text-sm font-mono placeholder:font-sans placeholder-ink-5" />
                </div>
                <button type="submit" class="btn btn-soft px-5 text-sm">Track</button>
            </form>
        </div>
    </section>

    <!-- Popular routes -->
    <section class="py-16 sm:py-24">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-8">
                <div>
                    <div class="eyebrow">Popular routes</div>
                    <h2 class="mt-2 text-3xl sm:text-4xl">Top pairs on ZihuBridge</h2>
                </div>
                <a href="{{ route('swap.pairs') }}" class="text-sm font-medium text-brand hover:underline inline-flex items-center gap-1">All swap pairs <x-icon name="arrow-right" :size="16" /></a>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                @foreach ([['Cross-chain', $pairs], ['Stellar, XRP & more', $pairs2]] as [$title, $list])
                    <div>
                        <h3 class="text-base font-semibold mb-3">{{ $title }}</h3>
                        <ol class="card divide-y divide-line overflow-hidden">
                            @foreach ($list as $i => $fp)
                                @php [$from, $fromNet, $to, $toNet] = [$fp['from']['ticker'], $fp['from']['network_name'], $fp['to']['ticker'], $fp['to']['network_name']]; @endphp
                                <li>
                                    <a href="{{ $fp['url'] }}" title="{{ $fp['h1'] }}" class="flex items-center gap-3 px-4 py-3.5 hover:bg-surface-2 transition group">
                                        <span class="w-5 text-xs tabular-nums text-ink-5">{{ $i + 1 }}</span>
                                        <x-coin :symbol="$from" />
                                        <span class="font-semibold">{{ $from }}</span>
                                        <span class="ticker hidden sm:inline-flex">{{ $fromNet }}</span>
                                        <x-icon name="arrow-right" :size="16" class="text-ink-5 mx-1" />
                                        <x-coin :symbol="$to" />
                                        <span class="font-semibold">{{ $to }}</span>
                                        <span class="ticker hidden sm:inline-flex">{{ $toNet }}</span>
                                        <x-icon name="chevron-down" :size="16" class="ml-auto -rotate-90 text-ink-5 group-hover:text-brand transition" />
                                    </a>
                                </li>
                            @endforeach
                        </ol>
                    </div>
                @endforeach
            </div>
            <p class="mt-4 text-xs text-ink-4">Pairs depend on live solver liquidity. Pick any coin in the widget to get a real quote.</p>
        </div>
    </section>

    <!-- Why ZihuBridge -->
    <section class="py-16 sm:py-24 bg-surface border-y border-line">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="max-w-2xl">
                <div class="eyebrow">Why ZihuBridge</div>
                <h2 class="mt-2 text-3xl sm:text-4xl">Built so you never hand over your coins</h2>
            </div>
            <div class="mt-10 grid grid-cols-1 sm:grid-cols-2 gap-4">
                @foreach ([
                    ['shield', 'Non-custodial', 'Your coins never sit in our wallets', 'Each exchange gets its own deposit address. Solvers deliver straight to the address you choose.'],
                    ['eye-off', 'Privacy', 'No sign-up required', 'No account, no email, no password. Paste an address and swap.'],
                    ['route', 'Wide choice', '35+ networks in one place', 'Bitcoin, Ethereum and its L2s, Solana, Stellar, XRP Ledger, NEAR, TON, Tron and more.'],
                    ['refund', 'Safety net', 'Refunds happen automatically', 'If an order can\'t be filled at your minimum, the deposit goes back to your refund address.'],
                ] as [$icon, $tag, $title, $body])
                    <article class="relative overflow-hidden rounded-[20px] border border-line bg-canvas p-6 sm:p-8">
                        <div class="absolute -right-10 -top-10 w-40 h-40 rounded-full bg-brand-soft"></div>
                        <div class="relative flex items-start justify-between gap-6">
                            <div>
                                <div class="text-xs font-semibold text-ink-4">{{ $tag }}</div>
                                <h3 class="mt-2 text-xl">{{ $title }}</h3>
                                <p class="mt-2 text-sm text-ink-3 leading-relaxed max-w-sm">{{ $body }}</p>
                            </div>
                            <div class="shrink-0 w-14 h-14 rounded-2xl bg-gradient-to-br from-brand to-[#4F7BFF] text-white flex items-center justify-center shadow-lg shadow-brand/25">
                                <x-icon :name="$icon" :size="28" />
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <!-- How it works -->
    <section class="py-16 sm:py-24">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-2xl mx-auto">
                <div class="eyebrow">How it works</div>
                <h2 class="mt-2 text-3xl sm:text-4xl">Four steps, one deposit</h2>
            </div>
            <ol class="mt-12 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                @foreach ([
                    ['Choose your pair', 'Pick the coin and network you send, and the coin and network you want back.'],
                    ['Add your address', 'Paste the wallet that should receive the coins, plus a refund address.'],
                    ['Send the deposit', 'Send the exact amount to your one-time deposit address, or pay from a connected wallet.'],
                    ['Receive your coins', 'Solvers fill the order and the coins land in your wallet. Track it any time.'],
                ] as $i => [$t, $b])
                    <li class="card p-6">
                        <span class="step-num tabular-nums">{{ $i + 1 }}</span>
                        <h3 class="mt-5 text-lg">{{ $t }}</h3>
                        <p class="mt-2 text-sm text-ink-3 leading-relaxed">{{ $b }}</p>
                    </li>
                @endforeach
            </ol>
            <div class="mt-10 text-center">
                <a href="#swapTerminalApp" class="btn btn-primary h-12 px-7 text-sm">Start an exchange <x-icon name="arrow-right" :size="18" /></a>
            </div>
        </div>
    </section>

    <!-- Networks -->
    <section id="networks" class="py-16 sm:py-24 bg-surface border-y border-line">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6">
                <div class="max-w-2xl">
                    <div class="eyebrow">Networks</div>
                    <h2 class="mt-2 text-3xl sm:text-4xl">Supported networks</h2>
                    <p class="mt-3 text-ink-3">
                        Live catalog from NEAR Intents: <span class="font-semibold text-ink"><span id="coverageNetworksCount">--</span> networks</span> and
                        <span class="font-semibold text-ink"><span id="coverageAssetsCount">--</span> coins</span>. Tap a network to use it in the widget.
                    </p>
                </div>
                <button id="toggleNetworkDirectoryBtn" type="button" class="btn btn-soft h-11 px-5 text-sm self-start lg:self-auto">
                    <span id="toggleNetworkDirectoryText">Explore Full Network Directory</span>
                    <span id="networkDirectoryChevron" class="inline-flex transition-transform duration-200"><x-icon name="chevron-down" :size="18" /></span>
                </button>
            </div>

            <div class="mt-8 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
                @foreach ([['ethereum', 'Ethereum', 'ETH', 'EVM', 'eth'], ['arbitrum', 'Arbitrum', 'ARB', 'EVM rollup', 'arb'], ['base', 'Base', 'ETH', 'EVM rollup', 'base'], ['solana', 'Solana', 'SOL', 'SVM', 'sol'], ['stellar', 'Stellar', 'XLM', 'Stellar', 'stellar'], ['near', 'NEAR', 'NEAR', 'NEAR', 'near']] as [$slug, $name, $sym, $fam, $netIcon])
                    <button type="button" data-network-slug="{{ $slug }}"
                        class="representative-net-btn card p-4 text-left hover:border-brand transition cursor-pointer flex items-center gap-3">
                        <x-coin :symbol="$sym" :network="$netIcon" size="coin-lg" />
                        <span>
                            <span class="block font-semibold text-sm">{{ $name }}</span>
                            <span class="block text-xs text-ink-4">{{ $fam }}</span>
                        </span>
                    </button>
                @endforeach
            </div>

            <div id="fullNetworkDirectoryPanel" class="hidden mt-8">
                <div id="dynamicNetworksGrid">
                    <div class="py-8 text-center text-sm text-ink-4">Loading networks…</div>
                </div>
            </div>
        </div>
    </section>

    <!-- Coins -->
    <section id="token-discovery" class="py-16 sm:py-24">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-8">
                <div class="max-w-2xl">
                    <div class="eyebrow">Coins</div>
                    <h2 class="mt-2 text-3xl sm:text-4xl">Listed coins</h2>
                    <p class="mt-3 text-ink-3">Verified assets from the live catalog. Availability still depends on solver quotes.</p>
                </div>
            </div>

            <div id="tokenDiscoveryTableBody" class="card divide-y divide-line overflow-hidden">
                @foreach ([['ETH', 'Ethereum', 'Ethereum · Native'], ['USDC', 'USD Coin', 'Ethereum, Arbitrum, Base, Solana · Stablecoin'], ['SOL', 'Solana', 'Solana · Native'], ['BTC', 'Bitcoin', 'Bitcoin · Native']] as [$sym, $name, $meta])
                    <div class="flex items-center gap-4 px-4 sm:px-5 py-4">
                        <x-coin :symbol="$sym" size="coin-lg" />
                        <div class="min-w-0 flex-1">
                            <div class="font-semibold">{{ $name }} <span class="ml-1 text-xs font-medium text-ink-4">{{ $sym }}</span></div>
                            <div class="text-xs text-ink-4 truncate">{{ $meta }}</div>
                        </div>
                        <a href="#swapTerminalApp" class="btn btn-soft h-9 px-4 text-xs">Swap</a>
                    </div>
                @endforeach
            </div>

            <!-- Listing CTA -->
            <div class="band mt-12 rounded-[24px] p-8 sm:p-12 flex flex-col lg:flex-row lg:items-center justify-between gap-8">
                <div class="max-w-xl">
                    <div class="eyebrow">For token teams</div>
                    <h3 class="mt-2 text-2xl sm:text-3xl text-white">List your token on ZihuBridge</h3>
                    <p class="mt-3 text-band-ink-2">Get cross-chain reach without locking liquidity in a bridge. We review contract provenance, price feeds and solver routing.</p>
                </div>
                <a href="{{ route('contact') }}" class="btn bg-white text-band hover:bg-white/90 h-12 px-6 text-sm shrink-0">Apply for listing <x-icon name="arrow-right" :size="18" /></a>
            </div>
        </div>
    </section>

    <!-- FAQ -->
    <section class="py-16 sm:py-24 bg-surface border-t border-line">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center">
                <div class="eyebrow">FAQ</div>
                <h2 class="mt-2 text-3xl sm:text-4xl">Questions, answered</h2>
            </div>
            <div class="faq mt-10 space-y-3">
                @foreach ($pageFaqs as [$q, $a])
                    <details class="card px-5 sm:px-6">
                        <summary class="flex items-center justify-between gap-4 py-5 font-semibold">
                            {{ $q }}
                            <span class="faq-plus w-8 h-8 shrink-0 rounded-lg bg-surface-2 text-ink-3 flex items-center justify-center text-lg leading-none">+</span>
                        </summary>
                        <p class="pb-5 -mt-1 text-sm text-ink-3 leading-relaxed">{{ $a }}</p>
                    </details>
                @endforeach
            </div>
        </div>
    </section>
</main>
@endsection
