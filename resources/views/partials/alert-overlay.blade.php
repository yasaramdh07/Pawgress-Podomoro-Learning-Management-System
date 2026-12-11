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

        <div class="px-alert-card__scroll">
            <div class="px-alert-top-meta">
                <span class="px-badge px-badge--new" data-px-alert-type-badge>Semangat</span>
                <span class="px-alert-counter px-caption" data-px-alert-counter hidden>1 dari 1</span>
            </div>

            <div class="px-alert-visual">
                <div class="px-alert-wabul" data-px-alert-wabul="encourage">
                    <x-px.wabul mood="excited" :size="84" :float="true" label="Wabul menyemangati" />
                </div>
                <div class="px-alert-wabul" data-px-alert-wabul="remind" hidden>
                    <x-px.wabul mood="focus" :size="84" label="Wabul mengingatkan" />
                </div>

                <div class="px-alert-avatar-chip" data-px-alert-avatar-wrap hidden>
                    <img src="/assets/brand/logo-icon.svg" alt="" width="28" height="28" data-px-alert-avatar>
                </div>
            </div>

            <div class="px-alert-bubble" data-px-alert-tap-skip>
                <p class="px-dialog__text m-0" id="px-alert-body" data-px-alert-text></p>
                <span class="px-dialog__next px-alert-bubble__next" data-px-alert-next aria-hidden="true">
                    <x-px.icon name="play" :size="16" />
                </span>
            </div>

            <div class="px-alert-task" data-px-alert-task-box hidden>
                <div class="px-alert-task__info">
                    <span class="px-caption">Tugas terkait</span>
                    <strong class="px-prose" data-px-alert-task-title></strong>
                    <span class="px-caption" data-px-alert-task-deadline hidden></span>
                </div>
                <a href="#" class="px-btn px-btn--lav px-alert-task__btn" data-px-alert-task-link>Lihat tugas</a>
            </div>

            <div class="px-alert-actions" data-px-alert-actions hidden>
                <div class="px-alert-replies-grid" data-px-alert-replies></div>
                <button type="button" class="px-btn w-100" data-px-alert-dismiss>Oke, siap!</button>
            </div>
        </div>

        <div class="visually-hidden" aria-live="polite" data-px-alert-live></div>
    </div>
</div>
