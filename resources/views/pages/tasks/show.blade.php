<x-layouts.app title="Detail Tugas">
    <div class="d-flex flex-column gap-4">
        <div class="d-flex flex-wrap justify-content-between gap-2">
            <x-px.button :href="route('tasks.index')" variant="ghost" icon="arrow-left">Kembali ke daftar</x-px.button>

            @if ($canEdit)
                <x-px.button :href="route('tasks.edit', $task)" variant="lav">Edit tugas</x-px.button>
            @endif
        </div>

        <x-px.card :title="$task->title">
            <div class="d-flex flex-column gap-3">
                <div class="d-flex flex-wrap gap-2">
                    <x-px.badge :variant="$task->priorityBadgeVariant()">
                        {{ $task->priorityLabel() }}
                    </x-px.badge>

                    <x-px.badge :variant="$task->isDone() ? 'done' : 'info'">
                        {{ $task->statusLabel() }}
                    </x-px.badge>

                    @if ($task->is_private)
                        <x-px.badge variant="private">Privat</x-px.badge>
                    @endif
                </div>

                <div class="px-caption">
                    Pemilik: {{ $task->user->name }}
                    @if ($task->deadline)
                        · Deadline: {{ jkt($task->deadline)->locale('id')->translatedFormat('l, j M Y H:i') }} WIB
                    @endif
                </div>

                @if ($task->description)
                    <p class="px-prose px-note-content m-0">{{ $task->description }}</p>
                @else
                    <p class="px-caption m-0">Tidak ada deskripsi tambahan.</p>
                @endif
            </div>
        </x-px.card>
    </div>
</x-layouts.app>
