<x-layouts.app title="Factory Reset">
    <div class="d-flex flex-column gap-4">
        <div>
            <x-px.button :href="route('profile.index')" variant="ghost" icon="arrow-left">Kembali ke profil</x-px.button>
        </div>

        <x-px.card title="Zona bahaya · Factory Reset" variant="danger">
            <div class="d-flex flex-column gap-4">
                <div class="d-flex flex-wrap align-items-center gap-4">
                    <x-px.wabul mood="sad" :size="96" />

                    <div class="d-flex flex-column gap-2 flex-grow-1" style="min-width: 220px;">
                        <p class="px-prose m-0">
                            Tindakan ini membuat backup database SQLite otomatis terlebih dahulu, lalu menghapus seluruh data aktivitas kedua akun dalam satu transaksi.
                        </p>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <div class="p-3 h-100" style="background: var(--bg-deep); border: var(--bw) solid var(--coral);">
                            <strong style="color: var(--coral);">Yang dihapus</strong>
                            <ul class="m-0 mt-2 ps-3">
                                <li>Semua tugas dan progres penyelesaian</li>
                                <li>Semua jadwal rutin dan agenda</li>
                                <li>Semua riwayat sesi timer fokus</li>
                                <li>Semua catatan belajar</li>
                                <li>Semua pesan percakapan</li>
                                <li>Semua riwayat obrolan Tanya Wabul (Gemini)</li>
                                <li>Semua daftar musik YouTube dan skor mini game</li>
                                <li>Semua target, setoran, dan riwayat Celengan</li>
                                <li>Semua log pengiriman pengingat notifikasi</li>
                                <li>Semua statistik harian, XP, dan streak</li>
                            </ul>
                        </div>
                    </div>

                    <div class="col-12 col-md-6">
                        <div class="p-3 h-100" style="background: var(--bg-deep); border: var(--bw) solid var(--mint);">
                            <strong style="color: var(--mint);">Yang tetap dipertahankan</strong>
                            <ul class="m-0 mt-2 ps-3">
                                <li>Kedua akun pengguna (owner dan pasangan)</li>
                                <li>Username dan password saat ini</li>
                                <li>Foto profil masing-masing akun</li>
                                <li>Perangkat terdaftar dan pengaturan notifikasi</li>
                            </ul>
                        </div>
                    </div>
                </div>

                <form method="POST" action="{{ route('factory-reset.destroy') }}" class="d-flex flex-column gap-3" data-px-reset-form>
                    @csrf

                    <x-px.input
                        name="pin"
                        type="password"
                        label="PIN factory reset"
                        autocomplete="off"
                        data-px-reset-pin
                        required
                    />

                    <x-px.input
                        name="password"
                        type="password"
                        label="Password akun owner"
                        autocomplete="current-password"
                        data-px-reset-password
                        required
                    />

                    <x-px.input
                        name="confirmation"
                        label="Ketik kata RESET untuk konfirmasi"
                        placeholder="RESET"
                        autocomplete="off"
                        data-px-reset-confirm
                        required
                    />

                    <div class="pt-2">
                        <x-px.button
                            type="submit"
                            variant="danger"
                            icon="alert"
                            class="px-btn-mobile-full"
                            data-px-reset-submit
                            :disabled="true"
                        >
                            Hapus semua data aktivitas
                        </x-px.button>
                    </div>
                </form>
            </div>
        </x-px.card>
    </div>
</x-layouts.app>
