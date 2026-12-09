@if (filament()->auth()->check())
    <a
        href="{{ url('/') }}"
        class="jmo-back-to-site"
        target="_blank"
        rel="noopener noreferrer"
    >
        <x-filament::icon icon="heroicon-o-arrow-top-right-on-square" />
        <span>Back to Website</span>
    </a>
@endif
