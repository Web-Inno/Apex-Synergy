@props([
    'statusField' => 'approval_status',
    'itemVar' => 'item',
    'showSuspend' => true,
])

<div class="flex flex-wrap items-center gap-1.5">
    <button
        type="button"
        x-show="{{ $itemVar }}.{{ $statusField }} !== 'approved'"
        @click="setStatus({{ $itemVar }}, 'approved')"
        :disabled="busyKey === 'approval-' + {{ $itemVar }}.id"
        class="admin-btn admin-btn-sm admin-btn-success"
    >Approve</button>
    <button
        type="button"
        x-show="{{ $itemVar }}.{{ $statusField }} !== 'rejected'"
        @click="setStatus({{ $itemVar }}, 'rejected')"
        :disabled="busyKey === 'approval-' + {{ $itemVar }}.id"
        class="admin-btn admin-btn-sm admin-btn-danger"
    >Reject</button>
    @if ($showSuspend)
        <button
            type="button"
            x-show="{{ $itemVar }}.{{ $statusField }} !== 'suspended'"
            @click="setStatus({{ $itemVar }}, 'suspended')"
            :disabled="busyKey === 'approval-' + {{ $itemVar }}.id"
            class="admin-btn admin-btn-sm admin-btn-secondary"
        >Suspend</button>
    @endif
</div>
