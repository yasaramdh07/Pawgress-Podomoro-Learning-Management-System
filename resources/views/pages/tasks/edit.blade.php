@php
    $deadlineValue = $task->deadline ? jkt($task->deadline)->format('Y-m-d\TH:i') : null;
@endphp

<x-layouts.app title="Ubah Tugas">
    <div class="d-flex flex-column gap-4">
        <div>
            <x-px.button :href="route('tasks.index')" variant="ghost" icon="arrow-left">Kembali ke daftar</x-px.button>
        </div>

        <x-px.card title="Ubah Tugas">
            <form method="POST" action="{{ route('tasks.update', $task) }}" class="d-flex flex-column gap-3">
                @csrf
                @method('PATCH')

                <x-px.input
                    name="title"
                    label="Judul tugas"
                    :value="$task->title"
                    required
                />

                <x-px.textarea
                    name="description"
                    label="Deskripsi"
                    :value="$task->description"
                    rows="4"
                />

                <div class="row g-3">
                    <div class="col-12 col-md-4">
                        <x-px.input
                            name="deadline"
                            type="datetime-local"
                            label="Deadline (WIB)"
                            :value="$deadlineValue"
                        />
                    </div>

                    <div class="col-12 col-sm-6 col-md-4">
                        <x-px.select
                            name="priority"
                            label="Prioritas"
                            :options="['low' => 'Rendah', 'medium' => 'Sedang', 'high' => 'Tinggi']"
                            :value="$task->priority"
                            required
                        />
                    </div>

                    <div class="col-12 col-sm-6 col-md-4">
                        <x-px.select
                            name="status"
                            label="Status"
                            :options="['todo' => 'Belum', 'doing' => 'Dikerjakan', 'done' => 'Selesai']"
                            :value="$task->status"
                            required
                        />
                    </div>
                </div>

                <label class="px-check">
                    <input type="checkbox" name="is_private" value="1" @checked(old('is_private', $task->is_private))>
                    <span>Tugas privat (tidak terlihat oleh pasangan)</span>
                </label>

                <div class="d-flex flex-wrap gap-3 pt-2">
                    <x-px.button type="submit" icon="check">Simpan tugas</x-px.button>
                    <x-px.button :href="route('tasks.index')" variant="ghost">Batal</x-px.button>
                </div>
            </form>
        </x-px.card>
    </div>
</x-layouts.app>
