{{--
    Decorative line-art of campus life behind the auth pages: towers, columns,
    books, a bicycle, a microscope, tea, a handshake and a market stall.
    Drawn in one stroke style; they draw themselves in once, a few at a time (see .doodle in resources/css).
--}}
@php
    $art = [
        'tower' => '<path d="M28 116V54l12-14V22l6-12 6 12v18l12 14v62"/><path d="M64 116V54l12-14V22l6-12 6 12v18l12 14v62"/><path d="M18 116h92"/><path d="M52 116V86a12 12 0 0 1 24 0v30"/><path d="M52 62V48l12-10 12 10v14"/><path d="M36 70h8M36 86h8M84 70h8M84 86h8M36 102h8M84 102h8"/>',
        'columns' => '<path d="M10 42 60 14l50 28z"/><path d="M14 48h92M14 104h92M8 114h104"/><path d="M24 54v46M42 54v46M60 54v46M78 54v46M96 54v46"/><path d="M60 26v8"/>',
        'book' => '<path d="M24 22h56a10 10 0 0 1 10 10v74H36a12 12 0 0 1-12-12z"/><path d="M24 94a12 12 0 0 1 12-12h54"/><path d="M38 40h38M38 52h28M38 64h34"/>',
        'bicycle' => '<circle cx="28" cy="80" r="20"/><circle cx="92" cy="80" r="20"/><path d="M28 80l20-36h30l14 36"/><path d="M48 44l20 36H28"/><path d="M68 80l12-36"/><path d="M42 36h14M74 36l8-8h10"/>',
        'microscope' => '<path d="M34 110h56M62 110V94M44 94h40"/><path d="M50 30l16-10 22 34-16 10z"/><path d="M72 64a24 24 0 0 1-10 30"/><path d="M48 70h22M60 18l6-6"/>',
        'cup' => '<path d="M22 54h60v16a26 26 0 0 1-26 26h-8a26 26 0 0 1-26-26z"/><path d="M82 60h6a11 11 0 0 1 0 22h-8"/><path d="M16 106h74"/><path d="M42 24c-6 6 6 12 0 20M58 24c-6 6 6 12 0 20"/>',
        'handshake' => '<path d="M6 56l22-16 18 6 14-6 20 8 24-8 10 22-18 14"/><path d="M28 40 18 66l24 24 8-6 7 6 8-6 7 6 10-8"/><path d="M60 46 44 62a7 7 0 0 0 10 10l16-14"/>',
        'stall' => '<path d="M14 42h92l-8-22H22z"/><path d="M14 42c0 9 13 9 13 0 0 9 13 9 13 0 0 9 13 9 13 0 0 9 13 9 13 0 0 9 13 9 13 0 0 9 13 9 13 0 0 9 13 9 13 0"/><path d="M22 50v58M98 50v58M22 78h76M14 108h92"/><path d="M34 78V64h18v14M62 78V60h22v18"/>',
    ];

    // [object, left %, top %, size px, colour, rotation, delay ms, show on small screens]
    $placements = [
        ['tower', 2, 8, 203, 'text-marigold/80', 0, 0, false],
        ['book', 18, 6, 105, 'text-marigold/80', -12, 48, true],
        ['bicycle', 39, 6, 130, 'text-field/45', 0, 96, true],
        ['microscope', 56, 4, 103, 'text-field/50', 0, 72, false],
        ['cup', 70, 6, 95, 'text-rani/45', 0, 120, true],
        ['columns', 86, 8, 203, 'text-rani/40', 0, 24, false],
        ['book', 1, 46, 97, 'text-rani/45', 14, 144, false],
        ['cup', 4, 62, 89, 'text-rani/40', 0, 168, false],
        ['handshake', 89, 40, 113, 'text-rani/40', -8, 192, false],
        ['handshake', 88, 62, 100, 'text-rani/35', 6, 216, false],
        ['tower', 1, 80, 189, 'text-marigold/75', 0, 120, false],
        ['bicycle', 22, 88, 122, 'text-field/45', 0, 240, true],
        ['microscope', 37, 86, 95, 'text-field/50', 0, 264, false],
        ['stall', 50, 84, 111, 'text-marigold/80', 0, 288, true],
        ['stall', 61, 86, 108, 'text-rani/40', 0, 312, false],
        ['bicycle', 46, 1, 118, 'text-rani/35', 0, 336, false],
        ['book', 30, 90, 90, 'text-field/40', 10, 360, false],
        ['cup', 74, 90, 84, 'text-marigold/80', 0, 384, false],
        ['microscope', 12, 30, 92, 'text-field/45', 0, 408, false],
        ['stall', 76, 24, 96, 'text-marigold/75', 0, 432, false],
        ['columns', 84, 80, 216, 'text-field/45', 0, 96, false],
    ];
@endphp

<div {{ $attributes->merge(['class' => 'pointer-events-none absolute inset-0 overflow-hidden']) }} aria-hidden="true">
    @foreach ($placements as [$name, $x, $y, $size, $color, $rotate, $delay, $small])
        <svg class="doodle {{ $color }} {{ $small ? '' : 'hidden md:block' }} absolute" viewBox="0 0 120 120"
             style="left: {{ $x }}%; top: {{ $y }}%; width: {{ $size }}px; rotate: {{ $rotate }}deg; --d: {{ $delay }}ms"
             fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
            {!! str_replace(['<path ', '<circle '], ['<path pathLength="1" ', '<circle pathLength="1" '], $art[$name]) !!}
        </svg>
    @endforeach
</div>
