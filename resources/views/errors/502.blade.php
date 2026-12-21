@extends('errors.layout')

@php
    $homeUrl = \Illuminate\Support\Facades\Route::has('home') ? route('home') : url('/');
@endphp

@section('code', '502')
@section('title', 'Bad Gateway')
@section('badge', 'Upstream Connection Error')
@section('accent', 'dark')

@section('illustration')
    <div class="w-24 h-24 sm:w-28 sm:h-28 rounded-3xl bg-white/10 border border-white/15 flex items-center justify-center">
        <svg class="w-12 h-12 sm:w-14 sm:h-14 text-[#FFD900]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15a4.5 4.5 0 004.5 4.5H18a3.75 3.75 0 001.332-7.257 3 3 0 00-3.758-3.848 5.25 5.25 0 00-10.233 2.33A4.502 4.502 0 002.25 15z"/>
        </svg>
    </div>
@endsection

@section('heading', 'Temporary Connection Hiccup')

@section('message')
    Our server received an invalid response from an upstream service while trying to complete your request.
@endsection

@section('hint')
    This is usually brief. Wait a few seconds and retry the page, or return to the HuHu home page.
@endsection

@section('actions')
    <button
        type="button"
        onclick="window.location.reload()"
        class="inline-flex items-center justify-center gap-2 rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] font-bold text-sm px-6 py-3.5 shadow-huhu-btn transition-all focus:outline-none focus-visible:ring-2 focus-visible:ring-[#FFD900]"
    >
        <span>Retry Page</span>
    </button>

    <a
        href="{{ $homeUrl }}"
        class="inline-flex items-center justify-center gap-2 rounded-2xl bg-[#FFD900] hover:bg-[#FFC400] text-[#171717] font-bold text-sm px-6 py-3.5 transition-all focus:outline-none focus-visible:ring-2 focus-visible:ring-[#171717]"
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
