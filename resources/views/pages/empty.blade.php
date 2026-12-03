<x-layouts.app :title="$title">
    <x-px.card :title="$title">
        <div class="px-empty">
            <x-px.wabul :mood="$mood ?? 'happy'" :size="96" :float="true" />
            <p class="px-prose m-0">{{ $message }}</p>
            @if (! empty($actionLabel) && ! empty($actionUrl))
                <x-px.button :href="$actionUrl" icon="plus">{{ $actionLabel }}</x-px.button>
            @endif
        </div>
    </x-px.card>
</x-layouts.app>
