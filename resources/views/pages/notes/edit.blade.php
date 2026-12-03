<x-layouts.app title="Ubah Catatan">
    <div class="d-flex flex-column gap-4">
        <div>
            <x-px.button :href="route('notes.show', $note)" variant="ghost">Kembali ke detail</x-px.button>
        </div>

        <x-px.card title="Ubah Catatan Belajar">
            <form method="POST" action="{{ route('notes.update', $note) }}" class="d-flex flex-column gap-3">
                @csrf
                @method('PATCH')

                @include('pages.notes._form', [
                    'note' => $note,
                    'prefill' => null,
                    'suggestions' => $suggestions,
                ])

                <div class="d-flex flex-wrap gap-3 pt-2">
                    <x-px.button type="submit" icon="check">Simpan catatan</x-px.button>
                    <x-px.button :href="route('notes.show', $note)" variant="ghost">Batal</x-px.button>
                </div>
            </form>
        </x-px.card>
    </div>
</x-layouts.app>
