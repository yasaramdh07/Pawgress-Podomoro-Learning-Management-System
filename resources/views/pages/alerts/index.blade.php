<x-layouts.app title="Alert Pasangan">
    <div class="d-flex flex-column gap-4">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="px-chips" role="navigation" aria-label="Tab riwayat alert">
                <x-px.chip
                    :href="route('alerts.index', ['tab' => 'received'])"
                    :active="$tab === 'received'"
                    icon="bell"
                >
                    Diterima
                </x-px.chip>
                <x-px.chip
                    :href="route('alerts.index', ['tab' => 'sent'])"
                    :active="$tab === 'sent'"
                    icon="reply"
                >
                    Terkirim
                </x-px.chip>
            </div>

            @if ($partner)
                <x-px.button
                    id="btn-open-send-alert-page"
                    type="button"
                    variant="lav"
                    icon="bell"
                    data-px-modal-open="send-alert-modal"
                >
                    Kirim alert
                </x-px.button>
            @endif
        </div>

        <x-px.card :title="$tab === 'sent' ? 'Alert Terkirim' : 'Alert Diterima'">
            @if ($alerts->isEmpty())
                <div class="px-empty py-3">
                    <x-px.wabul mood="happy" :size="96" />
                    <p class="px-prose m-0">Belum ada alert.</p>
                </div>
            @else
                <ul class="px-dash-list">
                    @foreach ($alerts as $alert)
                        @php
                            $isSentTab = $tab === 'sent';
                            $peer = $isSentTab ? $alert->receiver : $alert->sender;
                            $isRemind = $alert->alert_type === \App\Models\Message::ALERT_REMIND;
                            $canShowTask = $alert->task && ! $alert->task->is_private;
                        @endphp
                        <li class="px-dash-row py-3">
                            <div class="d-flex flex-column gap-1 flex-grow-1" style="min-width: 0;">
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <x-px.badge :variant="$isRemind ? 'urgent' : 'new'" :icon="$isRemind ? 'alert' : 'star'">
                                        {{ $alert->alertTypeLabel() }}
                                    </x-px.badge>

                                    <strong>
                                        {{ $isSentTab ? 'Untuk ' . ($peer?->name ?? 'Pasangan') : ($peer?->name ?? 'Pasangan') }}
                                    </strong>

                                    <span class="px-caption">
                                        {{ jkt($alert->created_at)->locale('id')->translatedFormat('j M Y, H:i') }} WIB
                                    </span>
                                </div>

                                <p class="px-prose m-0">{{ $alert->body }}</p>

                                @if ($canShowTask)
                                    <div>
                                        <a href="{{ route('tasks.show', $alert->task) }}" class="px-row-link">
                                            Tugas: {{ $alert->task->title }}
                                        </a>
                                    </div>
                                @endif
                            </div>

                            <div class="d-flex flex-wrap align-items-center gap-2 flex-shrink-0">
                                @if ($alert->reply_code !== null)
                                    <x-px.badge variant="done" icon="reply">
                                        {{ $alert->alertStatusLabel() }}
                                    </x-px.badge>
                                @elseif ($alert->shown_at !== null)
                                    <x-px.badge variant="info" icon="eye">
                                        Dilihat
                                    </x-px.badge>
                                @else
                                    <x-px.badge variant="private" icon="clock">
                                        Terkirim
                                    </x-px.badge>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-px.card>
    </div>

    @include('partials.send-alert-modal')
</x-layouts.app>
