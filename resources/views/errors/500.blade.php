@extends('errors.layout')

@php
    $homeUrl = \Illuminate\Support\Facades\Route::has('home') ? route('home') : url('/');
    $contactUrl = \Illuminate\Support\Facades\Route::has('contact') ? route('contact') . '#contact' : url('/contact-us');
@endphp

@section('code', '500')
@section('title', 'Internal Server Error')
@section('badge', 'Server Error')
@section('accent', 'dark')

@section('illustration')
    <div class="w-24 h-24 sm:w-28 sm:h-28 rounded-3xl bg-white/10 border border-white/15 flex items-center justify-center">
        <svg class="w-12 h-12 sm:w-14 sm:h-14 text-[#FFD900]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M11.42 15.17L17.25 21A2.652 2.652 0 0021 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 11-3.586-3.586l6.837-5.63m5.108-.233c.55-.164 1.163-.188 1.743-.14a4.5 4.5 0 004.486-6.336l-3.276 3.277a3.004 3.004 0 01-2.25-2.25l3.276-3.276a4.5 4.5 0 00-6.336 4.486c.091 1.076-.071 2.264-.904 2.95l-.102.085"/>
        </svg>
    </div>
@endsection

@section('heading', 'Something Went Wrong on Our End')

@section('message')
    Our kitchen hit an unexpected snag while processing your request. We're working to get everything back on track quickly.
@endsection

@section('hint')
    Try refreshing the page in a few moments. If the issue keeps happening, let our support team know what you were doing when it occurred.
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
        class="inline-flex items-center justify-center gap-2 rounded-2xl bg-[#FFD900] hover:bg-[#FFC400] text-[#171717] font-bold text-sm px-6 py-3.5 transition-all focus:outline-none focus-visible:ring-2 focus-visible:ring-[#171717]"
    >
        <span>Back to Home</span>
    </a>

    <a
        href="{{ $contactUrl }}"
        class="inline-flex items-center justify-center gap-2 rounded-2xl bg-white border border-[#E6E2D8] hover:border-[#171717] text-[#171717] font-bold text-sm px-5 py-3.5 transition-all focus:outline-none focus-visible:ring-2 focus-visible:ring-[#FFD900]"
    >
        <span>Contact Support</span>
    </a>
@endsection
