@extends('errors.layout')

@php
    $homeUrl = \Illuminate\Support\Facades\Route::has('home') ? route('home') : url('/');
    $restaurantsUrl = \Illuminate\Support\Facades\Route::has('restaurants.index') ? route('restaurants.index') : url('/restaurants');
    $hasMascot = file_exists(public_path('images/huhu-rider-mascot.png'));
@endphp

@section('code', '404')
@section('title', 'Page Not Found')
@section('badge', 'Lost Route')
@section('accent', 'yellow')

@section('illustration')
    @if ($hasMascot)
        <div class="w-28 h-28 sm:w-32 sm:h-32 rounded-full bg-white/95 ring-4 ring-white shadow-huhu-soft p-2.5 flex items-center justify-center overflow-hidden">
            <img
                src="{{ asset('images/huhu-rider-mascot.png') }}"
                alt="HuHu delivery rider searching for the route"
                class="w-full h-full object-contain huhu-rider-float"
            />
        </div>
    @else
        <div class="w-24 h-24 sm:w-28 sm:h-28 rounded-3xl bg-white/95 border-2 border-white shadow-huhu-soft flex items-center justify-center">
            <svg class="w-12 h-12 sm:w-14 sm:h-14 text-[#171717]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z"/>
                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z"/>
            </svg>
        </div>
    @endif
@endsection

@section('heading', 'Oops! This Page Took a Wrong Turn')

@section('message')
    The page you are looking for doesn't exist, may have been moved, or the link might be mistyped.
@endsection

@section('hint')
    Try heading back to our home page or browsing our approved local restaurants to find what you're craving.
@endsection

@section('actions')
    <a
        href="{{ $homeUrl }}"
        class="inline-flex items-center justify-center gap-2 rounded-2xl bg-[#171717] hover:bg-[#2a2a2a] text-[#FFD900] font-bold text-sm px-6 py-3.5 shadow-huhu-btn transition-all focus:outline-none focus-visible:ring-2 focus-visible:ring-[#FFD900]"
    >
        <span>Back to Home</span>
    </a>

    <a
        href="{{ $restaurantsUrl }}"
        class="inline-flex items-center justify-center gap-2 rounded-2xl bg-[#FFD900] hover:bg-[#FFC400] text-[#171717] font-bold text-sm px-6 py-3.5 transition-all focus:outline-none focus-visible:ring-2 focus-visible:ring-[#171717]"
    >
        <span>Browse Restaurants</span>
        <span aria-hidden="true">&rarr;</span>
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
