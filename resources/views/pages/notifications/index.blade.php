<x-layouts.app title="Notifikasi">
    <div
        class="d-flex flex-column gap-4"
        data-px-push-settings
        data-vapid-public-key="{{ $vapidPublicKey }}"
        data-subscribe-url="{{ route('push.subscriptions.store') }}"
        data-test-url="{{ route('push.test') }}"
        data-settings-url="{{ route('notifications.settings.update') }}"
        data-devices="{{ json_encode($deviceMap) }}"
    >
        <div>
            <x-px.button :href="route('profile.index')" variant="ghost" icon="arrow-left">
                Profil
            </x-px.button>
        </div>

        {{-- Status perangkat ini --}}
        <x-px.card title="Perangkat ini">
            <div class="d-flex flex-column gap-3">
                <div>
                    <x-px.status-chip status="inactive" />
                </div>

                @if ($vapidPublicKey === '')
                    <div class="px-push-hint-box" role="note">
                        <x-px.icon name="info" :size="16" class="flex-shrink-0" />
                        <span>Kunci VAPID belum diisi di server, sehingga aktivasi push belum tersedia saat ini.</span>
                    </div>
                @endif

                <div
                    class="px-push-feedback"
                    role="status"
                    aria-live="polite"
                    data-px-push-feedback
                    hidden
                ></div>

                {{-- Aksi saat belum diaktifkan --}}
                <div data-px-push-actions="inactive" class="d-flex flex-wrap gap-2">
                    <x-px.button
                        id="btn-push-enable"
                        type="button"
                        icon="bell"
                        data-px-push-open-explain
                        :disabled="$vapidPublicKey === ''"
                    >
                        Aktifkan notifikasi
                    </x-px.button>
                </div>

                {{-- Aksi saat sudah aktif di perangkat ini --}}
                <div data-px-push-actions="active" class="px-actions-split" hidden>
                    <x-px.button type="button" icon="bell" data-px-push-test>
                        Kirim notifikasi uji
                    </x-px.button>
                    <x-px.button type="button" variant="ghost" icon="bell-off" data-px-push-disable>
                        Nonaktifkan
                    </x-px.button>
                </div>

                {{-- Petunjuk saat izin diblokir di browser --}}
                <div data-px-push-actions="blocked" class="d-flex flex-column gap-2" hidden>
                    <p class="px-prose m-0">
                        Notifikasi diblokir di browser. Buka pengaturan situs untuk mengizinkannya.
                    </p>
                    <div class="px-push-unblock-steps">
                        <div>
                            <strong>Android / Chrome / Edge:</strong>
                            <span>Ketuk ikon gembok di bilah alamat &gt; Izin &gt; Notifikasi &gt; Izinkan, lalu muat ulang halaman ini.</span>
                        </div>
                        <div>
                            <strong>iPhone / iPad:</strong>
                            <span>Pengaturan &gt; Notifikasi &gt; Pawgress &gt; Izinkan Notifikasi.</span>
                        </div>
                    </div>
                </div>

                {{-- Petunjuk khusus iPhone/iPad di Safari (belum dipasang ke Layar Utama) --}}
                <div data-px-push-actions="needs_install" class="d-flex flex-column gap-2" hidden>
                    <p class="px-prose m-0">
                        Notifikasi di iPhone hanya jalan setelah Pawgress dipasang ke Layar Utama.
                    </p>
                </div>

                {{-- Browser belum mendukung --}}
                <div data-px-push-actions="unsupported" class="d-flex flex-column gap-2" hidden>
                    <p class="px-caption m-0">
                        Browser ini belum mendukung notifikasi. Gunakan Chrome/Edge di Android atau laptop, atau Safari iOS 16.4+ yang dipasang ke Layar Utama.
                    </p>
                </div>
            </div>
        </x-px.card>

        {{-- Kartu Pasang Pawgress (tampil bila belum berjalan standalone) --}}
        <x-px.install-card />

        {{-- Form pengaturan per pengguna --}}
        <form
            method="POST"
            action="{{ route('notifications.settings.update') }}"
            class="d-flex flex-column gap-4"
            data-px-settings-form
        >
            @csrf
            @method('PUT')

            <x-px.card title="Jenis notifikasi">
                <div class="d-flex flex-column gap-3">
                    <x-px.switch
                        name="alert"
                        label="Alert pasangan"
                        hint="Semangat atau pengingat langsung dari pasangan."
                        :checked="$setting->alert"
                    />

                    <x-px.switch
                        name="message"
                        label="Pesan baru"
                        hint="Pesan baru di kotak dialog bersama pasangan."
                        :checked="$setting->message"
                    />

                    <div class="d-flex flex-column gap-2">
                        <x-px.switch
                            name="task_deadline"
                            label="Deadline tugas"
                            hint="Pengingat untuk tugas yang punya batas waktu."
                            :checked="$setting->task_deadline"
                            data-px-deadline-master
                        />

                        <div
                            class="px-deadline-suboptions {{ ! $setting->task_deadline ? 'is-dimmed' : '' }}"
                            data-px-deadline-suboptions
                        >
                            <label class="px-check">
                                <input
                                    type="checkbox"
                                    name="deadline_evening"
                                    value="1"
                                    @checked($setting->deadline_evening)
                                >
                                <span>Malam sebelumnya pukul 19.00</span>
                            </label>

                            <label class="px-check">
                                <input
                                    type="checkbox"
                                    name="deadline_2h"
                                    value="1"
                                    @checked($setting->deadline_2h)
                                >
                                <span>2 jam sebelum deadline</span>
                            </label>

                            <label class="px-check">
                                <input
                                    type="checkbox"
                                    name="deadline_morning"
                                    value="1"
                                    @checked($setting->deadline_morning)
                                >
                                <span>Pagi hari-H pukul 07.30</span>
                            </label>
                        </div>
                    </div>

                    <x-px.switch
                        name="timer"
                        label="Timer (jeda habis)"
                        hint="Tanda saat fokus selesai atau jeda habis ketika layar tertutup."
                        :checked="$setting->timer"
                    />

                    <x-px.switch
                        name="agenda"
                        label="Agenda 30 menit sebelum"
                        hint="Pengingat sebelum agenda yang memiliki jam mulai."
                        :checked="$setting->agenda"
                    />
                </div>
            </x-px.card>

            <x-px.card title="Jam tenang">
                <div class="d-flex flex-column gap-3">
                    <x-px.switch
                        name="quiet_enabled"
                        label="Jam tenang"
                        :checked="$setting->quiet_enabled"
                        data-px-quiet-master
                    />

                    <div
                        class="px-quiet-time-grid {{ ! $setting->quiet_enabled ? 'is-dimmed' : '' }}"
                        data-px-quiet-times
                    >
                        <div class="px-field">
                            <label class="px-label" for="px-quiet-start">
                                <x-px.icon name="moon" :size="16" />
                                <span>Mulai</span>
                            </label>
                            <input
                                id="px-quiet-start"
                                type="time"
                                name="quiet_start"
                                value="{{ old('quiet_start', $setting->quiet_start) }}"
                                class="px-input"
                                required
                            >
                            @error('quiet_start')
                                <div class="px-error" role="alert">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="px-field">
                            <label class="px-label" for="px-quiet-end">
                                <span>Selesai</span>
                            </label>
                            <input
                                id="px-quiet-end"
                                type="time"
                                name="quiet_end"
                                value="{{ old('quiet_end', $setting->quiet_end) }}"
                                class="px-input"
                                required
                            >
                            @error('quiet_end')
                                <div class="px-error" role="alert">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <p class="px-caption m-0">
                        Selama jam tenang tidak ada notifikasi. Alert dan pesan menunggu di aplikasi.
                    </p>
                </div>
            </x-px.card>

            <x-px.card title="Layar kunci">
                <div class="d-flex flex-column gap-2">
                    <x-px.switch
                        name="hide_preview"
                        label="Sembunyikan isi di layar kunci"
                        hint="Menampilkan teks umum tanpa judul tugas, isi alert, atau awal pesan."
                        :checked="$setting->hide_preview"
                    />
                    <span class="px-caption">
                        Data Celengan, nominal rupiah, dan obrolan Gemini tidak pernah dikirim ke notifikasi.
                    </span>
                </div>
            </x-px.card>

            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                <span class="px-caption" role="status" aria-live="polite" data-px-settings-save-status>
                    Perubahan tersimpan otomatis.
                </span>
                <x-px.button type="submit" variant="lav" icon="check">
                    Simpan pengaturan
                </x-px.button>
            </div>
        </form>

        {{-- Daftar perangkat --}}
        <x-px.card title="Perangkat kamu">
            @if ($subscriptions->isEmpty())
                <div class="px-empty py-3" data-px-devices-empty>
                    <p class="px-prose m-0">Belum ada perangkat yang mengaktifkan notifikasi.</p>
                </div>
            @else
                <ul class="px-device-list m-0" data-px-device-list>
                    @foreach ($subscriptions as $subscription)
                        <x-px.device-row :subscription="$subscription" />
                    @endforeach
                </ul>
            @endif
        </x-px.card>

        {{-- Catatan keterbatasan jujur & status pemeriksa pengingat (cron) --}}
        <x-px.card title="Catatan">
            <div class="d-flex flex-column gap-3">
                @if (! empty($cronStatus))
                    <div class="px-push-hint-box" role="status">
                        <x-px.icon name="clock" :size="16" class="flex-shrink-0" />
                        <div class="d-flex flex-column gap-1 min-w-0">
                            <span>{{ $cronStatus['label'] }}</span>
                            @if (! empty($cronStatus['is_stale']) && ! empty($cronStatus['warning']))
                                <strong style="color: var(--coral);">{{ $cronStatus['warning'] }}</strong>
                            @endif
                        </div>
                    </div>
                @endif

                <ul class="px-notes-bullet m-0 ps-3 d-flex flex-column gap-2">
                    <li><strong>iPhone / iPad:</strong> Notifikasi hanya berjalan di iOS 16.4 ke atas setelah Pawgress dipasang ke Layar Utama lewat Safari.</li>
                    <li><strong>Ketepatan waktu:</strong> Pengingat dikirim dalam hitungan menit, bukan detik.</li>
                    <li><strong>Kondisi perangkat:</strong> Pengiriman tidak dijamin bila perangkat mati atau offline terlalu lama, dan mode hemat daya HP dapat menunda notifikasi.</li>
                </ul>
            </div>
        </x-px.card>
    </div>

    @include('partials.push-permission-modal')
</x-layouts.app>
