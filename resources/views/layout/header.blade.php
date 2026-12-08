<header class="w-full bg-canvas/75 backdrop-blur-xl text-ink border-b border-line/80 sticky top-0 z-40">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex justify-between items-center">
        <div class="flex items-center gap-8">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5 focus:outline-none">
                <img src="{{ asset('assets/images/logo-dark.png') }}" alt="ZihuBridge" class="logo-for-light h-7 w-auto"><img src="{{ asset('assets/images/logo.png') }}" alt="ZihuBridge" class="logo-for-dark h-7 w-auto" />
            </a>

            <nav aria-label="Main Navigation" class="hidden md:flex items-center gap-1 text-sm font-medium text-ink-3">
                <a href="{{ route('home') }}"
                    class="px-3.5 py-2 rounded-full transition-colors {{ request()->routeIs('home', 'swap.index') ? 'text-ink bg-surface-2' : 'hover:text-ink hover:bg-surface-2/60' }}">
                    Swap
                </a>
                <a href="{{ route('swap.history') }}"
                    class="px-3.5 py-2 rounded-full transition-colors {{ request()->routeIs('swap.history') ? 'text-ink bg-surface-2' : 'hover:text-ink hover:bg-surface-2/60' }}">
                    Swap Explorer & History
                </a>
                <a href="{{ route('about') }}"
                    class="px-3.5 py-2 rounded-full transition-colors {{ request()->routeIs('about') ? 'text-ink bg-surface-2' : 'hover:text-ink hover:bg-surface-2/60' }}">
                    About
                </a>
                <a href="{{ route('whitepaper') }}"
                    class="px-3.5 py-2 rounded-full transition-colors {{ request()->routeIs('whitepaper') ? 'text-ink bg-surface-2' : 'hover:text-ink hover:bg-surface-2/60' }}">
                    Whitepaper
                </a>
                <a href="{{ route('contact') }}"
                    class="px-3.5 py-2 rounded-full transition-colors {{ request()->routeIs('contact') ? 'text-ink bg-surface-2' : 'hover:text-ink hover:bg-surface-2/60' }}">
                    Support
                </a>
            </nav>
        </div>

        <div class="flex items-center gap-2 sm:gap-3">
            <button id="themeToggleBtn" type="button" aria-label="Switch light or dark theme" title="Switch theme"
                class="w-9 h-9 inline-flex items-center justify-center rounded-full border border-line bg-surface-2/60 text-ink-2 hover:text-ink hover:bg-surface-2 transition cursor-pointer">
                <ion-icon name="moon-outline" class="theme-icon-moon text-base"></ion-icon>
                <ion-icon name="sunny-outline" class="theme-icon-sun text-base"></ion-icon>
            </button>
            <button id="openWalletModalBtn" type="button"
                class="inline-flex items-center gap-2 px-3 sm:px-4 py-2 rounded-full text-xs sm:text-sm font-semibold btn-primary transition cursor-pointer">
                <ion-icon name="wallet-outline" class="text-sm"></ion-icon>
                <span id="connectedWalletBadgeText">Connect Wallet</span>
            </button>

            <button id="mobileMenuBtn" type="button" aria-label="Toggle navigation menu"
                class="md:hidden text-xl text-ink-2 hover:text-ink p-1.5 rounded-lg border border-line">
                <ion-icon name="menu-outline"></ion-icon>
            </button>
        </div>
    </div>

    <!-- Mobile Navigation Drawer -->
    <div id="mobileMenuDrawer" class="hidden md:hidden bg-canvas border-t border-line px-4 pt-3 pb-5 space-y-2 text-sm">
        <a href="{{ route('home') }}" class="block py-2 px-2 rounded-full text-ink-1 hover:bg-field hover:text-ink">Swap</a>
        <a href="{{ route('swap.history') }}" class="block py-2 px-2 rounded-full text-ink-1 hover:bg-field hover:text-ink">Swap Explorer & History</a>
        <a href="{{ route('about') }}" class="block py-2 px-2 rounded-full text-ink-1 hover:bg-field hover:text-ink">About</a>
        <a href="{{ route('whitepaper') }}" class="block py-2 px-2 rounded-full text-ink-1 hover:bg-field hover:text-ink">Whitepaper</a>
        <a href="{{ route('contact') }}" class="block py-2 px-2 rounded-full text-ink-1 hover:bg-field hover:text-ink">Support</a>
    </div>
</header>

<!-- Non-Custodial Wallet Connection Modal -->
<div id="walletConnectModal" role="dialog" aria-modal="true" aria-labelledby="walletModalTitle"
    class="fixed inset-0 bg-ink/70 backdrop-blur-[2px] hidden items-center justify-center z-50 p-4">
    <div class="bg-surface border border-line-2 rounded-3xl max-w-md w-full p-6 text-ink shadow-2xl">
        <div class="flex items-start justify-between pb-4 border-b border-line">
            <div>
                <span class="text-[11px] tabular-nums uppercase tracking-wider font-semibold text-ink-4">Self-Custody Session</span>
                <h3 id="walletModalTitle" class="text-base font-bold text-ink mt-0.5">Connect Browser Wallet</h3>
            </div>
            <button type="button" id="closeWalletModalBtn" aria-label="Close modal"
                class="text-ink-3 hover:text-ink text-xl leading-none p-1 cursor-pointer">&times;</button>
        </div>

        <p class="text-xs text-ink-3 mt-3 leading-relaxed">
            Connecting a browser wallet auto-fills your origin refund or destination address and enables direct native deposit signing on compatible EVM networks. You can also swap without connecting by entering addresses manually.
        </p>

        <div id="walletConnectedCard" class="hidden mt-4 p-3.5 rounded-lg bg-emerald-500/10 border border-emerald-500/25">
            <div class="flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <span id="walletConnectedProviderName" class="text-[11px] tabular-nums uppercase tracking-wider text-emerald-300 font-semibold">Connected</span>
                    <p id="walletConnectedAddressDisplay" class="font-mono text-xs text-ink mt-0.5 break-all"></p>
                </div>
                <button type="button" id="disconnectWalletBtn"
                    class="shrink-0 text-xs font-medium px-2.5 py-1.5 rounded-full bg-surface-2 border border-line-2 text-ink-2 hover:bg-field transition cursor-pointer">
                    Disconnect
                </button>
            </div>
        </div>

        <div class="mt-4 divide-y divide-line border border-line rounded-lg overflow-hidden">
            <button type="button" data-wallet-connect="evm"
                class="w-full flex items-center justify-between p-3.5 bg-surface hover:bg-surface-2 transition cursor-pointer text-left">
                <div class="flex items-center gap-3">
                    <span class="w-8 h-8 rounded bg-surface-2 border border-line text-ink flex items-center justify-center text-base">
                        <ion-icon name="cube-outline"></ion-icon>
                    </span>
                    <div>
                        <div class="text-xs font-semibold text-ink">EVM Browser Wallet</div>
                        <div class="text-[11px] text-ink-4">MetaMask, Rabby, Coinbase, Brave (ETH, ARB, BASE, OP, POL, BSC)</div>
                    </div>
                </div>
                <ion-icon name="arrow-forward-outline" class="text-ink-3 text-sm"></ion-icon>
            </button>

            <button type="button" data-wallet-connect="solana"
                class="w-full flex items-center justify-between p-3.5 bg-surface hover:bg-surface-2 transition cursor-pointer text-left">
                <div class="flex items-center gap-3">
                    <span class="w-8 h-8 rounded bg-surface-2 border border-line text-ink flex items-center justify-center text-base">
                        <ion-icon name="flash-outline"></ion-icon>
                    </span>
                    <div>
                        <div class="text-xs font-semibold text-ink">Solana Wallet</div>
                        <div class="text-[11px] text-ink-4">Phantom, Solflare, Backpack</div>
                    </div>
                </div>
                <ion-icon name="arrow-forward-outline" class="text-ink-3 text-sm"></ion-icon>
            </button>

            <button type="button" data-wallet-connect="stellar"
                class="w-full flex items-center justify-between p-3.5 bg-surface hover:bg-surface-2 transition cursor-pointer text-left">
                <div class="flex items-center gap-3">
                    <span class="w-8 h-8 rounded bg-surface-2 border border-line text-ink flex items-center justify-center text-base">
                        <ion-icon name="planet-outline"></ion-icon>
                    </span>
                    <div>
                        <div class="text-xs font-semibold text-ink">Freighter (Stellar)</div>
                        <div class="text-[11px] text-ink-4">Non-custodial Stellar browser extension</div>
                    </div>
                </div>
                <ion-icon name="arrow-forward-outline" class="text-ink-3 text-sm"></ion-icon>
            </button>
        </div>

        <p id="walletModalError" class="hidden mt-3 text-xs text-rose-300 bg-rose-500/10 border border-rose-500/25 rounded-lg p-2.5"></p>
    </div>
</div>
