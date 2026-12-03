<x-layouts.app title="Tulis Catatan">
    <div class="d-flex flex-column gap-4">
        <div>
            <x-px.button :href="route('notes.index')" variant="ghost">Kembali ke catatan</x-px.button>
        </div>

        <x-px.card title="Tulis Catatan Belajar">
            <form method="POST" action="{{ route('notes.store') }}" class="d-flex flex-column gap-3">
                @csrf

                @include('pages.notes._form', [
                    'note' => null,
                    'prefill' => $prefill,
                    'suggestions' => $suggestions,
                ])

                <div class="d-flex flex-wrap gap-3 pt-2">
                    <x-px.button type="submit" icon="check">Simpan catatan</x-px.button>
                    <x-px.button :href="route('notes.index')" variant="ghost">Batal</x-px.button>
                </div>
            </form>
        </x-px.card>
    </div>
</x-layouts.app>
