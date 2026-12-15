{{-- Branded error page. Uses the normal site layout (header, nav, footer) and never touches the database. --}}
@extends('layout.master')

@section('title', trim($__env->yieldContent('error_title')))
@section('robots', 'noindex, follow')

@section('hero')
    <section class="pt-8 pb-16 sm:pt-14 sm:pb-24">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <div class="eyebrow mb-3">Error @yield('code')</div>
            <h1 class="text-[34px] sm:text-5xl leading-[1.08] text-white">@yield('heading')</h1>
            <p class="mt-4 text-base sm:text-lg text-band-ink-2">@yield('message')</p>
            <div class="mt-8 flex flex-col sm:flex-row items-center justify-center gap-3">
                <a href="{{ url('/') }}" class="btn btn-primary h-12 px-7 text-sm">Go to the exchange <x-icon name="arrow-right" :size="18" /></a>
                @hasSection('secondary')
                    @yield('secondary')
                @else
                    <a href="{{ url('/history') }}" class="btn btn-soft h-12 px-7 text-sm">Track an exchange</a>
                @endif
            </div>
        </div>
    </section>
@endsection

@section('content')
    <main class="py-12 sm:py-16 text-ink">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
            @yield('extra')
            <div class="card p-5 sm:p-6">
                <h2 class="text-base font-heading font-semibold">Popular pages</h2>
                <ul class="mt-3 grid grid-cols-2 sm:grid-cols-3 gap-2 text-sm">
                    <li><a class="text-brand hover:underline" href="{{ url('/') }}">Exchange</a></li>
                    <li><a class="text-brand hover:underline" href="{{ url('/pairs') }}">All swap pairs</a></li>
                    <li><a class="text-brand hover:underline" href="{{ url('/history') }}">Track &amp; history</a></li>
                    <li><a class="text-brand hover:underline" href="{{ url('/whitepaper') }}">Whitepaper</a></li>
                    <li><a class="text-brand hover:underline" href="{{ url('/about') }}">About</a></li>
                    <li><a class="text-brand hover:underline" href="{{ url('/contact') }}">Support</a></li>
                </ul>
            </div>
        </div>
    </main>
@endsection
