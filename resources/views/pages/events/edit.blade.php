<x-layouts.app title="Ubah Agenda">
    <div class="d-flex flex-column gap-4">
        <div>
            <x-px.button :href="route('schedules.index', ['tab' => 'agenda'])" variant="ghost">
                Kembali ke agenda
            </x-px.button>
        </div>

        <x-px.card title="Ubah Agenda">
            <form method="POST" action="{{ route('events.update', $event) }}" class="d-flex flex-column gap-3">
                @csrf
                @method('PATCH')

                <x-px.input
                    name="title"
                    label="Judul agenda"
                    :value="$event->title"
                    required
                />

                <div class="row g-3">
                    <div class="col-12 col-md-4">
                        <x-px.input
                            name="date"
                            type="date"
                            label="Tanggal (WIB)"
                            :value="$event->date->format('Y-m-d')"
                            required
                        />
                    </div>

                    <div class="col-12 col-sm-6 col-md-4">
                        <x-px.input
                            name="start_time"
                            type="time"
                            label="Mulai (opsional)"
                            :value="$event->start_time"
                        />
                    </div>

                    <div class="col-12 col-sm-6 col-md-4">
                        <x-px.input
                            name="end_time"
                            type="time"
                            label="Selesai (opsional)"
                            :value="$event->end_time"
                        />
                    </div>
                </div>

                <x-px.textarea
                    name="notes"
                    label="Catatan"
                    :value="$event->notes"
                    rows="3"
                />

                <label class="px-check">
                    <input type="checkbox" name="is_private" value="1" @checked(old('is_private', $event->is_private))>
                    <span>Agenda privat (tidak terlihat oleh pasangan)</span>
                </label>

                <div class="d-flex flex-wrap gap-3 pt-2">
                    <x-px.button type="submit" icon="check">Simpan agenda</x-px.button>
                    <x-px.button :href="route('schedules.index', ['tab' => 'agenda'])" variant="ghost">Batal</x-px.button>
                </div>
            </form>
        </x-px.card>
    </div>
</x-layouts.app>
