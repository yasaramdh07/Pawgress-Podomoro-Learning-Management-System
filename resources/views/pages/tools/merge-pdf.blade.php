<x-px.tool-layout
    :title="$tool['title']"
    :tool-slug="$tool['slug']"
    :primary-label="$tool['primary_label']"
    primary-icon="merge"
    :coming-soon="! $tool['ready']"
>
    <x-slot:stepOne>
        <x-px.dropzone
            id="px-merge-pdf-files"
            label="Pilih berkas PDF"
            accept="application/pdf,.pdf"
            :multiple="true"
            hint="Pilih 2 PDF atau lebih · Maks. 50 MB per berkas"
        />
    </x-slot:stepOne>
</x-px.tool-layout>
