@extends('layout.master')

@section('title', 'Terms of Service')
@section('description', 'Terms of Service for ZihuBridge, a non-custodial cross-chain crypto swap. Read the rules for quotes, refunds, fees and supported networks.')

@section('hero')
    <section class="pt-6 pb-14 sm:pt-10 sm:pb-20">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">

            <div class="eyebrow mb-3">Legal & Governance</div>
            <h1 class="text-[36px] sm:text-5xl lg:text-[56px] leading-[1.05] text-white">
                Terms of Service
            </h1>
            <p class="mt-4 text-sm tabular-nums text-band-ink-2">
                Last updated: {{ date('F d, Y') }}
            </p>
        </div>
    </section>
@endsection

@section('content')
<main class="min-h-screen text-ink antialiased py-12 md:py-16 px-4 sm:px-6 lg:px-8">
    <div class="max-w-4xl mx-auto">

        <div class="space-y-10 text-[15px] md:text-base text-ink-2 leading-relaxed">
            <section>
                <h2 class="text-lg md:text-xl font-heading font-semibold text-ink mb-2">1. Acceptance of Terms</h2>
                <p>
                    By connecting a wallet, submitting a swap intent, or using ZihuBridge, you agree to be bound by these Terms of Service. If you do not accept these terms in their entirety, you must discontinue platform use immediately.
                </p>
                <p class="mt-3">
                    ZihuBridge is built and operated by <a href="https://corehives.com" target="_blank" rel="noopener" class="text-ink hover:underline">CoreHives</a>, a software company registered in the USA.
                </p>
            </section>

            <section class="pt-8 border-t border-line">
                <h2 class="text-lg md:text-xl font-heading font-semibold text-ink mb-2">2. Nature of the Protocol</h2>
                <p>
                    ZihuBridge is a non-custodial decentralized interface coordinating cross-chain token swaps through third-party protocols such as NEAR Intents and Relay. ZihuBridge does not custody, escrow, or take control of digital assets at any stage of execution. Users interact directly with smart contracts and these protocols.
                </p>
            </section>

            <div class="bg-surface-2 border border-line rounded-2xl p-6">
                <h3 class="text-base font-heading font-semibold text-ink mb-2">Risk Notice</h3>
                <p class="text-xs md:text-sm text-ink-2 leading-relaxed">
                    Cryptocurrency transactions are irreversible once broadcast to a blockchain network. Market volatility, network congestion, and slippage can affect final output amounts. By submitting a swap, you acknowledge that you bear sole responsibility for transaction parameters.
                </p>
            </div>

            <section class="pt-8 border-t border-line">
                <h2 class="text-lg md:text-xl font-heading font-semibold text-ink mb-2">3. User Responsibilities</h2>
                <ul class="list-disc list-inside space-y-2 text-ink-2">
                    <li>Ensure accurate recipient and origin refund addresses prior to depositing funds.</li>
                    <li>Verify all deposit parameters, including minimum required amounts and network selection.</li>
                    <li>Ensure compliance with applicable laws and sanctions regulations in your jurisdiction.</li>
                </ul>
            </section>

            <section class="pt-8 border-t border-line">
                <h2 class="text-lg md:text-xl font-heading font-semibold text-ink mb-2">4. Memo & Destination Tag Requirements</h2>
                <p>
                    Certain networks (including XRP, Stellar, and Cosmos ecosystems) require a numeric memo or destination tag to credit deposits. It is the user's explicit responsibility to supply and attach the required memo. Omission or corruption of memo values may result in irreversible settlement failure.
                </p>
            </section>

            <section class="pt-8 border-t border-line">
                <h2 class="text-lg md:text-xl font-heading font-semibold text-ink mb-2">5. Protocol Fees & Slippage Floors</h2>
                <p>
                    Swap quotes display all applicable protocol fees transparently prior to order generation. All quotes incorporate a deterministic minimum output floor (<code class="font-mono text-xs text-ink">min_amount_out</code>). If competitive routing cannot meet this floor, execution will cease and the deposit will be returned to the origin refund address.
                </p>
            </section>

            <section class="pt-8 border-t border-line">
                <h2 class="text-lg md:text-xl font-heading font-semibold text-ink mb-2">6. Limitation of Liability</h2>
                <p>
                    In no event shall ZihuBridge or its developers be held liable for losses arising from smart contract failures, third-party RPC downtimes, wallet incompatibility, or user address errors.
                </p>
            </section>

            <section class="pt-8 border-t border-line">
                <h2 class="text-lg md:text-xl font-heading font-semibold text-ink mb-2">7. Support Inquiries</h2>
                <p>
                    For questions concerning these terms or order verifications, contact <a href="mailto:support@zihubridge.com" class="tabular-nums text-ink hover:underline">support@zihubridge.com</a>.
                </p>
            </section>
        </div>
    </div>
</main>
@endsection
