@props([
    'name',
    'size' => 16,
    'label' => null,
])

@php
    $safeName = preg_replace('/[^a-z0-9\-]/', '', strtolower((string) $name));
    $path = public_path("assets/icons/{$safeName}.svg");
    $svg = is_file($path) ? trim(file_get_contents($path)) : '';

    if ($svg !== '') {
        $accessibility = $label
            ? 'role="img" aria-label="' . e($label) . '"'
            : 'aria-hidden="true"';

        $replacement = '<svg width="' . (int) $size . '" height="' . (int) $size . '" ' . $accessibility . ' ';
        $svg = preg_replace('/<svg\s+/', $replacement, $svg, 1);
    }
@endphp

<span {{ $attributes->class(['px-icon'])->merge(['style' => 'width:' . (int) $size . 'px;height:' . (int) $size . 'px;']) }}>
    {!! $svg !!}
</span>
