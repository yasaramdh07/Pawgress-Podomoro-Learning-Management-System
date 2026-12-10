<x-layouts.app title="Tanya Wabul">
    <div class="d-flex flex-column gap-4">
        {{-- Aksi cepat & kuota harian --}}
        <x-px.card title="Asisten Belajar Wabul">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <x-px.badge variant="info" icon="star">
                        Sisa kuota hari ini: {{ $remainingQuota }} / {{ $dailyLimit }}
                    </x-px.badge>
                    <span class="px-caption">Menggunakan konteks 14 hari terakhir (item privat tidak dikirim).</span>
                </div>

                <div class="px-actions-split">
                    <form method="POST" action="{{ route('ai.weekly-analysis') }}">
                        @csrf
                        <x-px.button
                            type="submit"
                            variant="lav"
                            icon="chart"
                            :disabled="$remainingQuota <= 0"
                        >
                            Analisis mingguan
                        </x-px.button>
                    </form>

                    @if ($messages->isNotEmpty())
                        <x-px.button
                            id="btn-clear-ai-history"
                            type="button"
                            variant="ghost"
                            icon="trash"
                            class="px-action-danger"
                            data-px-modal-open="clear-ai-history"
                        >
                            Hapus riwayat
                        </x-px.button>
                    @endif
                </div>
            </div>
        </x-px.card>

        @if ($messages->isNotEmpty())
            <x-px.modal id="clear-ai-history" title="Hapus riwayat obrolan?">
                <p class="m-0">Semua riwayat obrolanmu dengan Wabul akan dihapus permanen. Tugas, jadwal, sesi, dan catatanmu tetap aman.</p>
                <x-slot:footer>
                    <x-px.button variant="ghost" data-px-modal-close data-px-modal-focus>Batal</x-px.button>
                    <form method="POST" action="{{ route('ai.destroy-history') }}">
                        @csrf
                        @method('DELETE')
                        <x-px.button type="submit" variant="danger" icon="trash">Hapus riwayat</x-px.button>
                    </form>
                </x-slot:footer>
            </x-px.modal>
        @endif

        @if (session('ai_error'))
            <div role="alert">
                <x-px.dialog name="Wabul" mood="sad" :avatarSize="64">
                    {{ session('ai_error') }}
                </x-px.dialog>
            </div>
        @endif

        {{-- Percakapan Tanya Wabul --}}
        <div class="px-msg-thread" data-px-ai-thread>
            @if ($messages->isEmpty())
                <x-px.dialog name="Wabul" mood="happy" :avatarSize="64" :float="true">
                    Halo, {{ $user->name }}! Mau bahas prioritas tugas, minta saran jadwal, atau cek analisis mingguan? Tanya Wabul aja.
                </x-px.dialog>
            @else
                @foreach ($messages as $message)
                    @php
                        $isUser = $message->isFromUser();
                        $isLatestModel = ! $isUser && $loop->last && (bool) session('ai_just_replied');
                    @endphp

                    <div class="px-msg-item {{ $isUser ? 'px-msg-item--self' : 'px-msg-item--partner' }}">
                        @if ($isUser)
                            <x-px.dialog
                                :name="$user->name"
                                :avatar="$user->avatarUrl()"
                            >{{ $message->content }}</x-px.dialog>
                        @else
                            <x-px.dialog
                                name="Wabul"
                                mood="happy"
                                :type="$isLatestModel"
                                :showNext="$isLatestModel"
                            >{{ $message->content }}</x-px.dialog>
                        @endif

                        <div class="px-msg-meta">
                            <span class="px-caption">
                                {{ jkt($message->created_at)->locale('id')->translatedFormat('j M, H:i') }} WIB
                            </span>
                        </div>
                    </div>
                @endforeach
            @endif
        </div>

        {{-- Kolom tanya --}}
        <x-px.card title="Tanya Wabul" class="px-composer">
            <form method="POST" action="{{ route('ai.ask') }}" class="d-flex flex-column gap-3">
                @csrf

                <x-px.textarea
                    name="message"
                    label="Pertanyaan untuk Wabul"
                    placeholder="Contoh: Tugas mana yang sebaiknya aku kerjakan duluan malam ini?"
                    maxlength="1000"
                    rows="3"
                    required
                />

                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                    <span class="px-caption">
                        Jawaban Wabul dibuat oleh AI dan bisa keliru. Item bertanda privat tidak pernah dikirim ke Gemini.
                    </span>

                    <x-px.button type="submit" icon="paw" :disabled="$remainingQuota <= 0">
                        Tanya Wabul
                    </x-px.button>
                </div>
            </form>
        </x-px.card>
    </div>
</x-layouts.app>
