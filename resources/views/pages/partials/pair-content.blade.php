{{-- Pair landing page content (/swap/{from}-to-{to}). Text is built in App\Services\Swap\SwapPairCatalog. --}}
@php
    $f = $pair['from'];
    $t = $pair['to'];
    $steps = [
        ['Choose the pair', "Select {$f['ticker']} on {$f['network_name']} under \"You send\" and {$t['ticker']} on {$t['network_name']} under \"You get\". This page already sets it for you."],
        ['Enter amount and address', "Type how much {$f['ticker']} you want to swap and paste the {$t['network_name']} address that should receive {$t['ticker']}. Add a {$f['network_name']} refund address too."],
        ["Send your {$f['ticker']}", "Send {$f['ticker']} to the one-time deposit address shown on your order page. You can also pay from a connected wallet."],
        ["Receive {$t['ticker']}", "Once {$f['network_name']} confirms the deposit, {$t['ticker']} is delivered straight to your wallet. Track it live with your exchange ID."],
    ];
@endphp
<section class="py-14 sm:py-20">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
        <nav aria-label="Breadcrumb" class="text-xs text-ink-4 mb-6">
            <ol class="flex flex-wrap items-center gap-1.5">
                <li><a href="{{ route('home') }}" class="hover:text-ink">Home</a></li>
                <li aria-hidden="true">/</li>
                <li><a href="{{ route('swap.pairs') }}" class="hover:text-ink">Swap pairs</a></li>
                <li aria-hidden="true">/</li>
                <li class="text-ink-3" aria-current="page">{{ $pair['from_label'] }} to {{ $pair['to_label'] }}</li>
            </ol>
        </nav>

        <div class="eyebrow">Step by step</div>
        <h2 class="mt-2 text-3xl sm:text-4xl">How to swap {{ $pair['from_label'] }} to {{ $pair['to_label'] }}</h2>
        <ol class="mt-8 grid grid-cols-1 sm:grid-cols-2 gap-4">
            @foreach ($steps as $i => [$title, $body])
                <li class="card p-5 sm:p-6">
                    <div class="text-xs font-semibold text-brand tabular-nums">Step {{ $i + 1 }}</div>
                    <h3 class="mt-1.5 text-lg">{{ $title }}</h3>
                    <p class="mt-2 text-sm text-ink-3 leading-relaxed">{{ $body }}</p>
                </li>
            @endforeach
        </ol>

        <div class="mt-14 grid grid-cols-1 md:grid-cols-2 gap-4">
            @foreach ([$f, $t] as $c)
                <article class="card p-5 sm:p-6">
                    <div class="flex items-center gap-3">
                        <x-coin :symbol="$c['symbol']" />
                        <h2 class="text-xl">About {{ $c['name'] }} ({{ $c['ticker'] }})</h2>
                    </div>
                    <p class="mt-3 text-sm text-ink-3 leading-relaxed">{{ $c['about'] }}</p>
                    <p class="mt-2 text-sm text-ink-3 leading-relaxed">On ZihuBridge you {{ $c === $f ? 'send' : 'receive' }} it on <strong class="text-ink">{{ $c['network_name'] }}</strong>, where blocks take {{ $c['speed'] }}.</p>
                </article>
            @endforeach
        </div>

        <div class="mt-14">
            <h2 class="text-2xl sm:text-3xl">Good to know before you swap</h2>
            <ul class="mt-5 space-y-3 text-sm text-ink-3 leading-relaxed list-disc pl-5">
                <li>The rate, fees and the minimum {{ $t['ticker'] }} you will get are all shown in the live quote above. Nothing is added later.</li>
                <li>Send only {{ $f['ticker'] }} on {{ $f['network_name'] }} to the deposit address. Coins sent on another network can be lost.</li>
                <li>Double-check that your receiving address is on {{ $t['network_name'] }}.</li>
                @if ($pair['memo_note'])
                    <li>{{ $pair['memo_note'] }}</li>
                @endif
                <li>If the swap cannot be filled at your minimum, your {{ $f['ticker'] }} is refunded automatically to your refund address.</li>
                <li>Quotes depend on live protocol liquidity. If no quote shows, try a different amount or come back a bit later.</li>
            </ul>
        </div>

        @if (count($relatedPairs))
            <div class="mt-14">
                <h2 class="text-2xl sm:text-3xl">Related swaps</h2>
                <div class="mt-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                    @foreach ($relatedPairs as $rp)
                        <a href="{{ $rp['url'] }}" class="card px-4 py-3 flex items-center gap-2 text-sm font-semibold hover:border-brand transition">
                            <x-coin :symbol="$rp['from']['symbol']" size="coin-sm" />
                            {{ $rp['from_label'] }}
                            <x-icon name="arrow-right" :size="14" class="text-ink-5" />
                            <x-coin :symbol="$rp['to']['symbol']" size="coin-sm" />
                            {{ $rp['to_label'] }}
                        </a>
                    @endforeach
                </div>
                <a href="{{ route('swap.pairs') }}" class="mt-4 inline-flex items-center gap-1 text-sm font-medium text-brand hover:underline">See all swap pairs <x-icon name="arrow-right" :size="16" /></a>
            </div>
        @endif
    </div>
</section>
