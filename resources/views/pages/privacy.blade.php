@extends('layout.master')

@section('title', 'Privacy Policy')
@section('description', 'ZihuBridge privacy policy: no accounts, no KYC on our side, and the minimal data we keep to process and support your cross-chain crypto swaps.')

@section('hero')
    <section class="pt-6 pb-14 sm:pt-10 sm:pb-20">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">

            <div class="eyebrow mb-3">Legal & Privacy</div>
            <h1 class="text-[36px] sm:text-5xl lg:text-[56px] leading-[1.05] text-white">
                Privacy Policy
            </h1>
            <p class="mt-4 text-sm tabular-nums text-band-ink-2">
                Last updated: {{ date('F Y') }}
            </p>
        </div>
    </section>
@endsection

@section('content')
<main class="min-h-screen text-ink antialiased py-12 md:py-16 px-4 sm:px-6 lg:px-8">
    <div class="max-w-4xl mx-auto">

        <div class="space-y-10 text-[15px] md:text-base text-ink-2 leading-relaxed">
            <section>
                <h2 class="text-lg md:text-xl font-heading font-semibold text-ink mb-2">1. Overview</h2>
                <p>
                    ZihuBridge operates as a non-custodial cross-chain swap interface. We do not require user account registration, password creation, or personal identification documentation. We never request, collect, or store private keys, seed phrases, or custodial access credentials.
                </p>
            </section>

            <section class="pt-8 border-t border-line">
                <h2 class="text-lg md:text-xl font-heading font-semibold text-ink mb-2">2. Information Processed</h2>
                <ul class="list-disc list-inside space-y-2 text-ink-2">
                    <li>Public blockchain wallet addresses (origin refund address, destination recipient address) supplied by users to generate executable swap intent quotes.</li>
                    <li>Public on-chain transaction hashes, block numbers, and execution status receipts.</li>
                    <li>Ephemeral technical telemetry (IP address for rate-limiting, browser agent headers) strictly to prevent denial-of-service abuse and maintain infrastructure availability.</li>
                </ul>
            </section>

            <section class="pt-8 border-t border-line">
                <h2 class="text-lg md:text-xl font-heading font-semibold text-ink mb-2">3. Utilization of Data</h2>
                <ul class="list-disc list-inside space-y-2 text-ink-2">
                    <li>To lock and fulfill cross-chain swap intents through integrated cross-chain protocols (such as NEAR Intents and Relay).</li>
                    <li>To provide real-time transaction tracking, status monitoring, and automated refund routing.</li>
                    <li>To enforce strict rate limits and assist with user support inquiries.</li>
                </ul>
            </section>

            <section class="pt-8 border-t border-line">
                <h2 class="text-lg md:text-xl font-heading font-semibold text-ink mb-2">4. Third-Party Routing & Settlement</h2>
                <p>
                    We do not monetize or sell user data. Relevant public blockchain addresses and swap parameters are broadcast strictly to the cross-chain protocols that execute the swap and public RPC providers required to validate deposits and finalize delivery on destination chains.
                </p>
            </section>

            <section class="pt-8 border-t border-line">
                <h2 class="text-lg md:text-xl font-heading font-semibold text-ink mb-2">5. Cryptographic Self-Custody</h2>
                <p>
                    All swaps occur on a sovereign, non-custodial basis. You retain full control over your cryptographic keys at all times. Deposits are directed to single-purpose intent deposit addresses that automatically refund to your designated origin address if swap conditions cannot be executed within the quoted threshold.
                </p>
            </section>
        </div>
    </div>
</main>
@endsection
