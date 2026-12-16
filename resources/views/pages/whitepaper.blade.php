@extends('layout.master')

@section('title', 'Whitepaper: How Non-Custodial Cross-Chain Swaps Work')
@section('description', 'ZihuBridge whitepaper: how a non-custodial cross-chain swap works, routing via NEAR Intents, Relay and other protocols, supported networks, fees and the security model.')

@php
    $toc = [
        ['abstract', 'Abstract'],
        ['problem', '1. The problem'],
        ['solution', '2. The ZihuBridge approach'],
        ['lifecycle', '3. How a swap works'],
        ['routing', '4. Routing and liquidity'],
        ['networks', '5. Networks and assets'],
        ['security', '6. Security model'],
        ['fees', '7. Fees'],
        ['architecture', '8. Architecture'],
        ['roadmap', '9. Roadmap'],
        ['team', '10. Team'],
        ['disclaimer', '11. Disclaimer'],
    ];

    $evmChains = ['Ethereum', 'Arbitrum', 'Base', 'Optimism', 'Polygon', 'BNB Chain', 'Avalanche', 'Gnosis', 'Berachain', 'Abstract', 'X Layer', 'Plasma', 'HyperCore', 'Aurora', 'Monad', 'zkSync Era', 'Linea', 'Scroll', 'Blast', 'Mantle', 'Sonic'];
    $otherChains = ['Bitcoin', 'Solana', 'NEAR Protocol', 'Stellar', 'XRP Ledger', 'TON', 'Tron', 'Sui', 'Aptos', 'Cardano', 'Starknet', 'Litecoin', 'Bitcoin Cash', 'Dogecoin', 'Zcash', 'Dash', 'Movement', 'Aleo'];
@endphp

@section('hero')
    <!-- Hero -->
    <section>
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 pt-6 pb-14 sm:pt-10 sm:pb-20">
            <div class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/5 px-3 py-1 text-xs font-medium text-band-ink-2">
                Whitepaper · Version 2.0 · {{ date('F Y') }}
            </div>
            <h1 class="mt-6 text-[40px] sm:text-[56px] lg:text-[64px] font-semibold leading-[1.02] tracking-[-0.045em] max-w-4xl text-white">
                One deposit.<br>
                <span class="text-gradient-brand">Any chain out.</span>
            </h1>
            <p class="mt-6 text-lg sm:text-xl text-band-ink-2 leading-relaxed max-w-2xl">
                ZihuBridge is a non-custodial cross-chain swap platform. You send one asset on one chain and receive another asset on a different chain, settled straight to your own wallet, with a locked minimum output and automatic refunds.
            </p>
            <div class="mt-8 flex flex-wrap gap-3">
                <a href="{{ route('home') }}" class="btn btn-primary h-12 px-6 text-sm">
                    Start a swap <x-icon name="arrow-right" :size="18" />
                </a>
                <a href="#lifecycle" class="btn btn-band h-12 px-6 text-sm">
                    How it works
                </a>
            </div>

            <dl class="mt-14 grid grid-cols-2 md:grid-cols-4 gap-px rounded-2xl overflow-hidden border border-white/10 bg-white/10">
                <div class="bg-band/60 p-5">
                    <dt class="text-xs text-band-ink-2">Custody</dt>
                    <dd class="mt-1 text-lg font-semibold tracking-tight">Non-custodial</dd>
                </div>
                <div class="bg-band/60 p-5">
                    <dt class="text-xs text-band-ink-2">Execution</dt>
                    <dd class="mt-1 text-lg font-semibold tracking-tight">Multi-protocol</dd>
                </div>
                <div class="bg-band/60 p-5">
                    <dt class="text-xs text-band-ink-2">Networks in catalog</dt>
                    <dd class="mt-1 text-lg font-semibold tracking-tight tabular-nums">35+</dd>
                </div>
                <div class="bg-band/60 p-5">
                    <dt class="text-xs text-band-ink-2">Platform fee</dt>
                    <dd class="mt-1 text-lg font-semibold tracking-tight tabular-nums">1.0% planned</dd>
                </div>
            </dl>
        </div>
    </section>
@endsection

@section('content')
<main class="min-h-screen text-ink antialiased">



    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-14 sm:py-20 grid grid-cols-1 lg:grid-cols-12 gap-12">

        <!-- Table of contents -->
        <aside class="lg:col-span-3">
            <nav aria-label="Whitepaper contents" class="lg:sticky lg:top-24">
                <div class="text-xs font-semibold uppercase tracking-wider text-ink-4 mb-3">Contents</div>
                <ol class="space-y-0.5 text-sm">
                    @foreach ($toc as [$id, $label])
                        <li><a href="#{{ $id }}" class="block rounded-lg px-3 py-1.5 text-ink-3 hover:text-ink hover:bg-surface-2 transition">{{ $label }}</a></li>
                    @endforeach
                </ol>
            </nav>
        </aside>

        <!-- Body -->
        <article class="lg:col-span-9 max-w-3xl wp-prose">

            <section id="abstract">
                <h2>Abstract</h2>
                <p>
                    Value on blockchains is split across dozens of separate networks. Each has its own tokens, wallets, address formats and liquidity. Moving value between them usually means a chain of exchanges, bridges and manual steps, and every step adds cost, delay and risk.
                </p>
                <p>
                    ZihuBridge turns that chain of steps into one action. The user picks what to send and what to receive, gets a quote with a guaranteed minimum, and makes a single deposit. ZihuBridge asks several cross-chain protocols (NEAR Intents, Relay and more) for a quote and uses the best one; that protocol fills the order and deliver the output asset directly to the user's wallet on the destination chain. If an order cannot be filled, the deposit is refunded on the origin chain. ZihuBridge never holds user funds.
                </p>
            </section>

            <section id="problem">
                <h2>1. The problem</h2>
                <p>Users who want to move value across chains face four recurring problems:</p>
                <div class="grid sm:grid-cols-2 gap-3 not-prose mt-5">
                    @foreach ([
                        ['route', 'Fragmented infrastructure', 'A cross-chain move often needs a centralized exchange, a bridge and a DEX. Each hop adds fees, settlement time and a point of failure.'],
                        ['help', 'Complex user experience', 'Different wallets, address formats, memos, destination tags and gas tokens. One wrong field can mean lost funds.'],
                        ['clock', 'High cost and delay', 'Several trades and withdrawals, each with its own spread, network fee and confirmation time.'],
                        ['lock', 'Custody risk', 'Lock-and-mint bridges and custodial services pool large amounts of user funds, which makes them prime targets for exploits.'],
                    ] as [$icon, $title, $body])
                        <div class="rounded-2xl border border-line bg-surface p-5">
                            <div class="w-9 h-9 rounded-xl bg-brand-soft text-brand flex items-center justify-center text-lg"><x-icon :name="$icon" /></div>
                            <h3 class="mt-4 text-base font-semibold tracking-tight">{{ $title }}</h3>
                            <p class="mt-1.5 text-sm text-ink-3 leading-relaxed">{{ $body }}</p>
                        </div>
                    @endforeach
                </div>
            </section>

            <section id="solution">
                <h2>2. The ZihuBridge approach</h2>
                <p>
                    ZihuBridge is an intent-based swap interface. Instead of moving the user's tokens through a series of contracts and wallets, the user states an intent: <em>"I send X on chain A and want at least Y on chain B, delivered to this address."</em> ZihuBridge collects quotes from several cross-chain protocols and the best one fulfils it.
                </p>
                <ul>
                    <li><strong>Single interaction.</strong> One deposit, one output, no visits to other platforms.</li>
                    <li><strong>Guaranteed minimum.</strong> Every quote fixes a minimum output (<code>min_amount_out</code>) derived from the user's slippage setting (0.5%, 1% or 2%).</li>
                    <li><strong>Automatic refunds.</strong> If the order is not filled within the quote window, funds return to the user's refund address on the origin chain.</li>
                    <li><strong>Fewer user errors.</strong> Destination and refund addresses are validated per chain, and memos or tags are shown wherever a chain needs them.</li>
                    <li><strong>No custody.</strong> ZihuBridge does not hold pooled user funds or run its own bridge contracts.</li>
                </ul>
            </section>

            <section id="lifecycle">
                <h2>3. How a swap works</h2>
                <p>Each order moves through four visible stages. Users can follow any order on its status page or in the Swap Explorer using its order ID.</p>
                <ol class="not-prose mt-6 relative border-l border-line-2 ml-3 space-y-7">
                    @foreach ([
                        ['Quote', 'Choose source network and token, destination network and token, amount and slippage. ZihuBridge requests a live quote and shows expected output, minimum output, fees and the quote expiry time. Destination and refund addresses are validated for their chains.'],
                        ['Deposit', 'Confirming the quote creates an order with a one-time deposit address (plus memo, if the chain needs one). The user sends the exact amount from any wallet, or signs directly from a connected EVM, Solana or Freighter (Stellar) wallet. Status: Awaiting deposit, then Deposit detected.'],
                        ['Execution', 'The selected protocol (for example NEAR Intents or Relay) fills the order and delivers the output asset on the destination chain. For routes that need a fallback, a second on-chain leg runs on the destination network (see section 4). Status: Executing cross-chain swap.'],
                        ['Settlement', 'The output lands in the user\'s destination wallet and the order shows Completed with transaction links. If the order cannot be filled, it ends as Refunded to the origin refund address, or as Expired if no deposit arrived in time.'],
                    ] as $i => [$title, $body])
                        <li class="pl-7 relative">
                            <span class="absolute -left-[13px] top-0 w-6 h-6 rounded-full bg-brand text-white text-xs font-semibold flex items-center justify-center tabular-nums">{{ $i + 1 }}</span>
                            <h3 class="text-base font-semibold tracking-tight">{{ $title }}</h3>
                            <p class="mt-1 text-[15px] text-ink-2 leading-relaxed">{{ $body }}</p>
                        </li>
                    @endforeach
                </ol>
            </section>

            <section id="routing">
                <h2>4. Routing and liquidity</h2>
                <h3>4.1 Direct route: multiple protocols</h3>
                <p>
                    ZihuBridge sends the quote request (assets, amount, slippage, recipient and refund addresses) to every enabled protocol, currently NEAR Intents (1Click API) and Relay, and keeps the quote with the best output. On NEAR Intents, independent market makers (solvers) compete off-chain for the order; Relay fills through its own relayer network. Either way, the destination asset is delivered directly to the user. The asset catalog is synced from each provider on a schedule, so newly supported tokens appear without code changes.
                </p>
                <h3>4.2 Fallback route: two-leg swaps</h3>
                <p>
                    Some destination assets have no direct liquidity on any protocol. For these, ZihuBridge can build a two-leg route through a liquid intermediate asset:
                </p>
                <div class="not-prose my-5 rounded-2xl border border-line bg-surface p-5 text-sm">
                    <div class="flex flex-wrap items-center gap-2 font-medium">
                        <span class="rounded-full bg-surface-2 border border-line px-3 py-1">Source asset</span>
                        <x-icon name="arrow-right" :size="16" class="text-ink-4" />
                        <span class="rounded-full bg-brand-soft text-brand px-3 py-1">Intermediate (e.g. USDC on Stellar)</span>
                        <x-icon name="arrow-right" :size="16" class="text-ink-4" />
                        <span class="rounded-full bg-surface-2 border border-line px-3 py-1">Destination asset</span>
                    </div>
                    <p class="mt-3 text-ink-3 leading-relaxed">Leg 1 runs through a cross-chain protocol such as NEAR Intents. Leg 2 is a local DEX trade on the destination chain. Each route has its own minimum and maximum size, and the quote shows the full path before the user confirms.</p>
                </div>
                <p>Local DEX adapters available for the second leg:</p>
                <div class="not-prose grid sm:grid-cols-2 gap-2 mt-3">
                    @foreach ([['Stellar', 'Stellar DEX (SDEX) path payments'], ['XRP Ledger', 'XRPL native DEX'], ['EVM chains', 'DEX router adapter'], ['Solana', 'Jupiter aggregator'], ['NEAR', 'Ref Finance']] as [$chain, $venue])
                        <div class="flex items-center justify-between rounded-xl border border-line bg-surface px-4 py-3 text-sm">
                            <span class="font-medium">{{ $chain }}</span><span class="text-ink-3">{{ $venue }}</span>
                        </div>
                    @endforeach
                </div>
                <p class="wp-note">Fallback routes are configured and enabled by the operations team per asset. Not every adapter is enabled in production at all times.</p>
            </section>

            <section id="networks">
                <h2>5. Networks and assets</h2>
                <p>
                    The live catalog on the swap page is the source of truth. It shows only networks and assets that currently have active provider support. The chain registry currently includes the following networks:
                </p>
                <div class="not-prose mt-5 space-y-5">
                    <div>
                        <div class="text-xs font-semibold uppercase tracking-wider text-ink-4 mb-2">EVM networks</div>
                        <div class="flex flex-wrap gap-1.5">
                            @foreach ($evmChains as $c)<span class="rounded-full border border-line bg-surface px-3 py-1 text-xs font-medium text-ink-2">{{ $c }}</span>@endforeach
                        </div>
                    </div>
                    <div>
                        <div class="text-xs font-semibold uppercase tracking-wider text-ink-4 mb-2">Other networks</div>
                        <div class="flex flex-wrap gap-1.5">
                            @foreach ($otherChains as $c)<span class="rounded-full border border-line bg-surface px-3 py-1 text-xs font-medium text-ink-2">{{ $c }}</span>@endforeach
                        </div>
                    </div>
                </div>
                <p class="wp-note">Being in the registry does not guarantee that every pair has liquidity at every moment. Availability depends on protocol liquidity when you request a quote.</p>
                <p>
                    Token projects can apply for listing through the Support page. Each application is reviewed for contract provenance and chain compatibility before the asset is shown in the directory.
                </p>
            </section>

            <section id="security">
                <h2>6. Security model</h2>
                <ul>
                    <li><strong>Non-custodial by design.</strong> ZihuBridge does not keep omnibus wallets or pooled reserves. Each order uses its own one-time deposit address from the execution provider.</li>
                    <li><strong>Minimum output enforcement.</strong> Orders cannot settle below the signed <code>min_amount_out</code>. If prices move past the user's slippage, the order is not filled.</li>
                    <li><strong>Refund path.</strong> Every order needs a refund address on the origin chain, and failed or unfilled orders are returned there.</li>
                    <li><strong>Address and memo checks.</strong> Destination and refund addresses are validated against each chain's format before an order can be created.</li>
                    <li><strong>No private keys.</strong> A browser wallet is used only to sign deposits in the user's own wallet. ZihuBridge never asks for seed phrases or keys.</li>
                    <li><strong>Operations console.</strong> Admin access uses one-time email codes, and admin actions are written to an audit log.</li>
                </ul>
            </section>

            <section id="fees">
                <h2>7. Fees</h2>
                <div class="not-prose rounded-2xl border border-line overflow-hidden mt-4">
                    <table class="w-full text-sm">
                        <tbody class="divide-y divide-line">
                            <tr class="bg-surface"><td class="px-5 py-3.5 text-ink-3">ZihuBridge platform fee</td><td class="px-5 py-3.5 text-right font-medium tabular-nums">1.0% planned</td></tr>
                            <tr class="bg-surface"><td class="px-5 py-3.5 text-ink-3">Protocol and solver fees</td><td class="px-5 py-3.5 text-right font-medium">Included in quote</td></tr>
                            <tr class="bg-surface"><td class="px-5 py-3.5 text-ink-3">Network gas on the origin chain</td><td class="px-5 py-3.5 text-right font-medium">Paid by user wallet</td></tr>
                            <tr class="bg-surface"><td class="px-5 py-3.5 text-ink-3">Hidden spreads</td><td class="px-5 py-3.5 text-right font-medium">None</td></tr>
                        </tbody>
                    </table>
                </div>
                <p>
                    The platform fee is set in basis points by the operations team and is applied at quote time, so the quote already shows the final output. Every quote includes a fee breakdown before the user commits.
                </p>
            </section>

            <section id="architecture">
                <h2>8. Architecture</h2>
                <div class="not-prose grid sm:grid-cols-2 gap-3 mt-4">
                    @foreach ([
                        ['Web app', 'Responsive swap interface, order status pages and Swap Explorer. Built with Laravel, Vite and Tailwind CSS.'],
                        ['Quote and routing services', 'Normalize amounts, request provider quotes, and discover fallback routes when no direct route exists.'],
                        ['Provider layer', 'One common interface for execution providers. NEAR Intents 1Click and Relay plug into it, and more can be added. Local chain adapters handle fallback legs.'],
                        ['Background workers', 'Queue jobs submit deposit transactions and poll provider status until each order reaches a final state.'],
                        ['Catalog sync', 'A scheduled command imports supported networks and assets from the provider into the local catalog.'],
                        ['Operations console', 'Manage swaps, fees, routes, tokens, listing requests and revenue records. Access by OTP only.'],
                    ] as [$t, $b])
                        <div class="rounded-2xl border border-line bg-surface p-5">
                            <h3 class="text-base font-semibold tracking-tight">{{ $t }}</h3>
                            <p class="mt-1.5 text-sm text-ink-3 leading-relaxed">{{ $b }}</p>
                        </div>
                    @endforeach
                </div>
                <p>A public read API (<code>/api/v1</code>) backs the interface: network and asset catalog, quotes, address validation and order status.</p>
            </section>

            <section id="roadmap">
                <h2>9. Roadmap</h2>
                <div class="not-prose space-y-3 mt-4">
                    <div class="rounded-2xl border border-line bg-surface p-5">
                        <div class="flex items-center gap-2"><span class="rounded-full bg-emerald-500/15 text-emerald-300 px-2.5 py-0.5 text-xs font-semibold">Live</span><h3 class="text-base font-semibold tracking-tight">Core platform</h3></div>
                        <ul class="mt-3 space-y-1.5 text-sm text-ink-2 list-disc pl-5">
                            <li>Cross-chain swap interface with live quotes and slippage protection</li>
                            <li>Non-custodial execution through NEAR Intents and Relay, including Ethereum, Solana, Bitcoin, Stellar and XRPL</li>
                            <li>Order tracking pages and Swap Explorer</li>
                            <li>Token listing applications and an operations console</li>
                        </ul>
                    </div>
                    <div class="rounded-2xl border border-line bg-surface p-5">
                        <div class="flex items-center gap-2"><span class="rounded-full bg-brand-soft text-brand px-2.5 py-0.5 text-xs font-semibold">Next</span><h3 class="text-base font-semibold tracking-tight">Routing and coverage</h3></div>
                        <ul class="mt-3 space-y-1.5 text-sm text-ink-2 list-disc pl-5">
                            <li>More fallback routes for long-tail Stellar and XRPL tokens</li>
                            <li>Public API for wallets and DEX integrations</li>
                            <li>Analytics dashboard for volume, liquidity and fees</li>
                        </ul>
                    </div>
                    <div class="rounded-2xl border border-line bg-surface p-5">
                        <div class="flex items-center gap-2"><span class="rounded-full bg-surface-2 border border-line text-ink-3 px-2.5 py-0.5 text-xs font-semibold">Research</span><h3 class="text-base font-semibold tracking-tight">Ecosystem</h3></div>
                        <ul class="mt-3 space-y-1.5 text-sm text-ink-2 list-disc pl-5">
                            <li>$ZIHU token utility, including listing fees</li>
                            <li>Liquidity pools on Stellar DEX and liquidity farming</li>
                            <li>Staking with rewards from platform fee revenue</li>
                        </ul>
                    </div>
                </div>
                <p class="wp-note">Items under Next and Research are plans, not commitments. Timelines will be announced separately.</p>
            </section>

            <section id="team">
                <h2>10. Team</h2>
                <p>
                    ZihuBridge is developed by <a href="https://www.corehives.com" target="_blank" rel="noopener noreferrer">CoreHives</a>, a software house that builds fintech, blockchain and web products for international clients.
                </p>
            </section>

            <section id="disclaimer">
                <h2>11. Disclaimer</h2>
                <p class="text-sm">
                    This document is for information only and is not financial, legal or investment advice. Digital assets carry risk, including price volatility and network failures. Features, supported networks and fees may change. Check the live swap page and the <a href="{{ route('terms') }}">Terms of Service</a> before using the platform.
                </p>
            </section>
        </article>
    </div>
</main>
@endsection
