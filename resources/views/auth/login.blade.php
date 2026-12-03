<x-layouts.guest title="Masuk">
    <div class="d-flex flex-column align-items-center gap-4">
        <x-px.wabul mood="happy" :size="96" />

        <x-px.card title="Masuk" class="w-100">
            <form method="POST" action="{{ route('login.store') }}" class="d-flex flex-column gap-3">
                @csrf

                <x-px.input
                    name="username"
                    label="Username"
                    autocomplete="username"
                    required
                    autofocus
                />

                <x-px.input
                    name="password"
                    type="password"
                    label="Password"
                    autocomplete="current-password"
                    required
                />

                <label class="px-check">
                    <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
                    <span>Ingat saya</span>
                </label>

                <div class="pt-1">
                    <x-px.button type="submit" class="w-100">Masuk</x-px.button>
                </div>
            </form>
        </x-px.card>
    </div>
</x-layouts.guest>
