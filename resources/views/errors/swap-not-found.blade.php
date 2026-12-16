@extends('errors.layout')

@section('error_title', 'Exchange not found')
@section('code', '404')
@section('heading', 'Exchange not found')
@section('message')
    We could not find an exchange with the ID <span class="font-mono break-all text-white">{{ \Illuminate\Support\Str::limit($uuid ?? '', 80) }}</span>. Check that you copied the full ID from your order page.
@endsection
@section('secondary')
    <a href="{{ url('/history') }}" class="btn btn-soft h-12 px-7 text-sm">Search my exchanges</a>
@endsection
