@php
    $cardSuffix = '';
    if (! empty($day['relative_label'])) {
        $cardSuffix = ' (' . $day['relative_label'] . ')';
    } elseif (! empty($day['is_today'])) {
        $cardSuffix = ' (Hari ini)';
    }
@endphp

<x-px.card :title="$day['label'] . $cardSuffix">
    @if (empty($day['items']))
        <p class="px-caption m-0">Tidak ada jadwal atau deadline.</p>
    @else
        <ul class="px-agenda-list">
            @foreach ($day['items'] as $item)
                <li class="px-agenda-item {{ ! empty($item['is_shared']) ? 'px-agenda-item--shared' : ($item['is_partner'] ? 'px-agenda-item--partner' : '') }} {{ $item['is_overlapping'] ? 'px-agenda-item--overlap' : '' }}">
                    <div class="d-flex flex-wrap align-items-start justify-content-between gap-3">
                        <div class="d-flex flex-column gap-1 flex-grow-1" style="min-width: 0;">
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <span class="px-caption">{{ $item['time_label'] }}</span>

                                <x-px.badge :variant="$item['source'] === 'task' ? 'new' : 'info'">
                                    {{ $item['source_label'] }}
                                </x-px.badge>

                                @if (! empty($item['is_shared']))
                                    <x-px.shared-badge :avatars="$item['shared_avatars'] ?? []" />
                                @endif

                                @if (! empty($item['is_savings']))
                                    <x-px.badge variant="new" icon="coin">Celengan</x-px.badge>
                                @endif

                                @if ($item['is_overlapping'])
                                    <x-px.badge variant="urgent" icon="alert">
                                        Tumpang tindih
                                    </x-px.badge>
                                @endif

                                @if ($item['is_private'])
                                    <x-px.badge variant="private">Privat</x-px.badge>
                                @endif
                            </div>

                            @if ($item['url'])
                                <a href="{{ $item['url'] }}" class="px-row-link">
                                    <strong>{{ $item['title'] }}</strong>
                                </a>
                            @else
                                <strong>{{ $item['title'] }}</strong>
                            @endif

                            @if (! empty($item['notes']))
                                <p class="px-caption m-0">{{ $item['notes'] }}</p>
                            @endif

                            @if ($item['is_partner'] && empty($item['is_shared']))
                                <span class="px-partner-pill">
                                    <img src="{{ $item['owner_avatar'] }}" alt="{{ $item['owner_name'] }}" width="20" height="20">
                                    <span>{{ $item['owner_name'] }}</span>
                                </span>
                            @endif
                        </div>

                        @if ($item['source'] === 'event' && ($item['can_edit'] ?? ! $item['is_partner']))
                            <div class="px-actions-split flex-shrink-0">
                                <x-px.button :href="$item['url']" variant="ghost">
                                    Edit
                                </x-px.button>
                                <x-px.button
                                    id="btn-del-event-{{ $item['id'] }}"
                                    variant="danger"
                                    icon="trash"
                                    class="px-action-danger"
                                    data-px-modal-open="del-event-{{ $item['id'] }}"
                                    aria-label="Hapus {{ $item['title'] }}"
                                >
                                    Hapus
                                </x-px.button>
                            </div>

                            <x-px.modal id="del-event-{{ $item['id'] }}" title="Hapus agenda ini?">
                                @if (! empty($item['is_savings']))
                                    <p class="m-0">Hapus agenda ini? Agenda juga akan hilang dari agenda pasangan, tetapi target di Celengan tidak ikut terhapus.</p>
                                @elseif (! empty($item['is_shared']))
                                    <p class="m-0">Hapus agenda ini? Agenda juga akan hilang dari agenda pasangan.</p>
                                @else
                                    <p class="m-0">Hapus agenda "{{ $item['title'] }}"?</p>
                                @endif
                                <x-slot:footer>
                                    <x-px.button variant="ghost" data-px-modal-close data-px-modal-focus>Batal</x-px.button>
                                    <form method="POST" action="{{ $item['delete_url'] }}">
                                        @csrf
                                        @method('DELETE')
                                        <x-px.button type="submit" variant="danger" icon="trash">Hapus agenda</x-px.button>
                                    </form>
                                </x-slot:footer>
                            </x-px.modal>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</x-px.card>
