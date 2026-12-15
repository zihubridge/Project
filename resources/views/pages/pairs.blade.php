@extends('layout.master')

@section('title', 'All Crypto Swap Pairs: Cross-Chain Exchange Without KYC')
@section('description', 'Browse every cross-chain swap pair on ZihuBridge: BTC, ETH, SOL, USDT, USDC, XRP, DOGE and more. Non-custodial, no sign-up, no KYC.')

@php
    // Group by the coin you send: "Swap from BTC", "Swap from ETH", ...
    $groups = [];
    foreach ($pairs as $p) {
        $label = $p['same_coin'] ? $p['from']['ticker'] . ' across chains' : 'Swap from ' . $p['from']['ticker'];
        $groups[$label][] = $p;
    }
@endphp

@section('hero')
    <section class="pt-6 pb-14 sm:pt-10 sm:pb-20">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="eyebrow mb-3">Swap pairs</div>
            <h1 class="text-[36px] sm:text-5xl lg:text-[56px] leading-[1.05] text-white">
                All crypto swap pairs
            </h1>
            <p class="mt-4 text-lg text-band-ink-2 leading-relaxed max-w-2xl">
                Pick a pair to open the exchange with it ready to go. Every swap is non-custodial and needs no account. You can also choose any other coin in the widget.
            </p>
        </div>
    </section>
@endsection

@section('content')
<main class="text-ink py-12 md:py-16">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-12">
        @foreach ($groups as $label => $list)
            <section>
                <h2 class="text-2xl">{{ $label }}</h2>
                <ul class="mt-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                    @foreach ($list as $p)
                        <li>
                            <a href="{{ $p['url'] }}" class="card px-4 py-3 flex items-center gap-2 text-sm font-semibold hover:border-brand transition">
                                <x-coin :symbol="$p['from']['symbol']" size="coin-sm" />
                                {{ $p['from_label'] }}
                                <x-icon name="arrow-right" :size="14" class="text-ink-5" />
                                <x-coin :symbol="$p['to']['symbol']" size="coin-sm" />
                                {{ $p['to_label'] }}
                                <span class="ml-auto text-xs font-normal text-ink-4 hidden sm:inline">{{ $p['from']['name'] }} to {{ $p['to']['name'] }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endforeach
    </div>
</main>
@endsection
