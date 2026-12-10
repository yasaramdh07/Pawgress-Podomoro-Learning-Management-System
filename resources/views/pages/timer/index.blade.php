@php
    $isBreak = $activeSession && in_array($activeSession->phase, [\App\Models\FocusSession::PHASE_BREAK, \App\Models\FocusSession::PHASE_LONG_BREAK], true);

    $wabulMood = 'happy';
    if ($activeSession) {
        $wabulMood = $isBreak ? 'sleepy' : 'focus';
    } elseif ($summarySession) {
        $wabulMood = $summarySession->status === \App\Models\FocusSession::STATUS_COMPLETED ? 'excited' : 'happy';
    }

    $displayMinutes = 25;
    $displaySeconds = 0;
    $progressPercent = 100;

    if ($activeSession) {
        if ($activeSession->isPaused()) {
            $remSec = max(0, (int) $activeSession->paused_remaining_sec);
        } elseif ($activeSession->phase_ends_at) {
            $remSec = max(0, $activeSession->phase_ends_at->getTimestamp() - now()->getTimestamp());
        } else {
            $remSec = 0;
        }
        $displayMinutes = (int) floor($remSec / 60);
        $displaySeconds = $remSec % 60;
        $totalSec = max(1, $activeSession->phaseDurationSeconds());
        $progressPercent = (int) max(0, min(100, round(($remSec / $totalSec) * 100)));
    }

    $mmStr = str_pad((string) $displayMinutes, 2, '0', STR_PAD_LEFT);
    $ssStr = str_pad((string) $displaySeconds, 2, '0', STR_PAD_LEFT);
    $d0 = substr($mmStr, 0, -1) ?: '0';
    $d1 = substr($mmStr, -1);
    $d2 = substr($ssStr, 0, 1);
    $d3 = substr($ssStr, 1, 1);
@endphp

<x-layouts.app title="Timer Fokus">
    <div
        class="d-flex flex-column gap-4"
        data-px-timer-screen
        data-px-initial-state="{{ json_encode($timerState) }}"
    >
        @if ($errors->any())
            <x-px.toast variant="danger" :duration="0">{{ $errors->first() }}</x-px.toast>
        @endif

        @if ($summarySession)
            {{-- Layar ringkasan akhir sesi --}}
            <section class="px-timer-console">
                <div class="px-timer-scanlines" aria-hidden="true"></div>
                <div class="px-timer-console__inner text-center">
                    <div class="px-timer-console__stage">
                        <div class="px-timer-console__mascot">
                            <x-px.wabul :mood="$wabulMood" :size="160" :float="true" />
                        </div>

                        <div class="px-timer-console__readout">
                            <h2 class="px-page-title">
                                {{ $summarySession->status === \App\Models\FocusSession::STATUS_COMPLETED ? 'Sesi selesai' : 'Sesi dihentikan' }}
                            </h2>

                            <p class="px-prose m-0">
                                {{ $summarySession->actualFocusMinutes() }} menit fokus tercatat ·
                                +{{ $summarySession->xp_earned }} XP sementara.
                            </p>

                            @if ($summarySession->task)
                                <p class="px-caption m-0">
                                    Tugas: {{ $summarySession->task->title }}
                                </p>
                            @endif

                            @if (filled($summarySession->subject))
                                <div class="d-flex justify-content-center">
                                    <span class="px-subject-chip" data-px-summary-subject>
                                        <x-px.icon name="book" :size="16" />
                                        <span>{{ $summarySession->subject }}</span>
                                    </span>
                                </div>
                            @endif

                            <div class="d-flex flex-wrap justify-content-center gap-3 pt-2">
                                <x-px.button :href="route('notes.create', ['session_id' => $summarySession->id])" variant="lav" icon="note">
                                    Tulis catatan
                                </x-px.button>
                                <x-px.button :href="route('timer.index')" icon="play">
                                    Sesi lagi
                                </x-px.button>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        @else
            {{-- Layar konsol timer utama --}}
            <section class="px-timer-console {{ $isBreak ? 'px-timer-console--break' : '' }}">
                <div class="px-timer-scanlines" aria-hidden="true"></div>

                <div class="px-timer-console__inner">
                    <div class="px-timer-console__top">
                        <div class="d-flex align-items-center gap-2">
                            <x-px.badge :variant="$isBreak ? 'done' : 'new'" :icon="$isBreak ? 'heart' : 'flame'">
                                {{ $activeSession ? $activeSession->phaseLabel() : 'Siap fokus' }}
                            </x-px.badge>

                            @if ($activeSession && $activeSession->isPaused())
                                <x-px.badge variant="info" icon="clock">Dijeda</x-px.badge>
                            @endif
                        </div>

                        @if ($activeSession)
                            <div class="px-timer-cycles" aria-label="Siklus {{ $activeSession->cycles_done }} dari {{ $activeSession->cycles_target }}">
                                @for ($i = 1; $i <= $activeSession->cycles_target; $i++)
                                    <span class="px-timer-heart {{ $i <= $activeSession->cycles_done ? 'is-filled' : '' }}">
                                        <x-px.icon name="heart" :size="16" />
                                    </span>
                                @endfor
                            </div>
                        @endif
                    </div>

                    <div class="px-timer-console__stage">
                        <div class="px-timer-console__mascot">
                            <x-px.wabul :mood="$wabulMood" :size="160" :float="true" />

                            @if ($isBreak)
                                <p class="px-caption m-0">Jeda, minum dulu.</p>
                                <div class="mt-2">
                                    <x-px.button :href="route('game.index')" variant="lav" icon="gamepad">
                                        Main bentar
                                    </x-px.button>
                                </div>
                            @endif
                        </div>

                        <div class="px-timer-console__readout">
                            <div class="px-timer-digits" data-px-timer-digits aria-hidden="true">
                                <span class="px-timer-digit" data-px-digit>{{ $d0 }}</span>
                                <span class="px-timer-digit" data-px-digit>{{ $d1 }}</span>
                                <span class="px-timer-sep">:</span>
                                <span class="px-timer-digit" data-px-digit>{{ $d2 }}</span>
                                <span class="px-timer-digit" data-px-digit>{{ $d3 }}</span>
                            </div>

                            <div class="visually-hidden" aria-live="polite" data-px-timer-announce></div>

                            <div class="w-100" style="max-width: 480px;">
                                <x-px.progress
                                    :value="$progressPercent"
                                    :variant="$isBreak ? 'mint' : 'pink'"
                                    label="Sisa waktu fase"
                                    data-px-timer-progress
                                />
                            </div>

                            @if ($activeSession)
                                @if ($activeSession->task || filled($activeSession->subject))
                                    <div class="d-flex flex-wrap align-items-center justify-content-center gap-2">
                                        @if ($activeSession->task)
                                            <span class="px-caption">
                                                Mengerjakan: <strong>{{ $activeSession->task->title }}</strong>
                                            </span>
                                        @endif
                                        @if (filled($activeSession->subject))
                                            <span class="px-subject-chip" data-px-active-subject>
                                                <x-px.icon name="book" :size="16" />
                                                <span>{{ $activeSession->subject }}</span>
                                            </span>
                                        @endif
                                    </div>
                                @endif

                                <div class="px-actions-split justify-content-center pt-1" style="max-width: 480px;">
                                    @if ($activeSession->isPaused())
                                        <form method="POST" action="{{ route('timer.resume') }}">
                                            @csrf
                                            <x-px.button type="submit" icon="play">Lanjut</x-px.button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('timer.pause') }}">
                                            @csrf
                                            <x-px.button type="submit" icon="clock">Jeda</x-px.button>
                                        </form>
                                    @endif

                                    <form method="POST" action="{{ route('timer.skip') }}">
                                        @csrf
                                        <x-px.button type="submit" variant="ghost">Lewati fase</x-px.button>
                                    </form>

                                    <form method="POST" action="{{ route('timer.stop') }}" class="px-action-danger">
                                        @csrf
                                        <x-px.button type="submit" variant="danger">Berhenti</x-px.button>
                                    </form>
                                </div>

                                <button type="button" class="px-btn px-btn--ghost" data-px-notify-btn hidden>
                                    Aktifkan notifikasi
                                </button>
                            @endif
                        </div>
                    </div>
                </div>
            </section>

            @if (! $activeSession)
                {{-- Preset & form mulai hanya tampil sebelum mulai --}}
                <x-px.card title="Atur Sesi Fokus">
                    <form method="POST" action="{{ route('timer.start') }}" class="d-flex flex-column gap-4" data-px-timer-start-form>
                        @csrf

                        <div>
                            <div class="px-label mb-2">Preset durasi</div>
                            <div class="px-chips">
                                <x-px.chip :active="old('planned_focus_min', 25) == 25 && old('planned_break_min', 5) == 5" data-px-preset="25/5">
                                    25 / 5
                                </x-px.chip>
                                <x-px.chip :active="old('planned_focus_min') == 50 && old('planned_break_min') == 10" data-px-preset="50/10">
                                    50 / 10
                                </x-px.chip>
                                <x-px.chip data-px-preset="custom">
                                    Atur kustom
                                </x-px.chip>
                            </div>
                        </div>

                        <div class="row g-3" data-px-custom-panel @if (! $errors->hasAny(['planned_focus_min', 'planned_break_min', 'long_break_min', 'cycles_target'])) hidden @endif>
                            <div class="col-6 col-md-3">
                                <x-px.input
                                    name="planned_focus_min"
                                    type="number"
                                    min="5"
                                    max="120"
                                    label="Fokus (menit)"
                                    :value="old('planned_focus_min', 25)"
                                    required
                                />
                            </div>
                            <div class="col-6 col-md-3">
                                <x-px.input
                                    name="planned_break_min"
                                    type="number"
                                    min="1"
                                    max="30"
                                    label="Jeda (menit)"
                                    :value="old('planned_break_min', 5)"
                                    required
                                />
                            </div>
                            <div class="col-6 col-md-3">
                                <x-px.input
                                    name="long_break_min"
                                    type="number"
                                    min="1"
                                    max="60"
                                    label="Jeda panjang"
                                    :value="old('long_break_min', 15)"
                                />
                            </div>
                            <div class="col-6 col-md-3">
                                <x-px.input
                                    name="cycles_target"
                                    type="number"
                                    min="1"
                                    max="8"
                                    label="Target siklus"
                                    :value="old('cycles_target', 4)"
                                />
                            </div>
                        </div>

                        <div class="row g-3">
                            <div class="col-12 col-md-6">
                                <x-px.select
                                    name="task_id"
                                    label="Tugas (opsional)"
                                    placeholder="Tanpa tugas khusus"
                                    :options="$tasks->pluck('title', 'id')->all()"
                                />
                            </div>

                            @php
                                $oldSubject = old('subject');
                                $oldCustomSubject = old('custom_subject');
                                $isCustomSubject = ($oldCustomSubject !== null && $oldCustomSubject !== '')
                                    || ($oldSubject !== null && $oldSubject !== '' && ! in_array($oldSubject, $subjects, true));
                                $selectedSubjectOption = $isCustomSubject
                                    ? \App\Services\SubjectService::NEW_OPTION_VALUE
                                    : (string) ($oldSubject ?? '');
                                $customSubjectValue = $oldCustomSubject ?? ($isCustomSubject ? $oldSubject : '');
                            @endphp

                            <div class="col-12 col-md-6">
                                <x-px.select
                                    name="subject"
                                    label="Mapel"
                                    placeholder="Tanpa mata pelajaran"
                                    :options="array_combine($subjects, $subjects)"
                                    :value="$selectedSubjectOption"
                                    :hint="empty($subjects) ? 'Mata pelajaran muncul di sini setelah kamu membuat catatan.' : null"
                                    :error="! $isCustomSubject ? $errors->first('subject') : null"
                                    data-px-subject-select
                                >
                                    <option value="{{ \App\Services\SubjectService::NEW_OPTION_VALUE }}" @selected($isCustomSubject)>
                                        Tambah mata pelajaran baru...
                                    </option>
                                </x-px.select>

                                <div class="mt-2" data-px-subject-custom-wrap @if (! $isCustomSubject) hidden @endif>
                                    <x-px.input
                                        name="custom_subject"
                                        label="Mata pelajaran baru"
                                        placeholder="Contoh: Algoritma"
                                        maxlength="60"
                                        :value="$customSubjectValue"
                                        :error="$isCustomSubject ? $errors->first('subject') : null"
                                        :disabled="! $isCustomSubject"
                                        data-px-subject-custom-input
                                    />
                                </div>
                            </div>
                        </div>

                        <div>
                            <x-px.button type="submit" icon="play">Mulai fokus</x-px.button>
                        </div>
                    </form>
                </x-px.card>
            @endif
        @endif

        {{-- Riwayat sesi --}}
        <x-px.card title="Riwayat Sesi">
            @if ($history->isEmpty())
                <p class="px-caption m-0">Belum ada sesi fokus yang tercatat.</p>
            @else
                <ul class="px-dash-list">
                    @foreach ($history as $item)
                        <li class="px-dash-row">
                            <div class="d-flex flex-column gap-1 flex-grow-1" style="min-width: 0;">
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <strong>{{ $item->task?->title ?? ($item->subject ?: 'Sesi fokus') }}</strong>
                                    @if (filled($item->subject))
                                        <span class="px-subject-chip">
                                            <x-px.icon name="book" :size="16" />
                                            <span>{{ $item->subject }}</span>
                                        </span>
                                    @endif
                                </div>
                                <span class="px-caption">
                                    {{ jkt($item->started_at)->locale('id')->translatedFormat('j M Y, H:i') }} WIB ·
                                    {{ $item->actualFocusMinutes() }}m fokus ·
                                    +{{ $item->xp_earned }} XP
                                </span>
                            </div>

                            <x-px.badge :variant="$item->status === \App\Models\FocusSession::STATUS_COMPLETED ? 'done' : 'info'">
                                {{ $item->statusLabel() }}
                            </x-px.badge>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-px.card>
    </div>
</x-layouts.app>
