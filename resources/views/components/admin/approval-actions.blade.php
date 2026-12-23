@props([
    'statusField' => 'approval_status',
    'itemVar' => 'item',
    'showSuspend' => true,
])

<div {{ $attributes->merge(['class' => 'flex flex-wrap items-center justify-end gap-1.5']) }}>
    <button
        type="button"
        x-show="{{ $itemVar }}.{{ $statusField }} !== 'approved'"
        @click="setStatus({{ $itemVar }}, 'approved')"
        :disabled="busyKey === 'approval-' + {{ $itemVar }}.id"
        class="admin-btn admin-btn-sm admin-btn-success whitespace-nowrap"
    >Approve</button>
    <button
        type="button"
        x-show="{{ $itemVar }}.{{ $statusField }} !== 'rejected'"
        @click="setStatus({{ $itemVar }}, 'rejected')"
        :disabled="busyKey === 'approval-' + {{ $itemVar }}.id"
        class="admin-btn admin-btn-sm admin-btn-danger whitespace-nowrap"
    >Reject</button>
    @if ($showSuspend)
        <button
            type="button"
            x-show="{{ $itemVar }}.{{ $statusField }} !== 'suspended'"
            @click="setStatus({{ $itemVar }}, 'suspended')"
            :disabled="busyKey === 'approval-' + {{ $itemVar }}.id"
            class="admin-btn admin-btn-sm admin-btn-secondary whitespace-nowrap"
        >Suspend</button>
    @endif
</div>
