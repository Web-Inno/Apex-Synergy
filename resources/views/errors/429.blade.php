@extends('errors.layout')

@php
    $homeUrl = \Illuminate\Support\Facades\Route::has('home') ? route('home') : url('/');
    $headers = isset($exception) && method_exists($exception, 'getHeaders') ? $exception->getHeaders() : [];
    $retryAfter = $headers['Retry-After'] ?? $headers['retry-after'] ?? null;
@endphp

@section('code', '429')
@section('title', 'Too Many Requests')
@section('badge', 'Slow Down')
@section('accent', 'coral')

@section('illustration')
    <div class="w-24 h-24 sm:w-28 sm:h-28 rounded-3xl bg-white/95 border-2 border-white shadow-huhu-soft flex items-center justify-center">
        <svg class="w-12 h-12 sm:w-14 sm:h-14 text-[#FF665F]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z"/>
        </svg>
    </div>
@endsection

@section('heading', 'Whoa! Too Many Requests')

@section('message')
    You've sent too many requests in a short amount of time. Please pause for a moment before trying again.
@endsection

@section('hint')
    @if ($retryAfter)
        Please wait approximately <strong>{{ $retryAfter }} seconds</strong> before retrying your request.
    @else
        To keep HuHu fast and secure for everyone, we briefly limit rapid repeated requests. Wait a minute and try again.
    @endif
@endsection

@section('actions')
    <button
        type="button"
        onclick="window.location.reload()"
        class="inline-flex items-center justify-center gap-2 rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] font-bold text-sm px-6 py-3.5 shadow-huhu-btn transition-all focus:outline-none focus-visible:ring-2 focus-visible:ring-[#FFD900]"
    >
        <span>Try Again</span>
    </button>

    <a
        href="{{ $homeUrl }}"
        class="inline-flex items-center justify-center gap-2 rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] hover:border-[#FFD900] hover:bg-[#FFFBE6] text-[#171717] font-bold text-sm px-6 py-3.5 transition-all focus:outline-none focus-visible:ring-2 focus-visible:ring-[#FFD900]"
    >
        <span>Back to Home</span>
    </a>

    <button
        type="button"
        onclick="if (window.history.length > 1) { window.history.back(); } else { window.location.href = @js($homeUrl); }"
        class="inline-flex items-center justify-center gap-2 rounded-2xl bg-white border border-[#E6E2D8] hover:border-[#171717] text-[#171717] font-bold text-sm px-5 py-3.5 transition-all focus:outline-none focus-visible:ring-2 focus-visible:ring-[#FFD900]"
    >
        <span aria-hidden="true">&larr;</span>
        <span>Go Back</span>
    </button>
@endsection
