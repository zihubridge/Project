@props(['symbol', 'size' => '', 'network' => null])
@php
    $file = null;
    if ($network && file_exists(public_path('assets/networks/' . strtolower($network) . '.svg'))) {
        $file = 'assets/networks/' . strtolower($network) . '.svg';
    } else {
        $key = preg_replace('/[^a-z0-9_-]/', '', strtolower(preg_replace('/\.e$/i', '', ltrim((string) $symbol, '$'))));
        if ($key === 'wnear') { $key = 'near'; }
        if ($key !== '' && file_exists(public_path('assets/coins/' . $key . '.svg'))) {
            $file = 'assets/coins/' . $key . '.svg';
        }
    }
@endphp
@if ($file)
    <img src="{{ asset($file) }}" alt="" loading="lazy" {{ $attributes->merge(['class' => trim('coin ' . $size)]) }}>
@else
    <span {{ $attributes->merge(['class' => trim('coin coin-fallback ' . $size)]) }}>{{ strtoupper(substr(ltrim((string) $symbol, '$'), 0, 4)) }}</span>
@endif
