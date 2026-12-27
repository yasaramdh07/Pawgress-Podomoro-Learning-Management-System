<x-px.tool-layout
    :title="$tool['title']"
    :tool-slug="$tool['slug']"
    :primary-label="$tool['primary_label']"
    primary-icon="compress"
    privacy-extra="Lokasi dan data kamera ikut terhapus."
    :coming-soon="! $tool['ready']"
>
    <x-slot:stepOne>
        <x-px.dropzone
            id="px-image-tools-files"
            label="Pilih berkas gambar"
            accept="image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp"
            :multiple="true"
            hint="JPG, PNG, atau WebP · Maks. 40 gambar (50 MB/berkas)"
        />
    </x-slot:stepOne>
</x-px.tool-layout>
