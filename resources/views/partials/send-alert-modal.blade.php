@if ($alertPartner)
    @php
        $selectedAlertType = old('alert_type', \App\Models\Message::ALERT_ENCOURAGE);
        if (! in_array($selectedAlertType, \App\Models\Message::ALERT_TYPES, true)) {
            $selectedAlertType = \App\Models\Message::ALERT_ENCOURAGE;
        }
        $oldAlertBody = (string) old('body', '');
        $oldTaskId = old('task_id');
    @endphp

    <x-px.modal
        id="send-alert-modal"
        title="Kirim alert ke {{ $alertPartner->name }}"
        :open="$errors->alert->any()"
    >
        <form
            id="send-alert-form"
            method="POST"
            action="{{ route('alerts.store') }}"
            class="d-flex flex-column gap-3"
            data-px-send-alert-form
        >
            @csrf

            <input type="hidden" name="alert_type" value="{{ $selectedAlertType }}" data-px-alert-type-input>

            <div class="d-flex flex-column gap-2">
                <span class="px-label">Jenis alert</span>
                <div class="px-alert-type-grid" role="radiogroup" aria-label="Pilih jenis alert">
                    <button
                        type="button"
                        class="px-chip {{ $selectedAlertType === \App\Models\Message::ALERT_ENCOURAGE ? 'is-active' : '' }}"
                        role="radio"
                        aria-checked="{{ $selectedAlertType === \App\Models\Message::ALERT_ENCOURAGE ? 'true' : 'false' }}"
                        data-px-alert-type-btn="{{ \App\Models\Message::ALERT_ENCOURAGE }}"
                        data-px-modal-focus
                    >
                        <x-px.wabul mood="excited" :size="32" />
                        <span>Semangat</span>
                    </button>

                    <button
                        type="button"
                        class="px-chip {{ $selectedAlertType === \App\Models\Message::ALERT_REMIND ? 'is-active' : '' }}"
                        role="radio"
                        aria-checked="{{ $selectedAlertType === \App\Models\Message::ALERT_REMIND ? 'true' : 'false' }}"
                        data-px-alert-type-btn="{{ \App\Models\Message::ALERT_REMIND }}"
                    >
                        <x-px.wabul mood="focus" :size="32" />
                        <span>Ingetin</span>
                    </button>
                </div>
            </div>

            <div class="px-field">
                <label class="px-label" for="px-alert-message-input">
                    <span>Pesan alert</span>
                    <span class="px-caption" aria-hidden="true">*</span>
                </label>
                <textarea
                    id="px-alert-message-input"
                    name="body"
                    rows="3"
                    maxlength="200"
                    class="px-textarea"
                    placeholder="{{ $selectedAlertType === \App\Models\Message::ALERT_REMIND ? 'Contoh: Jangan lupa selesaikan tugas sebelum malam ya!' : 'Contoh: Semangat ya, tinggal dua tugas lagi hari ini!' }}"
                    data-px-alert-body-input
                    @if ($errors->alert->any()) aria-invalid="true" aria-describedby="px-alert-form-error" @endif
                    required
                >{{ $oldAlertBody }}</textarea>
                <div class="d-flex justify-content-between align-items-center gap-2">
                    <span class="px-hint">Tampil sekali saat {{ $alertPartner->name }} membuka atau jeda belajar.</span>
                    <span class="px-caption flex-shrink-0" data-px-alert-counter>{{ mb_strlen($oldAlertBody) }} / 200</span>
                </div>
            </div>

            <div
                class="px-field"
                data-px-alert-task-wrap
                @if ($selectedAlertType !== \App\Models\Message::ALERT_REMIND) hidden @endif
            >
                <label class="px-label" for="px-alert-task-select">Tautkan tugas (opsional)</label>
                @if ($alertLinkableTasks->isEmpty())
                    <p class="px-hint m-0">Pasangan belum punya tugas yang bisa ditautkan.</p>
                @else
                    <select id="px-alert-task-select" name="task_id" class="px-select" data-px-alert-task-select>
                        <option value="">Tanpa tautan tugas</option>
                        @foreach ($alertLinkableTasks as $linkableTask)
                            <option value="{{ $linkableTask->id }}" @selected((string) $oldTaskId === (string) $linkableTask->id)>
                                {{ $linkableTask->title }}
                                @if ($linkableTask->deadline)
                                    ({{ jkt($linkableTask->deadline)->locale('id')->translatedFormat('j M, H:i') }})
                                @endif
                            </option>
                        @endforeach
                    </select>
                @endif
            </div>

            @if ($errors->alert->any())
                <div id="px-alert-form-error" class="px-error" role="alert">
                    <x-px.icon name="alert" :size="16" />
                    <span>{{ $errors->alert->first() }}</span>
                </div>
            @endif
        </form>

        <x-slot:footer>
            <x-px.button type="button" variant="ghost" data-px-modal-close>Batal</x-px.button>
            <x-px.button type="submit" form="send-alert-form" icon="bell">Kirim alert</x-px.button>
        </x-slot:footer>
    </x-px.modal>
@endif
