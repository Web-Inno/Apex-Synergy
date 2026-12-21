@extends('errors.layout')

@php
    $homeUrl = \Illuminate\Support\Facades\Route::has('home') ? route('home') : url('/');
    $customMessage = isset($exception) ? trim((string) $exception->getMessage()) : '';
    $headers = isset($exception) && method_exists($exception, 'getHeaders') ? $exception->getHeaders() : [];
    $retryAfter = $headers['Retry-After'] ?? $headers['retry-after'] ?? null;
    $hasMascot = file_exists(public_path('images/huhu-rider-mascot.png'));
@endphp

@section('code', '503')
@section('title', 'Service Unavailable')
@section('badge', 'Quick Pit Stop')
@section('accent', 'yellow')

@section('illustration')
    @if ($hasMascot)
        <div class="w-28 h-28 sm:w-32 sm:h-32 rounded-full bg-white/95 ring-4 ring-white shadow-huhu-soft p-2.5 flex items-center justify-center overflow-hidden">
            <img
                src="{{ asset('images/huhu-rider-mascot.png') }}"
                alt="HuHu rider taking a quick maintenance pit stop"
                class="w-full h-full object-contain huhu-rider-float"
            />
        </div>
    @else
        <div class="w-24 h-24 sm:w-28 sm:h-28 rounded-3xl bg-white/95 border-2 border-white shadow-huhu-soft flex items-center justify-center">
            <svg class="w-12 h-12 sm:w-14 sm:h-14 text-[#171717]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/>
            </svg>
        </div>
    @endif
@endsection

@section('heading', "We'll Be Right Back!")

@section('message')
    {{ $customMessage !== '' ? $customMessage : 'HuHu is undergoing brief maintenance or experiencing high demand right now. Thank you for your patience!' }}
@endsection

@section('hint')
    @if ($retryAfter)
        Estimated return window: please try again in about <strong>{{ $retryAfter }} seconds</strong>.
    @else
        Our team is working to bring everything back online shortly. Tap "Check Again" in a moment to reload.
    @endif
@endsection

@section('actions')
    <button
        type="button"
        onclick="window.location.reload()"
        class="inline-flex items-center justify-center gap-2 rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] font-bold text-sm px-6 py-3.5 shadow-huhu-btn transition-all focus:outline-none focus-visible:ring-2 focus-visible:ring-[#FFD900]"
    >
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99"/>
        </svg>
        <span>Check Again</span>
    </button>

    <a
        href="{{ $homeUrl }}"
        class="inline-flex items-center justify-center gap-2 rounded-2xl bg-white border border-[#E6E2D8] hover:border-[#171717] text-[#171717] font-bold text-sm px-6 py-3.5 transition-all focus:outline-none focus-visible:ring-2 focus-visible:ring-[#FFD900]"
    >
        <span>Back to Home</span>
    </a>
@endsection
