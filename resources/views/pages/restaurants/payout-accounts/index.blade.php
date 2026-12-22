<x-restaurant-layout title="Payout Accounts — HuHu Partner" active-nav="payout-accounts">
    <x-payout-accounts-manager
        :index-url="route('restaurant.payout-accounts.index')"
        :store-url="route('restaurant.payout-accounts.store')"
        :update-url-template="route('restaurant.payout-accounts.update', ['payoutAccount' => '__ID__'])"
        :default-url-template="route('restaurant.payout-accounts.default', ['payoutAccount' => '__ID__'])"
        subtitle="Manage verified receiving accounts for weekly restaurant settlements. Editing approved details requires re-verification."
    />
</x-restaurant-layout>
