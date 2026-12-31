<x-layouts.app title="Profil">
    <div class="row g-4">
        <div class="col-12 col-lg-5 d-flex flex-column gap-4">
            <x-px.card title="Foto Profil">
                <form method="POST" action="{{ route('profile.avatar') }}" enctype="multipart/form-data" class="d-flex flex-column gap-3">
                    @csrf

                    <div class="d-flex align-items-center gap-3">
                        <div class="px-avatar-preview">
                            <img src="{{ $user->avatarUrl() }}" alt="Foto profil {{ $user->name }}" width="96" height="96">
                        </div>
                        <div class="d-flex flex-column gap-1 flex-grow-1" style="min-width: 0;">
                            <strong class="px-prose">{{ $user->name }}</strong>
                            <span class="px-caption">&#64;{{ $user->username }}</span>
                            @if ($user->is_owner)
                                <x-px.badge variant="new">Owner</x-px.badge>
                            @endif
                        </div>
                    </div>

                    <div class="px-field">
                        <label class="px-label" for="px-avatar-file">Pilih foto baru</label>
                        <input
                            id="px-avatar-file"
                            type="file"
                            name="avatar"
                            accept="image/jpeg,image/png,image/webp"
                            class="px-input"
                            @if ($errors->has('avatar')) aria-invalid="true" aria-describedby="px-avatar-error" @else aria-describedby="px-avatar-hint" @endif
                            required
                        >
                        <div id="px-avatar-hint" class="px-hint">JPG, PNG, atau WebP. Maksimal 2 MB. Diubah ke 256x256 px.</div>
                        @error('avatar')
                            <div id="px-avatar-error" class="px-error" role="alert">
                                <x-px.icon name="alert" :size="16" />
                                <span>{{ $message }}</span>
                            </div>
                        @enderror
                    </div>

                    <div>
                        <x-px.button type="submit" icon="check">Unggah foto</x-px.button>
                    </div>
                </form>
            </x-px.card>

            <x-px.install-card />
        </div>

        <div class="col-12 col-lg-7 d-flex flex-column gap-4">
            <x-px.card title="Data Akun">
                <form method="POST" action="{{ route('profile.update') }}" class="d-flex flex-column gap-3">
                    @csrf
                    @method('PATCH')

                    <x-px.input
                        name="name"
                        label="Nama tampilan"
                        :value="$user->name"
                        required
                    />

                    <x-px.input
                        name="username"
                        label="Username"
                        :value="$user->username"
                        hint="Hanya huruf, angka, strip (-), dan garis bawah (_)."
                        required
                    />

                    <div>
                        <x-px.button type="submit" icon="check">Simpan profil</x-px.button>
                    </div>
                </form>
            </x-px.card>

            <x-px.card title="Ganti Password">
                <form method="POST" action="{{ route('profile.password') }}" class="d-flex flex-column gap-3">
                    @csrf
                    @method('PUT')

                    <x-px.input
                        name="current_password"
                        type="password"
                        label="Password saat ini"
                        autocomplete="current-password"
                        required
                    />

                    <x-px.input
                        name="password"
                        type="password"
                        label="Password baru"
                        autocomplete="new-password"
                        hint="Minimal 8 karakter."
                        required
                    />

                    <x-px.input
                        name="password_confirmation"
                        type="password"
                        label="Ulangi password baru"
                        autocomplete="new-password"
                        required
                    />

                    <div>
                        <x-px.button type="submit" variant="lav" icon="lock">Ganti password</x-px.button>
                    </div>
                </form>
            </x-px.card>

            <x-px.card title="Notifikasi">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                    <span class="px-caption">Atur notifikasi push perangkat, pengingat deadline, dan jam tenang.</span>
                    <x-px.button :href="route('notifications.index')" variant="lav" icon="bell">
                        Notifikasi
                    </x-px.button>
                </div>
            </x-px.card>

            <x-px.card title="Preferensi Bunyi">
                <div class="d-flex flex-column gap-2">
                    <label class="px-check">
                        <input type="checkbox" data-px-sound-pref checked>
                        <span>Aktifkan bunyi pixel (disimpan di perangkat ini)</span>
                    </label>
                    <span class="px-caption">Bunyi koin dan timer memakai Web Audio tanpa file eksternal.</span>
                </div>
            </x-px.card>

            <x-px.card title="Sesi">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                    <span class="px-caption">Keluar dari sesi Pawgress di perangkat ini.</span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <x-px.button type="submit" variant="ghost">Keluar</x-px.button>
                    </form>
                </div>
            </x-px.card>

            @if ($user->is_owner)
                <x-px.card title="Zona bahaya" variant="danger">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                        <span class="px-caption">Hapus seluruh data aktivitas kedua akun (khusus owner).</span>
                        <x-px.button :href="route('factory-reset.edit')" variant="danger" icon="alert">
                            Factory reset
                        </x-px.button>
                    </div>
                </x-px.card>
            @endif
        </div>
    </div>
</x-layouts.app>
