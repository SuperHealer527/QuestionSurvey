@props(['icon' => 'face', 'index' => 0])

@php
    $facePath = match ($icon) {
        'face-very-happy' => 'M34 68 Q60 98 86 68',
        'face-happy' => 'M38 72 Q60 88 82 72',
        'face-neutral' => 'M40 78 H80',
        'face-sad' => 'M38 86 Q60 66 82 86',
        default => ['M34 68 Q60 98 86 68', 'M38 72 Q60 88 82 72', 'M40 78 H80', 'M38 86 Q60 66 82 86'][(int) $index % 4],
    };
@endphp

@if($icon === 'star')
    <svg {{ $attributes->merge(['data-icon' => $icon, 'aria-hidden' => 'true', 'viewBox' => '0 0 120 120', 'fill' => 'none', 'stroke' => 'currentColor', 'stroke-width' => '7', 'stroke-linejoin' => 'round']) }}><path d="M60 12 74 43 108 47 83 70 90 104 60 87 30 104 37 70 12 47 46 43Z"/></svg>
@elseif($icon === 'circle')
    <svg {{ $attributes->merge(['data-icon' => $icon, 'aria-hidden' => 'true', 'viewBox' => '0 0 120 120', 'fill' => 'none', 'stroke' => 'currentColor', 'stroke-width' => '8']) }}><circle cx="60" cy="60" r="44"/></svg>
@elseif($icon !== 'none')
    <svg {{ $attributes->merge(['data-icon' => $icon, 'aria-hidden' => 'true', 'viewBox' => '0 0 120 120', 'fill' => 'none', 'stroke' => 'currentColor', 'stroke-width' => '7', 'stroke-linecap' => 'round']) }}><circle cx="60" cy="60" r="50"/><circle cx="42" cy="50" r="4.5" fill="currentColor" stroke="none"/><circle cx="78" cy="50" r="4.5" fill="currentColor" stroke="none"/><path d="{{ $facePath }}"/></svg>
@endif
