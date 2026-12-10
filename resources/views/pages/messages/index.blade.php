@php
    $hasUnreadIncoming = $messages->contains(
        fn ($m) => ! $m->trashed() && $m->receiver_id === $user->id && $m->read_at === null
    );
@endphp

<x-layouts.app title="Pesan">
    <div
        class="d-flex flex-column gap-4"
        data-px-messages-page
        data-px-mark-read-url="{{ route('messages.read') }}"
        data-px-has-unread="{{ $hasUnreadIncoming ? '1' : '0' }}"
    >
        @if (! $partner)
            <x-px.card>
                <div class="px-empty">
                    <x-px.wabul mood="happy" :size="96" />
                    <p class="px-prose m-0">Belum ada akun pasangan yang terdaftar untuk diajak mengobrol.</p>
                </div>
            </x-px.card>
        @else
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                <span class="px-caption">Percakapan dengan {{ $partner->name }}</span>
                <x-px.button
                    id="btn-send-alert-messages"
                    variant="lav"
                    icon="bell"
                    data-px-modal-open="send-alert-modal"
                >
                    Kirim alert
                </x-px.button>
            </div>

            {{-- Daftar pesan sebagai kotak dialog RPG --}}
            <div class="px-msg-thread" data-px-msg-thread>
                @if ($messages->isEmpty())
                    <x-px.dialog name="Wabul" mood="happy">
                        Belum ada pesan. Kirim sapaan pertama ke {{ $partner->name }}!
                    </x-px.dialog>
                @else
                    @foreach ($messages as $message)
                        @php
                            $isSelf = $message->sender_id === $user->id;
                            $isTrashed = $message->trashed();
                            $isUnreadIncoming = ! $isSelf && ! $isTrashed && $message->read_at === null;
                            $sender = $message->sender;
                            $senderName = $sender?->name ?? ($isSelf ? $user->name : $partner->name);
                            $senderAvatar = $sender?->avatarUrl() ?? '/assets/brand/logo-icon.svg';
                        @endphp

                        <div class="px-msg-item {{ $isSelf ? 'px-msg-item--self' : 'px-msg-item--partner' }}">
                            <x-px.dialog
                                :name="$senderName"
                                :avatar="$senderAvatar"
                                :type="$isUnreadIncoming"
                                :showNext="$isUnreadIncoming"
                            >{{ $isTrashed ? 'Pesan dihapus' : $message->body }}</x-px.dialog>

                            <div class="px-msg-meta">
                                <span class="px-caption">
                                    {{ jkt($message->created_at)->locale('id')->translatedFormat('j M, H:i') }} WIB
                                </span>

                                @if ($isSelf && ! $isTrashed)
                                    <span class="px-caption">
                                        · {{ $message->isRead() ? 'Dibaca' : 'Terkirim' }}
                                    </span>

                                    <button
                                        id="btn-del-msg-{{ $message->id }}"
                                        type="button"
                                        class="px-msg-del"
                                        data-px-modal-open="del-msg-{{ $message->id }}"
                                    >
                                        Hapus
                                    </button>
                                @endif
                            </div>

                            @if ($isSelf && ! $isTrashed)
                                <x-px.modal id="del-msg-{{ $message->id }}" title="Hapus pesan ini?">
                                    <p class="m-0">Hapus pesan ini? Penerima akan melihat tanda "Pesan dihapus".</p>

                                    <x-slot:footer>
                                        <x-px.button variant="ghost" data-px-modal-close data-px-modal-focus>Batal</x-px.button>
                                        <form method="POST" action="{{ route('messages.destroy', $message) }}">
                                            @csrf
                                            @method('DELETE')
                                            <x-px.button type="submit" variant="danger" icon="trash">Hapus pesan</x-px.button>
                                        </form>
                                    </x-slot:footer>
                                </x-px.modal>
                            @endif
                        </div>
                    @endforeach
                @endif
            </div>

            {{-- Kolom tulis pesan --}}
            <x-px.card title="Kirim ke {{ $partner->name }}" class="px-composer">
                <form method="POST" action="{{ route('messages.store') }}" class="d-flex flex-column gap-3">
                    @csrf

                    <x-px.textarea
                        name="body"
                        label="Pesan"
                        placeholder="Tulis pesan semangat atau kabar hari ini..."
                        maxlength="500"
                        rows="3"
                        data-px-msg-input
                        required
                    />

                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <span class="px-caption" data-px-msg-counter>
                            {{ mb_strlen((string) old('body', '')) }} / 500
                        </span>

                        <x-px.button type="submit" icon="mail">Kirim</x-px.button>
                    </div>
                </form>
            </x-px.card>
        @endif
    </div>

    @include('partials.send-alert-modal')
</x-layouts.app>
