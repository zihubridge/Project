@props(['name', 'size' => 20])
@php
    // ZihuBridge icon set: custom duotone glyphs (stroke + soft fill), 24px grid.
    $p = [
        'arrow-right' => '<path d="M4.5 12h14m-5.5-6 6 6-6 6" stroke-width="2"/>',
        'arrow-down' => '<path d="M12 4.5v14m-6-5.5 6 6 6-6" stroke-width="2"/>',
        'swap' => '<path d="M7 4v15m0 0-3.5-3.5M7 19l3.5-3.5M17 20V5m0 0-3.5 3.5M17 5l3.5 3.5" stroke-width="2"/>',
        'copy' => '<rect x="8.5" y="8.5" width="11" height="11" rx="3" fill="currentColor" fill-opacity=".14"/><path d="M15.5 8.5V7a2.5 2.5 0 0 0-2.5-2.5H7A2.5 2.5 0 0 0 4.5 7v6A2.5 2.5 0 0 0 7 15.5h1.5"/>',
        'paste' => '<rect x="5.5" y="5" width="13" height="15.5" rx="3" fill="currentColor" fill-opacity=".14"/><path d="M9 5V4.5A1.5 1.5 0 0 1 10.5 3h3A1.5 1.5 0 0 1 15 4.5V5M9 12h6M9 15.5h4"/>',
        'check' => '<path d="m5 12.5 4.5 4.5L19 7.5" stroke-width="2.2"/>',
        'wallet' => '<path d="M4 8.5A3.5 3.5 0 0 1 7.5 5H17a2 2 0 0 1 2 2v1.5" /><rect x="4" y="8.5" width="16.5" height="11" rx="3" fill="currentColor" fill-opacity=".14"/><circle cx="16" cy="14" r="1.4" fill="currentColor" stroke="none"/>',
        'sun' => '<circle cx="12" cy="12" r="4" fill="currentColor" fill-opacity=".18"/><path d="M12 2.8v2M12 19.2v2M2.8 12h2M19.2 12h2M5.5 5.5l1.4 1.4M17.1 17.1l1.4 1.4M5.5 18.5l1.4-1.4M17.1 6.9l1.4-1.4"/>',
        'moon' => '<path d="M19.5 14.5A8 8 0 0 1 9.5 4.5a8 8 0 1 0 10 10Z" fill="currentColor" fill-opacity=".18"/>',
        'menu' => '<path d="M4 7h16M4 12h10M4 17h16" stroke-width="2"/>',
        'close' => '<path d="m6 6 12 12M18 6 6 18" stroke-width="2"/>',
        'chevron-down' => '<path d="m6.5 9.5 5.5 5.5 5.5-5.5" stroke-width="2"/>',
        'external' => '<path d="M14 5h5v5M19 5l-8 8M17 14v3.5A1.5 1.5 0 0 1 15.5 19h-9A1.5 1.5 0 0 1 5 17.5v-9A1.5 1.5 0 0 1 6.5 7H10"/>',
        'search' => '<circle cx="11" cy="11" r="6" fill="currentColor" fill-opacity=".14"/><path d="m20 20-4.2-4.2" stroke-width="2"/>',
        'shield' => '<path d="M12 3.5 5 6.2v5.3c0 4.3 2.9 7.7 7 9 4.1-1.3 7-4.7 7-9V6.2L12 3.5Z" fill="currentColor" fill-opacity=".16"/><path d="m9 12 2.2 2.2L15.5 10"/>',
        'lock' => '<rect x="5" y="10.5" width="14" height="9.5" rx="3" fill="currentColor" fill-opacity=".16"/><path d="M8.5 10.5V8a3.5 3.5 0 0 1 7 0v2.5M12 14.5v2"/>',
        'coins' => '<ellipse cx="9" cy="7.5" rx="5" ry="2.5" fill="currentColor" fill-opacity=".16"/><path d="M4 7.5v4c0 1.4 2.2 2.5 5 2.5M14 7.5v2"/><ellipse cx="15" cy="13" rx="5" ry="2.5" fill="currentColor" fill-opacity=".16"/><path d="M10 13v3.5c0 1.4 2.2 2.5 5 2.5s5-1.1 5-2.5V13"/>',
        'headset' => '<path d="M4.5 14v-2a7.5 7.5 0 0 1 15 0v2"/><rect x="3.5" y="13" width="4" height="6" rx="2" fill="currentColor" fill-opacity=".16"/><rect x="16.5" y="13" width="4" height="6" rx="2" fill="currentColor" fill-opacity=".16"/><path d="M18.5 19c0 1.2-1.6 2-4 2h-1.5"/>',
        'route' => '<circle cx="6" cy="6" r="2.5" fill="currentColor" fill-opacity=".16"/><circle cx="18" cy="18" r="2.5" fill="currentColor" fill-opacity=".16"/><path d="M8.5 6H15a3 3 0 0 1 0 6H9a3 3 0 0 0 0 6h6.5"/>',
        'bolt' => '<path d="M13 3 5.5 13.5H12L11 21l7.5-10.5H12L13 3Z" fill="currentColor" fill-opacity=".16"/>',
        'refund' => '<path d="M4 12a8 8 0 1 0 2.4-5.7M4 4.5v4h4" /><path d="M12 8.5v7M9.8 10.2c0-1 1-1.7 2.2-1.7s2.2.6 2.2 1.6c0 2.3-4.4 1.2-4.4 3.6 0 1 1 1.7 2.2 1.7s2.2-.7 2.2-1.7"/>',
        'clock' => '<circle cx="12" cy="12" r="8" fill="currentColor" fill-opacity=".14"/><path d="M12 7.5V12l3 2"/>',
        'globe' => '<circle cx="12" cy="12" r="8" fill="currentColor" fill-opacity=".14"/><path d="M4 12h16M12 4c2.2 2.2 3.2 5 3.2 8s-1 5.8-3.2 8c-2.2-2.2-3.2-5-3.2-8s1-5.8 3.2-8Z"/>',
        'eye-off' => '<path d="M3.5 12S6.5 6 12 6s8.5 6 8.5 6-3 6-8.5 6-8.5-6-8.5-6Z" fill="currentColor" fill-opacity=".14"/><circle cx="12" cy="12" r="2.5"/><path d="m4 4 16 16"/>',
        'help' => '<circle cx="12" cy="12" r="8" fill="currentColor" fill-opacity=".14"/><path d="M9.7 9.6a2.4 2.4 0 1 1 3.3 2.2c-.6.3-1 .8-1 1.5v.4M12 16.6v.1" stroke-width="2"/>',
        'x' => '<path d="M5 4.5h3.6l10.4 15H15.4L5 4.5Zm13.5 0-5.6 6.4M5.5 19.5l5.6-6.4" stroke-width="1.6"/>',
        'github' => '<path d="M9.5 19.5c-4 1.2-4-2-5.5-2.5m11 4.5v-3.2a2.8 2.8 0 0 0-.8-2.2c2.6-.3 5.3-1.3 5.3-5.8a4.5 4.5 0 0 0-1.2-3.1 4.2 4.2 0 0 0-.1-3.1s-1-.3-3.2 1.2a11 11 0 0 0-5.8 0C6.9 3.3 5.9 3.6 5.9 3.6a4.2 4.2 0 0 0-.1 3.1 4.5 4.5 0 0 0-1.2 3.1c0 4.5 2.7 5.5 5.3 5.8a2.8 2.8 0 0 0-.8 2.2v3.7"/>',
        'telegram' => '<path d="M20.5 4.5 3.5 11l5.5 2 2 6 3-3.5 4.5 3.5 2-14.5Z" fill="currentColor" fill-opacity=".16"/><path d="m9 13 7.5-5.5"/>',
        'cube' => '<path d="m12 3.5 7.5 4.2v8.6L12 20.5l-7.5-4.2V7.7L12 3.5Z" fill="currentColor" fill-opacity=".14"/><path d="M4.5 7.7 12 12l7.5-4.3M12 12v8.5"/>',
        'planet' => '<circle cx="12" cy="12" r="5.5" fill="currentColor" fill-opacity=".16"/><path d="M5.2 15.6C2.8 17.8 2 19.5 2.7 20.2c1.2 1.2 6.4-1.8 11.6-7S22.4 3 21.2 1.8c-.7-.7-2.4.1-4.6 2.5"/>',
    ];
    $inner = $p[$name] ?? $p['help'];
@endphp
<svg {{ $attributes->merge(['class' => 'zb-icon inline-block shrink-0']) }} width="{{ $size }}" height="{{ $size }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $inner !!}</svg>
