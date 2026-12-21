@props(['class' => ''])

<div class="space-y-2 {{ $class }}" aria-live="polite" aria-atomic="true">
    <div
        x-show="feedback"
        x-cloak
        class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800"
        role="status"
    >
        <span x-text="feedback"></span>
    </div>

    <div
        x-show="actionError || loadError"
        x-cloak
        class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"
        role="alert"
    >
        <p class="font-bold" x-text="actionError || loadError"></p>
        <ul
            x-show="actionErrors && Object.keys(actionErrors).length > 0"
            class="mt-1.5 list-disc pl-5 text-xs space-y-0.5"
        >
            <template x-for="(messages, field) in actionErrors" :key="field">
                <template x-for="message in (Array.isArray(messages) ? messages : [messages])" :key="message">
                    <li x-text="message"></li>
                </template>
            </template>
        </ul>
    </div>
</div>
