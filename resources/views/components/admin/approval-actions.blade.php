@props([
    'statusField' => 'approval_status',
    'itemVar' => 'item',
    'showSuspend' => true,
])

<div class="flex flex-wrap gap-1.5">
    <button
        type="button"
        x-show="{{ $itemVar }}.{{ $statusField }} !== 'approved'"
        @click="setStatus({{ $itemVar }}, 'approved')"
        :disabled="busyKey === 'approval-' + {{ $itemVar }}.id"
        class="rounded-lg bg-emerald-600 px-2.5 py-1.5 text-xs font-bold text-white hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-400 focus:ring-offset-2 disabled:opacity-50"
    >Approve</button>
    <button
        type="button"
        x-show="{{ $itemVar }}.{{ $statusField }} !== 'rejected'"
        @click="setStatus({{ $itemVar }}, 'rejected')"
        :disabled="busyKey === 'approval-' + {{ $itemVar }}.id"
        class="rounded-lg bg-red-600 px-2.5 py-1.5 text-xs font-bold text-white hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-400 focus:ring-offset-2 disabled:opacity-50"
    >Reject</button>
    @if ($showSuspend)
        <button
            type="button"
            x-show="{{ $itemVar }}.{{ $statusField }} !== 'suspended'"
            @click="setStatus({{ $itemVar }}, 'suspended')"
            :disabled="busyKey === 'approval-' + {{ $itemVar }}.id"
            class="rounded-lg border border-[#DCD6C8] bg-white px-2.5 py-1.5 text-xs font-bold text-[#171717] hover:bg-[#FFFDF8] focus:outline-none focus:ring-2 focus:ring-[#FFD900] focus:ring-offset-2 disabled:opacity-50"
        >Suspend</button>
    @endif
</div>
