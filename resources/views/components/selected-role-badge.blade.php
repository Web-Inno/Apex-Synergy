<div
    x-data="{
        role: null,
        labels: {
            customer: 'Customer',
            restaurant: 'Restaurant',
            delivery_biker: 'Delivery Biker',
        },
        init() {
            const params = new URLSearchParams(window.location.search);
            const fromQuery = params.get('role');
            if (fromQuery && this.labels[fromQuery]) {
                this.role = fromQuery;
                try { sessionStorage.setItem('huhu_selected_role', fromQuery); } catch (e) {}
            } else {
                try {
                    const stored = sessionStorage.getItem('huhu_selected_role');
                    if (stored && this.labels[stored]) {
                        this.role = stored;
                    }
                } catch (e) {}
            }
        }
    }"
    x-show="role !== null"
    x-cloak
    class="mb-4 flex items-center justify-between gap-2 rounded-2xl bg-[#FFFBE6] border border-[#FFD900] px-3.5 py-2 text-xs font-semibold text-[#171717]"
>
    <div class="inline-flex items-center gap-2 min-w-0">
        <span class="w-2 h-2 rounded-full bg-[#FF665F] shrink-0"></span>
        <span class="truncate">
            Role: <strong x-text="labels[role]"></strong>
        </span>
    </div>
    <a
        href="{{ url('/#choose-role') }}"
        class="shrink-0 font-bold text-[#171717] hover:text-[#FF665F] underline underline-offset-2 decoration-[#FFD900] decoration-2 transition-colors"
    >
        Change
    </a>
</div>
