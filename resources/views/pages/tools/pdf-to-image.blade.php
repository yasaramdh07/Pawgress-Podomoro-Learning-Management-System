<x-px.tool-layout
    :title="$tool['title']"
    :tool-slug="$tool['slug']"
    :primary-label="$tool['primary_label']"
    primary-icon="pdf-image"
    :coming-soon="! $tool['ready']"
>
    <x-slot:stepOne>
        <x-px.dropzone
            id="px-pdf-to-image-file"
            label="Pilih berkas PDF"
            accept="application/pdf,.pdf"
            :multiple="false"
            hint="1 berkas PDF · Maks. 50 MB dan 300 halaman"
        />
    </x-slot:stepOne>
</x-px.tool-layout>
