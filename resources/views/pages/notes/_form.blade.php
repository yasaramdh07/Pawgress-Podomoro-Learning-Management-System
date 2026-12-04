@php
    $subjectVal = $note?->subject ?? ($prefill['subject'] ?? '');
    $materialVal = $note?->material ?? '';
    $progressVal = $note?->progress_percent ?? 50;
    $contentVal = $note?->content ?? '';
    $isPrivateVal = $note?->is_private ?? false;
    $sessionIdVal = $note?->session_id ?? ($prefill['session_id'] ?? null);
@endphp

<div class="d-flex flex-column gap-3">
    @if ($sessionIdVal)
        <input type="hidden" name="session_id" value="{{ $sessionIdVal }}">
        @if (! empty($prefill))
            <div class="px-note-session-banner">
                <x-px.badge variant="done" icon="clock">{{ $prefill['duration_min'] }} menit fokus</x-px.badge>
                <span>Terhubung ke sesi fokus #{{ $sessionIdVal }} ({{ $prefill['duration_min'] }} menit).</span>
            </div>
        @endif
    @endif

    <div class="row g-3">
        <div class="col-12 col-md-6">
            <x-px.input
                name="subject"
                label="Mata pelajaran / topik"
                placeholder="Contoh: Algoritma"
                maxlength="60"
                :value="$subjectVal"
                list="px-note-subject-list"
                required
            />
            <datalist id="px-note-subject-list">
                @foreach ($suggestions as $suggestion)
                    <option value="{{ $suggestion }}">
                @endforeach
            </datalist>
        </div>

        <div class="col-12 col-md-6">
            <x-px.input
                name="material"
                label="Materi"
                placeholder="Contoh: Bab 4 - Pohon biner"
                :value="$materialVal"
                required
            />
        </div>
    </div>

    <div class="row g-3 align-items-end">
        <div class="col-12 col-sm-6 col-md-4">
            <x-px.input
                name="progress_percent"
                type="number"
                min="0"
                max="100"
                label="Progres materi (%)"
                :value="$progressVal"
                hint="Nilai antara 0 sampai 100."
                required
            />
        </div>

        <div class="col-12 col-sm-6 col-md-8">
            <label class="px-check">
                <input type="checkbox" name="is_private" value="1" @checked(old('is_private', $isPrivateVal))>
                <span>Catatan privat (tidak terlihat oleh pasangan)</span>
            </label>
        </div>
    </div>

    <x-px.textarea
        name="content"
        label="Isi catatan"
        placeholder="Tulis ringkasan materi, rumus penting, atau hal yang masih perlu diulang..."
        :value="$contentVal"
        rows="8"
        required
    />
</div>
