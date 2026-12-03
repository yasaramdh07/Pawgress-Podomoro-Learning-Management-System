@props([
    'mood' => 'happy',
    'size' => 96,
    'float' => false,
    'label' => null,
])

@php
    $allowedMoods = [
        'happy' => 'Wabul sedang senang',
        'excited' => 'Wabul sangat bersemangat',
        'focus' => 'Wabul sedang fokus',
        'sleepy' => 'Wabul mengantuk',
        'sad' => 'Wabul sedang sedih',
    ];

    $resolvedMood = array_key_exists($mood, $allowedMoods) ? $mood : 'happy';
    $ariaLabel = $label ?: $allowedMoods[$resolvedMood];
    $path = public_path("assets/brand/wabul/wabul-{$resolvedMood}.svg");
    $svg = is_file($path) ? trim(file_get_contents($path)) : '';

    if ($svg !== '') {
        $svg = preg_replace_callback(
            '/<svg\b[^>]*>/',
            static function (array $matches) use ($size): string {
                $tag = preg_replace('/\s(?:width|height)="[^"]*"/', '', $matches[0]);

                return preg_replace(
                    '/^<svg\b/',
                    '<svg width="' . (int) $size . '" height="' . (int) $size . '" aria-hidden="true"',
                    $tag,
                    1
                );
            },
            $svg,
            1
        );
    }
@endphp

<span
    {{ $attributes->class(['px-wabul', 'px-wabul--float' => $float])->merge([
        'role' => 'img',
        'aria-label' => $ariaLabel,
        'style' => 'width:' . (int) $size . 'px;height:' . (int) $size . 'px;',
    ]) }}
>
    {!! $svg !!}
</span>
