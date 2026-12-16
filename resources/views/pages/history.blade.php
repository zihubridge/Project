@extends('layout.master')

@section('title', 'Track Your Crypto Exchange')
@section('description', 'Track a ZihuBridge cross-chain swap with your exchange ID and see past swaps made from this browser.')
@section('robots', 'noindex, follow')

@section('hero')
    <section class="pt-6 pb-14 sm:pt-10 sm:pb-20">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
<div>
                <div class="eyebrow mb-3">Ledger & Activity</div>
                <h1 class="text-[36px] sm:text-5xl leading-[1.05] text-white">
                    Track &amp; history
                </h1>
                <p class="mt-4 text-base text-band-ink-2 max-w-2xl">
                    Paste your exchange ID to open its status page, or search a wallet address to list its swaps. Swaps made in this browser are shown below.
                </p>
            </div>
        </div>
    </section>
@endsection

@section('content')
<main class="min-h-screen text-ink antialiased py-10 md:py-14 px-4 sm:px-6 lg:px-8" id="swapHistoryPage">
    <div class="max-w-6xl mx-auto space-y-8">
        
        <!-- Track by exchange ID, or list swaps by wallet address -->
        <div class="card p-3">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
                <label for="walletHistorySearchInput" class="px-2 text-sm text-ink-3">Track by exchange ID, or search by wallet / recipient address</label>

                <form id="walletHistorySearchForm" class="flex gap-2 w-full md:w-auto shrink-0" novalidate>
                    <input id="walletHistorySearchInput" type="text" autocomplete="off" spellcheck="false"
                        placeholder="Exchange ID or wallet address"
                        class="swap-input w-full md:w-96 px-3.5 py-2.5 text-sm font-mono placeholder:font-sans placeholder-ink-5" />
                    <button type="submit"
                        class="btn btn-primary px-5 text-sm shrink-0">
                        Search
                    </button>
                </form>
            </div>
            <p id="historySearchMessage" role="alert" class="hidden px-2 pt-2 text-xs text-rose-400"></p>
        </div>

        <!-- Table Container -->
        <div class="bg-surface border border-line rounded-2xl overflow-hidden ">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs md:text-sm">
                    <thead class="bg-surface-2 text-ink-2 font-heading font-medium uppercase text-[11px] tracking-wider border-b border-line">
                        <tr>
                            <th class="py-3.5 px-4 font-semibold">Swap UUID</th>
                            <th class="py-3.5 px-4 font-semibold">Deposit Asset</th>
                            <th class="py-3.5 px-4 font-semibold">Receiving Asset</th>
                            <th class="py-3.5 px-4 font-semibold">Status</th>
                            <th class="py-3.5 px-4 font-semibold">Timestamp</th>
                            <th class="py-3.5 px-4 text-right font-semibold">Order</th>
                        </tr>
                    </thead>
                    <tbody id="swapHistoryTableBody" class="divide-y divide-line">
                        <tr>
                            <td colspan="6" class="py-12 text-center text-ink-4 font-sans">
                                Loading swap history...
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Footnote / Transparency info -->
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center text-xs text-ink-4 pt-2">
            <p>Recent swaps are locally indexed in your browser storage. Enter any destination address to verify on-chain records.</p>
            <p class="mt-1 sm:mt-0 tabular-nums text-[11px]">Liquidity from NEAR Intents, Relay and more</p>
        </div>

    </div>
</main>
@endsection
