@extends('layout.master')

@section('title', 'Contact Support and Token Listing')
@section('description', 'Need help with a crypto swap or want to list your token on ZihuBridge? Contact our support team with your exchange ID and we will reply fast.')

@section('hero')
    <section class="pt-6 pb-14 sm:pt-10 sm:pb-20">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">

            <div class="eyebrow mb-3">Support & Communications</div>
            <h1 class="text-[36px] sm:text-5xl lg:text-[56px] leading-[1.05] text-white">
                Contact & Support
            </h1>
            <p class="mt-4 text-base md:text-lg text-band-ink-2 max-w-xl">
                Direct channel for transaction assistance, technical integration inquiries, or institutional token listing proposals.
            </p>
        </div>
    </section>
@endsection

@section('content')
<section class="min-h-screen text-ink antialiased py-12 md:py-16 px-4 sm:px-6 lg:px-8">
    <div class="max-w-5xl mx-auto">

        <!-- Content Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-start">

            <!-- Information Cards (5 cols) -->
            <div class="lg:col-span-5 space-y-5">
                <div class="bg-surface border border-line rounded-2xl p-6">
                    <span class="text-xs font-heading font-semibold uppercase tracking-wider text-ink-3 block mb-1">Direct Desk</span>
                    <h2 class="text-base font-heading font-semibold text-ink mb-2">Technical Support</h2>
                    <p class="text-xs md:text-sm text-ink-2 leading-relaxed mb-4">
                        For questions regarding locked intents, transaction status queries, or route availability.
                    </p>
                    <a href="mailto:support@zihubridge.com" class="text-xs md:text-sm tabular-nums font-medium text-ink hover:underline">
                        support@zihubridge.com
                    </a>
                </div>

                <div class="bg-surface border border-line rounded-2xl p-6">
                    <span class="text-xs font-heading font-semibold uppercase tracking-wider text-ink-3 block mb-1">SLA Standard</span>
                    <h2 class="text-base font-heading font-semibold text-ink mb-2">Response Times</h2>
                    <p class="text-xs md:text-sm text-ink-2 leading-relaxed">
                        Inquiries are reviewed by the engineering desk within 24 hours. Critical transaction settlement or refund discrepancies are prioritized immediately.
                    </p>
                </div>

                <div class="bg-surface-2 border border-line rounded-2xl p-6">
                    <span class="text-xs font-heading font-semibold uppercase tracking-wider text-ink-3 block mb-1">Important</span>
                    <h2 class="text-base font-heading font-semibold text-ink mb-2">Expedited Resolution</h2>
                    <p class="text-xs md:text-sm text-ink-2 leading-relaxed">
                        When inquiring about an in-flight or completed swap, always include your <strong class="tabular-nums text-ink">Swap Order UUID</strong> or origin transaction hash to expedite verification.
                    </p>
                </div>
            </div>

            <!-- Form Card (7 cols) -->
            <div class="lg:col-span-7 bg-surface border border-line rounded-2xl p-6 sm:p-8">

                {{-- Success Banner --}}
                @if (session('success'))
                    <div class="mb-6 bg-emerald-500/10 border border-emerald-500/25 text-emerald-300 rounded-lg px-4 py-3 text-sm">
                        {{ session('success') }}
                    </div>
                @endif

                <form method="POST" action="{{ route('contact.send') }}">
                    @csrf

                    <div class="space-y-5">

                        <div>
                            <label class="block text-xs font-heading font-semibold uppercase tracking-wider text-ink-2 mb-1.5">
                                Your Name
                            </label>
                            <input type="text" name="name" value="{{ old('name') }}" placeholder="Alex Mercer"
                                class="w-full bg-surface-2 border @error('name') border-rose-400 @else border-line-2 @enderror rounded-lg px-3.5 py-2.5 text-sm text-ink placeholder-ink-4 focus:outline-none focus:border-brand focus:bg-surface-2 transition" />
                            @error('name')
                                <p class="text-rose-400 text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-heading font-semibold uppercase tracking-wider text-ink-2 mb-1.5">
                                Email Address
                            </label>
                            <input type="email" name="email" value="{{ old('email') }}" placeholder="alex@example.com"
                                class="w-full bg-surface-2 border @error('email') border-rose-400 @else border-line-2 @enderror rounded-lg px-3.5 py-2.5 text-sm text-ink placeholder-ink-4 focus:outline-none focus:border-brand focus:bg-surface-2 transition" />
                            @error('email')
                                <p class="text-rose-400 text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-heading font-semibold uppercase tracking-wider text-ink-2 mb-1.5">
                                Message & Transaction Details
                            </label>
                            <textarea rows="5" name="message" placeholder="Provide details regarding your inquiry, including Swap UUID or deposit tx hash if applicable..."
                                class="w-full bg-surface-2 border @error('message') border-rose-400 @else border-line-2 @enderror rounded-lg px-3.5 py-2.5 text-sm text-ink placeholder-ink-4 focus:outline-none focus:border-brand focus:bg-surface-2 transition leading-relaxed">{{ old('message') }}</textarea>
                            @error('message')
                                <p class="text-rose-400 text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="pt-2">
                            <button type="submit"
                                class="w-full bg-brand hover:bg-brand-hover text-white font-heading font-semibold py-3 rounded-xl text-sm transition cursor-pointer">
                                Send Message
                            </button>
                        </div>

                    </div>
                </form>
            </div>

        </div>
    </div>
</section>
@endsection
