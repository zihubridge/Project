<header class="relative z-40 w-full text-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-[72px] flex justify-between items-center">
        <div class="flex items-center gap-8">
            <a href="{{ route('home') }}" class="flex items-center focus:outline-none" aria-label="ZihuBridge home">
                {{-- Icon image + live text: the full logo's tiny "BRIDGE" line was unreadable on the dark band. --}}
                <span class="flex items-center gap-2">
                    <img src="{{ asset('assets/images/logo-mark.png') }}" alt="" class="h-7 w-auto" />
                    <span class="font-heading font-semibold text-[20px] leading-none tracking-[-0.01em] text-white">Zihu<span class="text-[#A996FF]">Bridge</span></span>
                </span>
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
