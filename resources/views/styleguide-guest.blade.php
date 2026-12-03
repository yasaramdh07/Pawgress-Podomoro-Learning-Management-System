<x-layouts.guest title="Pratinjau Guest">
    <div class="d-flex flex-column align-items-center gap-4">
        <x-px.wabul mood="happy" :size="96" />

        <x-px.card title="Masuk" class="w-100">
            <div class="d-flex flex-column gap-3">
                <x-px.input name="username" label="Username" placeholder="Contoh: yasaramdh" />
                <x-px.input name="password" type="password" label="Password" placeholder="********" />
                <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center">
                    <x-px.button type="button">Masuk</x-px.button>
                    <x-px.button :href="url('/styleguide')" variant="ghost">Kembali ke Styleguide</x-px.button>
                </div>
            </div>
        </x-px.card>
    </div>
</x-layouts.guest>
