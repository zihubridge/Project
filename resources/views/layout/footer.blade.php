<footer class="bg-surface text-ink-3 border-t border-line">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14">
        <div class="flex flex-col md:flex-row justify-between gap-10">
            <!-- Brand & Description -->
            <div class="max-w-sm">
                <img src="{{ asset('assets/images/logo-dark.png') }}" alt="ZihuBridge" class="logo-for-light h-7 w-auto mb-4"><img src="{{ asset('assets/images/logo.png') }}" alt="ZihuBridge" class="logo-for-dark h-7 w-auto mb-4">
                <p class="text-xs leading-relaxed text-ink-3">
                    Non-custodial cross-chain asset execution infrastructure. Direct solver routing across supported blockchains with locked minimum output floors and origin-chain refund protection.
                </p>
                <div class="flex items-center gap-2.5 mt-5">
                    <a href="https://x.com/ZihuBridge" target="_blank" rel="noopener noreferrer" aria-label="ZihuBridge on X"
                        class="w-8 h-8 flex items-center justify-center rounded border border-line bg-field hover:border-line-3 hover:text-ink transition">
                        <ion-icon name="logo-twitter" class="text-sm"></ion-icon>
                    </a>
                    <a href="https://github.com/zihubridge" target="_blank" rel="noopener noreferrer" aria-label="ZihuBridge on GitHub"
                        class="w-8 h-8 flex items-center justify-center rounded border border-line bg-field hover:border-line-3 hover:text-ink transition">
                        <ion-icon name="logo-github" class="text-sm"></ion-icon>
                    </a>
                </div>
            </div>

            <!-- Right-Aligned Navigation Columns -->
            <div class="flex flex-wrap gap-12 md:gap-20 md:justify-end text-xs">
                <div>
                    <h3 class="font-heading text-xs uppercase tracking-wider text-ink font-medium mb-4">Product</h3>
                    <ul class="space-y-2.5">
                        <li><a href="{{ route('home') }}" class="hover:text-ink transition-colors">Swap Terminal</a></li>
                        <li><a href="{{ route('swap.history') }}" class="hover:text-ink transition-colors">Swap Explorer</a></li>
                        <li><a href="{{ route('whitepaper') }}" class="hover:text-ink transition-colors">Whitepaper</a></li>
                        <li><a href="{{ route('contact') }}" class="hover:text-ink transition-colors">Support &amp; Listing</a></li>
                    </ul>
                </div>

                <div>
                    <h3 class="font-heading text-xs uppercase tracking-wider text-ink font-medium mb-4">Company</h3>
                    <ul class="space-y-2.5">
                        <li><a href="{{ route('about') }}" class="hover:text-ink transition-colors">About ZihuBridge</a></li>
                        <li><a href="{{ route('privacy') }}" class="hover:text-ink transition-colors">Privacy Policy</a></li>
                        <li><a href="{{ route('terms') }}" class="hover:text-ink transition-colors">Terms of Service</a></li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="border-t border-line mt-12 pt-6 flex flex-col sm:flex-row justify-between items-center text-xs text-ink-4">
            <p>&copy; {{ date('Y') }} ZihuBridge. Sovereign self-custody execution.</p>
            <p class="mt-2 sm:mt-0 text-xs text-ink-3 font-sans">Provider: NEAR Intents Solver Network</p>
        </div>
    </div>
</footer>
