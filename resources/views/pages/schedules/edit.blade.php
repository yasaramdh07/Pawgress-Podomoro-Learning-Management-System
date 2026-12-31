<x-layouts.app title="Ubah Jadwal Rutin">
    <div class="d-flex flex-column gap-4">
        <div>
            <x-px.button :href="route('schedules.index', ['tab' => 'routine'])" variant="ghost" icon="arrow-left">
                Kembali ke jadwal
            </x-px.button>
        </div>

        <x-px.card title="Ubah Jadwal Rutin">
            <form method="POST" action="{{ route('schedules.update', $schedule) }}" class="d-flex flex-column gap-3">
                @csrf
                @method('PATCH')

                <x-px.input
                    name="title"
                    label="Judul jadwal"
                    :value="$schedule->title"
                    required
                />

                <div class="row g-3">
                    <div class="col-12 col-sm-6 col-md-3">
                        <x-px.select
                            name="type"
                            label="Jenis"
                            :options="['class' => 'Kuliah', 'teaching' => 'Ngajar', 'study' => 'Belajar', 'other' => 'Lainnya']"
                            :value="$schedule->type"
                            required
                        />
                    </div>

                    <div class="col-12 col-sm-6 col-md-3">
                        <x-px.select
                            name="day_of_week"
                            label="Hari"
                            :options="\App\Models\Schedule::DAYS"
                            :value="$schedule->day_of_week"
                            required
                        />
                    </div>

                    <div class="col-12 col-sm-6 col-md-3">
                        <x-px.input
                            name="start_time"
                            type="time"
                            label="Mulai"
                            :value="$schedule->start_time"
                            required
                        />
                    </div>

                    <div class="col-12 col-sm-6 col-md-3">
                        <x-px.input
                            name="end_time"
                            type="time"
                            label="Selesai"
                            :value="$schedule->end_time"
                            required
                        />
                    </div>
                </div>

                <label class="px-check">
                    <input type="checkbox" name="is_private" value="1" @checked(old('is_private', $schedule->is_private))>
                    <span>Jadwal privat (tidak terlihat oleh pasangan)</span>
                </label>

                <div class="d-flex flex-wrap gap-3 pt-2">
                    <x-px.button type="submit" icon="check">Simpan jadwal</x-px.button>
                    <x-px.button :href="route('schedules.index', ['tab' => 'routine'])" variant="ghost">Batal</x-px.button>
                </div>
            </form>
        </x-px.card>
    </div>
</x-layouts.app>
