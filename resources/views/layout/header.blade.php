<header class="relative z-40 w-full text-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-[72px] flex justify-between items-center">
        <div class="flex items-center gap-8">
            <a href="{{ route('home') }}" class="flex items-center focus:outline-none" aria-label="ZihuBridge home">
                <img src="{{ asset('assets/images/logo.png') }}" alt="ZihuBridge" class="h-7 w-auto" />
            </a>
            <nav aria-label="Main Navigation" class="hidden lg:flex items-center gap-1 text-[15px] font-medium">
                <a href="{{ route('home') }}" class="px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('home', 'swap.index') ? 'text-white bg-white/10' : 'text-band-ink-2 hover:text-white hover:bg-white/5' }}">Exchange</a>
                <a href="{{ route('swap.history') }}" class="px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('swap.history') ? 'text-white bg-white/10' : 'text-band-ink-2 hover:text-white hover:bg-white/5' }}">Track & history</a>
                <a href="{{ route('whitepaper') }}" class="px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('whitepaper') ? 'text-white bg-white/10' : 'text-band-ink-2 hover:text-white hover:bg-white/5' }}">Whitepaper</a>
                <a href="{{ route('about') }}" class="px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('about') ? 'text-white bg-white/10' : 'text-band-ink-2 hover:text-white hover:bg-white/5' }}">About</a>
                <a href="{{ route('contact') }}" class="px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('contact') ? 'text-white bg-white/10' : 'text-band-ink-2 hover:text-white hover:bg-white/5' }}">Support</a>
            </nav>
        </div>

        <div class="flex items-center gap-2">
            <button id="themeToggleBtn" type="button" aria-label="Switch light or dark theme" title="Switch theme"
                class="w-10 h-10 inline-flex items-center justify-center rounded-xl text-band-ink-2 hover:text-white hover:bg-white/10 transition cursor-pointer">
                <x-icon name="moon" class="theme-icon-moon" />
                <x-icon name="sun" class="theme-icon-sun" />
            </button>
            <button id="openWalletModalBtn" type="button" aria-label="Connect wallet"
                class="btn btn-primary h-10 px-3 sm:px-4 text-sm whitespace-nowrap shrink-0">
                <x-icon name="wallet" :size="18" />
                {{-- Full text from 640px up; on phones only "Connect" so the header stays on one line. --}}
                <span id="connectedWalletBadgeText" class="hidden sm:inline max-w-[180px] truncate">Connect wallet</span>
                <span class="sm:hidden" data-wallet-short>Connect</span>
            </button>
            <button id="mobileMenuBtn" type="button" aria-label="Toggle navigation menu"
                class="lg:hidden w-10 h-10 inline-flex items-center justify-center rounded-xl text-white hover:bg-white/10 border border-white/15">
                <x-icon name="menu" />
            </button>
        </div>
    </div>

    <div id="mobileMenuDrawer" class="hidden lg:hidden mx-4 mb-3 p-2 rounded-2xl bg-band-2/95 border border-white/10 backdrop-blur text-sm space-y-0.5">
        <a href="{{ route('home') }}" class="block py-2.5 px-3 rounded-lg text-band-ink-2 hover:bg-white/10 hover:text-white">Exchange</a>
        <a href="{{ route('swap.history') }}" class="block py-2.5 px-3 rounded-lg text-band-ink-2 hover:bg-white/10 hover:text-white">Track & history</a>
        <a href="{{ route('whitepaper') }}" class="block py-2.5 px-3 rounded-lg text-band-ink-2 hover:bg-white/10 hover:text-white">Whitepaper</a>
        <a href="{{ route('about') }}" class="block py-2.5 px-3 rounded-lg text-band-ink-2 hover:bg-white/10 hover:text-white">About</a>
        <a href="{{ route('contact') }}" class="block py-2.5 px-3 rounded-lg text-band-ink-2 hover:bg-white/10 hover:text-white">Support</a>
    </div>
</header>

<!-- Non-Custodial Wallet Connection Modal -->
<div id="walletConnectModal" role="dialog" aria-modal="true" aria-labelledby="walletModalTitle"
    class="fixed inset-0 bg-ink/70 backdrop-blur-[2px] hidden items-center justify-center z-50 p-4">
    <div class="bg-surface border border-line-2 rounded-[24px] max-w-md w-full p-6 text-ink shadow-2xl">
        <div class="flex items-start justify-between pb-4 border-b border-line">
            <div>
                <span class="eyebrow">Self-custody</span>
                <h3 id="walletModalTitle" class="text-lg font-semibold text-ink mt-1">Connect a wallet</h3>
            </div>
            <button type="button" id="closeWalletModalBtn" aria-label="Close modal"
                class="text-ink-3 hover:text-ink p-1.5 rounded-lg hover:bg-surface-2 cursor-pointer"><x-icon name="close" :size="18" /></button>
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

        <div class="mt-4 space-y-2">
            <button type="button" data-wallet-connect="evm"
                class="w-full flex items-center justify-between p-3.5 rounded-2xl border border-line bg-surface hover:bg-surface-2 hover:border-line-2 transition cursor-pointer text-left">
                <div class="flex items-center gap-3">
                    <span class="w-9 h-9 rounded-xl bg-brand-soft text-brand border-0 flex items-center justify-center">
                        <x-icon name="cube" :size="18" />
                    </span>
                    <div>
                        <div class="text-sm font-semibold text-ink">EVM Browser Wallet</div>
                        <div class="text-[11px] text-ink-4">MetaMask, Rabby, Coinbase, Brave (ETH, ARB, BASE, OP, POL, BSC)</div>
                    </div>
                </div>
                <x-icon name="arrow-right" :size="16" class="text-ink-4" />
            </button>

            <button type="button" data-wallet-connect="solana"
                class="w-full flex items-center justify-between p-3.5 rounded-2xl border border-line bg-surface hover:bg-surface-2 hover:border-line-2 transition cursor-pointer text-left">
                <div class="flex items-center gap-3">
                    <span class="w-9 h-9 rounded-xl bg-brand-soft text-brand border-0 flex items-center justify-center">
                        <x-icon name="bolt" :size="18" />
                    </span>
                    <div>
                        <div class="text-sm font-semibold text-ink">Solana Wallet</div>
                        <div class="text-[11px] text-ink-4">Phantom, Solflare, Backpack</div>
                    </div>
                </div>
                <x-icon name="arrow-right" :size="16" class="text-ink-4" />
            </button>

            <button type="button" data-wallet-connect="stellar"
                class="w-full flex items-center justify-between p-3.5 rounded-2xl border border-line bg-surface hover:bg-surface-2 hover:border-line-2 transition cursor-pointer text-left">
                <div class="flex items-center gap-3">
                    <span class="w-9 h-9 rounded-xl bg-brand-soft text-brand border-0 flex items-center justify-center">
                        <x-icon name="planet" :size="18" />
                    </span>
                    <div>
                        <div class="text-sm font-semibold text-ink">Freighter (Stellar)</div>
                        <div class="text-[11px] text-ink-4">Non-custodial Stellar browser extension</div>
                    </div>
                </div>
                <x-icon name="arrow-right" :size="16" class="text-ink-4" />
            </button>
        </div>

        <p id="walletModalError" class="hidden mt-3 text-xs text-rose-300 bg-rose-500/10 border border-rose-500/25 rounded-lg p-2.5"></p>
    </div>
</div>
