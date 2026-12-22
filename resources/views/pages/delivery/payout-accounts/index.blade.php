<x-delivery-layout title="Payout Accounts — HuHu Rider" active-nav="payout-accounts">
    <x-payout-accounts-manager
        :index-url="route('delivery.payout-accounts.index')"
        :store-url="route('delivery.payout-accounts.store')"
        :update-url-template="route('delivery.payout-accounts.update', ['payoutAccount' => '__ID__'])"
        :default-url-template="route('delivery.payout-accounts.default', ['payoutAccount' => '__ID__'])"
        subtitle="Manage verified receiving accounts for monthly rider payouts. Editing approved details requires re-verification."
    />
</x-delivery-layout>
