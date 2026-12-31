<x-px.modal id="px-push-explain-modal" title="Boleh Wabul kirim notifikasi?">
    <div class="d-flex flex-column gap-3">
        <div class="d-flex align-items-center gap-3">
            <x-px.wabul mood="happy" :size="48" class="flex-shrink-0" />
            <p class="px-prose m-0 min-w-0">
                Biar kabar penting tetap sampai walau Pawgress lagi tertutup.
            </p>
        </div>

        <div class="px-push-explain-box">
            <strong class="d-block mb-1">Kamu akan dapat:</strong>
            <ul class="m-0 ps-3">
                <li>Alert dan pesan dari pasangan</li>
                <li>Pengingat deadline tugas</li>
                <li>Tanda saat jeda timer habis</li>
            </ul>
        </div>

        <p class="px-caption m-0">
            Semua bisa diatur atau dimatikan kapan saja.
        </p>
    </div>

    <x-slot:footer>
        <x-px.button type="button" variant="ghost" data-px-push-decline data-px-modal-close>
            Nanti aja
        </x-px.button>
        <x-px.button type="button" icon="bell" data-px-push-confirm data-px-modal-focus>
            Boleh
        </x-px.button>
    </x-slot:footer>
</x-px.modal>
