<x-layouts.app title="Tulis Catatan">
    <div class="d-flex flex-column gap-4">
        <div>
            <x-px.button :href="route('notes.index')" variant="ghost" icon="arrow-left">Kembali ke catatan</x-px.button>
        </div>

        <x-px.card title="Tulis Catatan Belajar">
            <form method="POST" action="{{ route('notes.store') }}" class="d-flex flex-column gap-3">
                @csrf

                @include('pages.notes._form', [
                    'note' => null,
                    'prefill' => $prefill,
                    'suggestions' => $suggestions,
                ])

                <div class="d-flex flex-wrap gap-3 pt-2 px-form-sticky-bar">
                    <x-px.button type="submit" icon="check">Simpan catatan</x-px.button>
                    <button
                        id="btn-wabul-rapihin"
                        type="button"
                        class="px-btn px-btn--lav"
                        data-px-modal-open="wabul-tidy-modal"
                    >
                        <img src="/assets/brand/logo-icon.svg" alt="" width="16" height="16" class="px-pixel" aria-hidden="true">
                        <span>Wabul Rapihin</span>
                    </button>
                    <x-px.button :href="route('notes.index')" variant="ghost">Batal</x-px.button>
                </div>
            </form>
        </x-px.card>
    </div>

    @include('pages.notes._tidy_modal', ['note' => null, 'context' => 'form'])
</x-layouts.app>
