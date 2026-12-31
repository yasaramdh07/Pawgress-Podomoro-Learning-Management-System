@props([
    'subscription',
])

@php
    $modalId = 'del-push-device-' . $subscription->id;
    $btnId = 'btn-del-push-device-' . $subscription->id;
    $lastActive = $subscription->last_used_at
        ? 'Terakhir aktif ' . jkt($subscription->last_used_at)->locale('id')->diffForHumans()
        : 'Terdaftar ' . jkt($subscription->created_at)->locale('id')->diffForHumans();
@endphp

<li
    class="px-device-row"
    data-px-device-row
    data-subscription-id="{{ (int) $subscription->id }}"
    data-endpoint-hash="{{ $subscription->endpoint_hash }}"
>
    <div class="px-device-row__info">
        <span class="px-device-row__icon" aria-hidden="true">
            <x-px.icon :name="$subscription->deviceIcon()" :size="24" />
        </span>

        <div class="d-flex flex-column gap-1 min-w-0">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <strong class="px-prose m-0">{{ $subscription->label }}</strong>
                <span data-px-current-device-badge hidden>
                    <x-px.badge variant="done">Perangkat ini</x-px.badge>
                </span>
            </div>
            <span class="px-caption">{{ $lastActive }}</span>
        </div>
    </div>

    <div class="px-device-row__actions">
        <x-px.button
            :id="$btnId"
            type="button"
            variant="danger"
            icon="trash"
            class="px-action-danger"
            :data-px-modal-open="$modalId"
            :aria-label="'Hapus perangkat ' . $subscription->label"
        >
            Hapus
        </x-px.button>
    </div>

    <x-px.modal :id="$modalId" title="Hentikan notifikasi di perangkat ini?">
        <p class="m-0">
            Perangkat <strong>{{ $subscription->label }}</strong> tidak akan menerima notifikasi push lagi sampai diaktifkan ulang.
        </p>

        <x-slot:footer>
            <x-px.button type="button" variant="ghost" data-px-modal-close data-px-modal-focus>
                Batal
            </x-px.button>
            <form
                method="POST"
                action="{{ route('push.subscriptions.destroy', $subscription) }}"
                data-px-device-delete-form
                data-endpoint-hash="{{ $subscription->endpoint_hash }}"
            >
                @csrf
                @method('DELETE')
                <x-px.button type="submit" variant="danger" icon="trash">
                    Hentikan
                </x-px.button>
            </form>
        </x-slot:footer>
    </x-px.modal>
</li>
