@props([
    'src',
    'alt' => '',
    'imgClass' => '',
    'frameClass' => '',
    'loading' => 'lazy',
])

{{--
    Square content-image frame.

    The image keeps its proportions and is shown whole (object-fit: contain).
    The empty space around it shows a blurred, slightly darkened copy of the
    same image, so the 1:1 box never looks empty.
--}}
<span {{ $attributes->class(['jm-frame', $frameClass]) }}>
    <span class="jm-frame__bg" style="background-image: url('{{ $src }}')" aria-hidden="true"></span>
    <img src="{{ $src }}" alt="{{ $alt }}" class="jm-frame__img {{ $imgClass }}" loading="{{ $loading }}" decoding="async">
</span>
