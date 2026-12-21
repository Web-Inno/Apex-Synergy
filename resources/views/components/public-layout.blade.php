@props([
    'title' => 'HuHu — Delicious Food, Delivered to Your Door!',
    'active' => '',
    'inAuthFlow' => false,
])

<x-guest-layout>
    <x-slot name="title">{{ $title }}</x-slot>

    <div class="min-h-screen w-full bg-[#FFFDF8] text-[#171717] flex flex-col overflow-x-hidden">
        <x-public-navbar :active="$active" :in-auth-flow="$inAuthFlow" />

        <main class="flex-1">
            {{ $slot }}
        </main>

        <x-public-footer :in-auth-flow="$inAuthFlow" />
    </div>
</x-guest-layout>
