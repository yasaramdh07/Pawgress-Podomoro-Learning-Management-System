@props([
    'id' => 'px-tool-files',
    'label' => 'Pilih berkas PDF',
    'accept' => 'application/pdf,.pdf',
    'multiple' => true,
    'hint' => 'Maks. 50 MB per berkas',
    'camera' => false,
    'addLabel' => 'Tambah berkas',
])

<div {{ $attributes->class(['px-dropzone-wrap']) }} data-px-dropzone>
    <input
        id="{{ $id }}"
        type="file"
        accept="{{ $accept }}"
        @if ($multiple) multiple @endif
        class="visually-hidden"
        tabindex="-1"
        data-px-dropzone-input
    >

    <div
        class="px-dropzone"
        role="button"
        tabindex="0"
        aria-label="{{ $label }}. {{ $hint }}"
        data-px-dropzone-box
    >
        <x-px.icon name="upload" :size="32" />
        <strong class="px-dropzone__title">{{ $label }}</strong>
        <span class="px-dropzone__drag-hint">atau seret ke sini</span>
        <span class="px-caption">{{ $hint }}</span>
    </div>

    <div class="px-dropzone__actions">
        @if ($camera)
            <input
                id="{{ $id }}-camera"
                type="file"
                accept="image/jpeg,image/png,image/webp"
                capture="environment"
                class="visually-hidden"
                tabindex="-1"
                data-px-dropzone-camera-input
            >
            <button
                type="button"
                class="px-btn px-btn--lav px-dropzone__camera-btn"
                data-px-dropzone-camera
            >
                <x-px.icon name="camera" :size="16" />
                <span>Foto langsung</span>
            </button>
        @endif

        <button
            type="button"
            class="px-btn px-btn--lav"
            data-px-dropzone-add
            hidden
        >
            <x-px.icon name="plus" :size="16" />
            <span>{{ $addLabel }}</span>
        </button>
    </div>
</div>
