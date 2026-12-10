<div
    id="px-alert-overlay"
    class="px-alert-backdrop"
    data-turbo-temporary
    data-px-alert-overlay
    data-pending-url="{{ route('alerts.pending') }}"
    data-px-alert-queue='@json($pendingAlerts ?? [])'
    role="alertdialog"
    aria-modal="true"
    aria-labelledby="px-alert-title"
    aria-describedby="px-alert-body"
    hidden
>
    <div class="px-alert-card" data-px-alert-card>
        <span class="px-dialog__name" id="px-alert-title" data-px-alert-sender>Alert dari Pasangan</span>

        <span class="px-alert-counter px-caption" data-px-alert-counter hidden>1 dari 1</span>

        <div class="px-alert-visual">
            <div class="px-alert-wabul" data-px-alert-wabul="encourage">
                <x-px.wabul mood="excited" :size="96" label="Wabul menyemangati" />
            </div>
            <div class="px-alert-wabul" data-px-alert-wabul="remind" hidden>
                <x-px.wabul mood="focus" :size="96" label="Wabul mengingatkan" />
            </div>

            <div class="px-dialog__avatar">
                <img src="/assets/brand/logo-icon.svg" alt="" width="48" height="48" data-px-alert-avatar>
            </div>
        </div>

        <div class="px-alert-message-wrap" data-px-alert-tap-skip>
            <p class="px-dialog__text m-0" id="px-alert-body" data-px-alert-text></p>
            <span class="px-dialog__next" data-px-alert-next aria-hidden="true">
                <x-px.icon name="play" :size="16" />
            </span>
        </div>

        <div class="px-alert-task" data-px-alert-task-box hidden>
            <div class="px-caption">Tugas terkait</div>
            <strong class="px-prose" data-px-alert-task-title></strong>
            <span class="px-caption" data-px-alert-task-deadline hidden></span>
            <div class="pt-1">
                <a href="#" class="px-btn px-btn--lav" data-px-alert-task-link>Lihat tugas</a>
            </div>
        </div>

        <div class="px-alert-actions" data-px-alert-actions hidden>
            <div class="px-chips justify-content-center" data-px-alert-replies></div>
            <button type="button" class="px-btn w-100" data-px-alert-dismiss>Oke, siap!</button>
        </div>

        <div class="visually-hidden" aria-live="polite" data-px-alert-live></div>
    </div>
</div>
