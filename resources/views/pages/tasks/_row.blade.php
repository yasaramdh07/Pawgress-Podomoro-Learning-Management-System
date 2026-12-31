@php
    $isOwner = $task->user_id === $user->id;
    $isDone = $task->isDone();
    $activeGroup = 'no_deadline';
    if ($task->deadline !== null) {
        $d = jkt($task->deadline)->toDateString();
        $t = jkt_today()->toDateString();
        $activeGroup = $d < $t ? 'overdue' : ($d === $t ? 'today' : 'upcoming');
    }
@endphp

<li
    id="task-{{ $task->id }}"
    class="px-task-row {{ $isDone ? 'is-done' : '' }} {{ ! $isOwner ? 'px-task-row--partner' : '' }}"
    data-px-task-row
    data-px-active-group="{{ $activeGroup }}"
>
    <div class="px-task-row__main">
        @if ($isOwner)
            <button
                type="button"
                class="px-task-check"
                data-px-task-toggle
                data-px-toggle-url="{{ route('tasks.toggle', $task) }}"
                aria-pressed="{{ $isDone ? 'true' : 'false' }}"
                aria-label="{{ $isDone ? 'Tandai belum selesai' : 'Tandai selesai' }}"
            >
                <span data-px-task-check-icon @if (! $isDone) hidden @endif>
                    <x-px.icon name="check" :size="16" />
                </span>
            </button>
        @else
            <span class="px-task-check px-task-check--readonly" aria-hidden="true">
                @if ($isDone)
                    <x-px.icon name="check" :size="16" />
                @endif
            </span>
        @endif

        <div class="px-task-row__info">
            <a href="{{ route('tasks.show', $task) }}" class="px-task-row__title px-row-link">
                {{ $task->title }}
            </a>

            <div class="px-task-row__meta">
                <x-px.badge :variant="$task->priorityBadgeVariant()">
                    {{ $task->priorityLabel() }}
                </x-px.badge>

                @if ($task->is_private)
                    <x-px.badge variant="private">Privat</x-px.badge>
                @endif

                @if ($task->deadline)
                    <span class="px-caption">
                        {{ jkt($task->deadline)->locale('id')->translatedFormat('j M Y, H:i') }} WIB
                    </span>
                @endif

                @if (! $isOwner)
                    <span class="px-caption">Milik {{ $task->user->name }}</span>
                @endif
            </div>
        </div>
    </div>

    @if ($isOwner)
        <div class="px-task-row__actions px-actions-split">
            <x-px.button :href="route('tasks.edit', $task)" variant="ghost">
                Edit
            </x-px.button>
            <x-px.button
                id="btn-delete-task-{{ $task->id }}"
                variant="danger"
                icon="trash"
                class="px-action-danger"
                data-px-modal-open="delete-task-{{ $task->id }}"
                aria-label="Hapus {{ $task->title }}"
            >
                Hapus
            </x-px.button>
        </div>

        <x-px.modal id="delete-task-{{ $task->id }}" title="Hapus tugas ini?">
            <p class="m-0">Hapus tugas ini? Tugas yang dihapus tidak bisa dikembalikan.</p>

            <x-slot:footer>
                <x-px.button variant="ghost" data-px-modal-close data-px-modal-focus>Batal</x-px.button>
                <form method="POST" action="{{ route('tasks.destroy', $task) }}">
                    @csrf
                    @method('DELETE')
                    <x-px.button type="submit" variant="danger" icon="trash">Hapus tugas</x-px.button>
                </form>
            </x-slot:footer>
        </x-px.modal>
    @endif
</li>
