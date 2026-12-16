<footer class="mt-auto border-t border-line bg-surface text-ink-3">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-14 pb-8">
        <div class="grid grid-cols-2 md:grid-cols-12 gap-10">
            <div class="col-span-2 md:col-span-5 max-w-sm">
                <img src="{{ asset('assets/images/logo-dark.png') }}" alt="ZihuBridge" class="logo-for-light h-7 w-auto"><img src="{{ asset('assets/images/logo.png') }}" alt="ZihuBridge" class="logo-for-dark h-7 w-auto">
                <p class="mt-4 text-sm leading-relaxed">
                    Swap crypto between blockchains without an account. Funds go straight to your wallet, with a locked minimum and automatic refunds.
                </p>
                <div class="flex items-center gap-2 mt-5">
                    <a href="https://x.com/ZihuBridge" target="_blank" rel="noopener noreferrer" aria-label="ZihuBridge on X"
                        class="w-10 h-10 flex items-center justify-center rounded-xl border border-line bg-surface-2 text-ink-2 hover:text-ink hover:border-line-3 transition">
                        <x-icon name="x" :size="18" />
                    </a>
                    <a href="https://github.com/zihubridge" target="_blank" rel="noopener noreferrer" aria-label="ZihuBridge on GitHub"
                        class="w-10 h-10 flex items-center justify-center rounded-xl border border-line bg-surface-2 text-ink-2 hover:text-ink hover:border-line-3 transition">
                        <x-icon name="github" :size="18" />
                    </a>
                </div>
            </div>

            <div class="md:col-span-2 md:col-start-7">
                <h3 class="text-sm font-semibold text-ink mb-4">Exchange</h3>
                <ul class="space-y-3 text-sm">
                    <li><a href="{{ route('home') }}" class="hover:text-ink transition-colors">Swap crypto</a></li>
                    <li><a href="{{ route('swap.history') }}" class="hover:text-ink transition-colors">Track an exchange</a></li>
                    <li><a href="{{ route('home') }}#networks" class="hover:text-ink transition-colors">Supported networks</a></li>
                    <li><a href="{{ route('swap.pairs') }}" class="hover:text-ink transition-colors">All swap pairs</a></li>
                </ul>
            </div>
            <div class="md:col-span-2">
                <h3 class="text-sm font-semibold text-ink mb-4">Company</h3>
                <ul class="space-y-3 text-sm">
                    <li><a href="{{ route('about') }}" class="hover:text-ink transition-colors">About</a></li>
                    <li><a href="{{ route('whitepaper') }}" class="hover:text-ink transition-colors">Whitepaper</a></li>
                    <li><a href="{{ route('contact') }}" class="hover:text-ink transition-colors">Support &amp; listing</a></li>
                </ul>
            </div>
            <div class="md:col-span-2">
                <h3 class="text-sm font-semibold text-ink mb-4">Legal</h3>
                <ul class="space-y-3 text-sm">
                    <li><a href="{{ route('terms') }}" class="hover:text-ink transition-colors">Terms of Service</a></li>
                    <li><a href="{{ route('privacy') }}" class="hover:text-ink transition-colors">Privacy Policy</a></li>
                </ul>
            </div>
        </div>

        <div class="border-t border-line mt-12 pt-6 flex flex-col sm:flex-row justify-between gap-2 text-xs text-ink-4">
            <div class="space-y-1">
                <p>ZihuBridge is a product by <a href="https://corehives.com" target="_blank" rel="noopener" class="text-ink-3 hover:text-ink underline-offset-2 hover:underline transition-colors">CoreHives</a>.</p>
                <p>&copy; {{ date('Y') }} <a href="https://corehives.com" target="_blank" rel="noopener" class="text-ink-3 hover:text-ink underline-offset-2 hover:underline transition-colors">CoreHives</a>. All rights reserved.</p>
            </div>
            <p class="sm:text-right sm:self-end">Liquidity from NEAR Intents, Relay and more</p>
        </div>
    </div>
</footer>
