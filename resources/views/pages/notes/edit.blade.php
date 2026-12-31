<x-layouts.app title="Ubah Catatan">
    <div class="d-flex flex-column gap-4">
        <div>
            <x-px.button :href="route('notes.show', $note)" variant="ghost" icon="arrow-left">Kembali ke detail</x-px.button>
        </div>

        <x-px.card title="Ubah Catatan Belajar">
            <form method="POST" action="{{ route('notes.update', $note) }}" class="d-flex flex-column gap-3">
                @csrf
                @method('PATCH')
                <input type="hidden" name="tidy_source" value="" data-px-tidy-source>

                @include('pages.notes._form', [
                    'note' => $note,
                    'prefill' => null,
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
                    <x-px.button :href="route('notes.show', $note)" variant="ghost">Batal</x-px.button>
                </div>
            </form>
        </x-px.card>
    </div>

    @include('pages.notes._tidy_modal', ['note' => $note, 'context' => 'form'])
</x-layouts.app>
