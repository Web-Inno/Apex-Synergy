<x-guest-layout>
    <x-slot name="title">Create Account — HuHu Food Delivery</x-slot>

    <x-auth-layout
        tagline="Fast Delivery, Happy Moments!"
        subtitle="Create your free HuHu account and get delicious meals delivered in minutes."
    >
        <x-create-account-form :in-flow="false" />
    </x-auth-layout>
</x-guest-layout>
