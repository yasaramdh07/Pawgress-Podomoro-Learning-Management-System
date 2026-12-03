<x-layouts.guest title="Ganti Password">
    <div class="d-flex flex-column gap-4">
        <x-px.dialog name="Wabul" mood="happy">
            Ganti password dulu ya sebelum mulai.
        </x-px.dialog>

        <x-px.card title="Ganti Password" class="w-100">
            <form method="POST" action="{{ route('password.force.update') }}" class="d-flex flex-column gap-3">
                @csrf

                <x-px.input
                    name="password"
                    type="password"
                    label="Password baru"
                    autocomplete="new-password"
                    hint="Minimal 8 karakter."
                    required
                    autofocus
                />

                <x-px.input
                    name="password_confirmation"
                    type="password"
                    label="Ulangi password"
                    autocomplete="new-password"
                    required
                />

                <div class="pt-1">
                    <x-px.button type="submit" class="w-100">Simpan password</x-px.button>
                </div>
            </form>
        </x-px.card>

        <form method="POST" action="{{ route('logout') }}" class="text-center">
            @csrf
            <x-px.button type="submit" variant="ghost">Keluar</x-px.button>
        </form>
    </div>
</x-layouts.guest>
