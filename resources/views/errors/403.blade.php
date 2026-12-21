@extends('errors.layout')

@php
    $homeUrl = \Illuminate\Support\Facades\Route::has('home') ? route('home') : url('/');
    $customMessage = isset($exception) ? trim((string) $exception->getMessage()) : '';
@endphp

@section('code', '403')
@section('title', 'Forbidden')
@section('badge', 'Access Restricted')
@section('accent', 'coral')

@section('illustration')
    <div class="w-24 h-24 sm:w-28 sm:h-28 rounded-3xl bg-white/95 border-2 border-white shadow-huhu-soft flex items-center justify-center">
        <svg class="w-12 h-12 sm:w-14 sm:h-14 text-[#FF665F]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"/>
        </svg>
    </div>
@endsection

@section('heading', 'Access Denied')

@section('message')
    {{ $customMessage !== '' ? $customMessage : 'You do not have permission to view this page or perform this action.' }}
@endsection

@section('hint')
    If you believe your account role should have access to this area, please check that you are signed in with the right account or contact HuHu support.
@endsection

@section('actions')
    <a
        href="{{ $homeUrl }}"
        class="inline-flex items-center justify-center gap-2 rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] font-bold text-sm px-6 py-3.5 shadow-huhu-btn transition-all focus:outline-none focus-visible:ring-2 focus-visible:ring-[#FFD900]"
    >
        <span>Back to Home</span>
    </a>

    <button
        type="button"
        onclick="if (window.history.length > 1) { window.history.back(); } else { window.location.href = @js($homeUrl); }"
        class="inline-flex items-center justify-center gap-2 rounded-2xl bg-[#FFFDF8] border border-[#E6E2D8] hover:border-[#FFD900] hover:bg-[#FFFBE6] text-[#171717] font-bold text-sm px-6 py-3.5 transition-all focus:outline-none focus-visible:ring-2 focus-visible:ring-[#FFD900]"
    >
        <span aria-hidden="true">&larr;</span>
        <span>Go Back</span>
    </button>
@endsection
