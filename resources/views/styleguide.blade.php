<x-layouts.app title="Styleguide">
    <div class="d-flex flex-column gap-4">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
            <p class="px-caption m-0">Halaman ini hanya aktif saat <code>APP_ENV=local</code>.</p>
            <x-px.button :href="url('/styleguide/guest')" variant="lav">Lihat Layout Guest</x-px.button>
        </div>

        {{-- 1. Ekspresi Wabul --}}
        <x-px.card title="Maskot Wabul (5 Ekspresi)">
            <div class="row row-cols-2 row-cols-sm-3 row-cols-xl-5 g-3">
                @foreach (['happy' => 'Happy', 'excited' => 'Excited', 'focus' => 'Focus', 'sleepy' => 'Sleepy', 'sad' => 'Sad'] as $mood => $label)
                    <div class="col">
                        <div class="d-flex flex-column align-items-center gap-2 p-2 h-100" style="background: var(--bg-deep); border: var(--bw) solid var(--ink);">
                            <x-px.wabul :mood="$mood" :size="96" :float="$mood === 'happy'" />
                            <span class="px-caption">{{ $label }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </x-px.card>

        {{-- 2. Ikon Pixel --}}
        <x-px.card title="Ikon Pixel">
            <div class="d-flex flex-wrap gap-3">
                @foreach (['flame', 'star', 'heart', 'coin', 'paw', 'book', 'clock', 'check', 'close', 'alert', 'mail', 'lock', 'trophy', 'home', 'calendar', 'note', 'settings', 'plus', 'trash', 'checklist', 'chart', 'dots', 'user', 'play'] as $icon)
                    <div class="d-flex flex-column align-items-center gap-1 p-2" style="min-width: 72px; background: var(--bg-deep); border: 2px solid var(--ink);">
                        <x-px.icon :name="$icon" :size="24" />
                        <span class="px-caption">{{ $icon }}</span>
                    </div>
                @endforeach
            </div>
        </x-px.card>

        {{-- 3. Tombol --}}
        <x-px.card title="Tombol">
            <div class="d-flex flex-wrap gap-3">
                <x-px.button icon="plus">Utama</x-px.button>
                <x-px.button variant="lav" icon="calendar">Lavender</x-px.button>
                <x-px.button variant="mint" icon="check">Mint</x-px.button>
                <x-px.button variant="danger" icon="trash">Bahaya</x-px.button>
                <x-px.button variant="ghost">Ghost</x-px.button>
                <x-px.button :disabled="true">Nonaktif</x-px.button>
            </div>
        </x-px.card>

        {{-- 4. Badge & Chip --}}
        <div class="row g-4">
            <div class="col-12 col-md-6">
                <x-px.card title="Badge Status">
                    <div class="d-flex flex-wrap gap-2">
                        <x-px.badge variant="done">Selesai</x-px.badge>
                        <x-px.badge variant="urgent">Mendesak</x-px.badge>
                        <x-px.badge variant="private">Privat</x-px.badge>
                        <x-px.badge variant="new">Baru</x-px.badge>
                        <x-px.badge variant="info">Info</x-px.badge>
                    </div>
                </x-px.card>
            </div>

            <div class="col-12 col-md-6">
                <x-px.card title="Chip & Tab">
                    <div class="px-chips">
                        <x-px.chip :active="true">Semua</x-px.chip>
                        <x-px.chip>Milikku</x-px.chip>
                        <x-px.chip>Pasangan</x-px.chip>
                        <x-px.chip icon="clock">25/5</x-px.chip>
                    </div>
                </x-px.card>
            </div>
        </div>

        {{-- 5. Progress Segmen --}}
        <x-px.card title="Progress Segmen">
            <div class="d-flex flex-column gap-3">
                <div>
                    <div class="px-caption mb-1">Timer Fokus (65%)</div>
                    <x-px.progress :value="65" label="Sisa waktu fokus" />
                </div>
                <div>
                    <div class="px-caption mb-1">Progres Materi (80%)</div>
                    <x-px.progress :value="80" variant="mint" label="Progres materi" />
                </div>
                <div>
                    <div class="px-caption mb-1">XP Level (45%)</div>
                    <x-px.progress :value="45" variant="gold" label="XP menuju level berikutnya" />
                </div>
            </div>
        </x-px.card>

        {{-- 6. Form --}}
        <div class="row g-4">
            <div class="col-12 col-md-6">
                <x-px.card title="Komponen Form">
                    <div class="d-flex flex-column gap-3">
                        <x-px.input
                            name="demo_title"
                            label="Judul tugas"
                            placeholder="Contoh: Laporan algoritma"
                            hint="Tulis nama tugas yang singkat dan jelas."
                        />
                        <x-px.select
                            name="demo_priority"
                            label="Prioritas"
                            :options="['low' => 'Rendah', 'medium' => 'Sedang', 'high' => 'Tinggi']"
                            value="medium"
                        />
                        <x-px.textarea
                            name="demo_notes"
                            label="Catatan"
                            placeholder="Ringkasan materi hari ini..."
                            rows="3"
                        />
                    </div>
                </x-px.card>
            </div>

            <div class="col-12 col-md-6">
                <x-px.card title="Form Kondisi Galat" variant="danger">
                    <div class="d-flex flex-column gap-3">
                        <x-px.input
                            name="demo_error"
                            label="Username"
                            value="123"
                            error="Username minimal 3 huruf tanpa spasi."
                            required
                        />
                        <x-px.select
                            name="demo_select_error"
                            label="Kategori"
                            placeholder="Pilih kategori..."
                            :options="['kuliah' => 'Kuliah', 'belajar' => 'Belajar']"
                            error="Pilih salah satu kategori."
                        />
                    </div>
                </x-px.card>
            </div>
        </div>

        {{-- 7. Dialog RPG --}}
        <x-px.card title="Kotak Dialog RPG">
            <div class="d-flex flex-column gap-4">
                <x-px.dialog name="Wabul" mood="happy" :type="true" :showNext="true">
                    Halo! Ini contoh kotak dialog RPG dengan efek mengetik. Ketuk kotak ini untuk langsung menampilkan seluruh teks.
                </x-px.dialog>

                <x-px.dialog name="Wabul" mood="excited">
                    Riwayat dialog lama tampil langsung tanpa efek ketik, sesuai aturan prefers-reduced-motion.
                </x-px.dialog>
            </div>
        </x-px.card>

        {{-- 8. Modal & Toast --}}
        <div class="row g-4">
            <div class="col-12 col-md-6">
                <x-px.card title="Modal Konfirmasi">
                    <p class="m-0 mb-3">Klik tombol di bawah untuk menguji modal konfirmasi (tekan Esc untuk menutup).</p>
                    <x-px.button id="btn-demo-modal" variant="danger" icon="trash" data-px-modal-open="demo-delete-modal">
                        Buka Modal Hapus
                    </x-px.button>
                </x-px.card>
            </div>

            <div class="col-12 col-md-6">
                <x-px.card title="Toast (Pratinjau)">
                    <div class="d-flex flex-column gap-2">
                        <x-px.toast :duration="0">Tugas disimpan</x-px.toast>
                        <x-px.toast variant="danger" :duration="0">Gagal menyimpan. Cek koneksi lalu coba lagi.</x-px.toast>
                        <x-px.toast variant="info" :duration="0">Sesi fokus dimulai.</x-px.toast>
                    </div>
                </x-px.card>
            </div>
        </div>
    </div>

    <x-px.modal id="demo-delete-modal" title="Hapus tugas ini?">
        <p class="m-0">Hapus tugas ini? Tugas yang dihapus tidak bisa dikembalikan.</p>

        <x-slot:footer>
            <x-px.button variant="ghost" data-px-modal-close data-px-modal-focus>Batal</x-px.button>
            <x-px.button variant="danger" icon="trash" data-px-modal-close>Hapus tugas</x-px.button>
        </x-slot:footer>
    </x-px.modal>
</x-layouts.app>
