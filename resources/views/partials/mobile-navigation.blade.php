@php
    $hasChildren = $item->childrenRecursive->isNotEmpty();
    $itemUrl = request()->routeIs($item->url) && Route::has($item->url) ? route($item->url) : url($item->url);
    $isCurrent = $itemUrl === url()->current();
    $childrenId = 'jmMobileSub-'.$item->id;
@endphp

<li class="jm-mobile-nav__item{{ $hasChildren ? ' jm-mobile-nav__item--parent' : '' }}">
    <div class="jm-mobile-nav__row">
        @if ($hasChildren)
            @if ($item->url !== '')
                <a href="{{ $itemUrl }}" @if ($isCurrent) aria-current="page" @endif
                    class="jm-mobile-nav__link{{ $isCurrent ? ' is-current' : '' }}">{{ $item->title }}</a>
            @else
                <span class="jm-mobile-nav__label">{{ $item->title }}</span>
            @endif

            <button type="button" class="jm-mobile-nav__toggle" aria-expanded="false"
                aria-controls="{{ $childrenId }}" data-jm-submenu-toggle>
                <span class="visually-hidden">Show {{ $item->title }} links</span>
                <span class="jm-mobile-nav__chevron" aria-hidden="true"></span>
            </button>
        @else
            <a href="{{ $itemUrl }}" @if ($isCurrent) aria-current="page" @endif
                class="jm-mobile-nav__link{{ $isCurrent ? ' is-current' : '' }}">{{ $item->title }}</a>
        @endif
    </div>

    @if ($hasChildren)
        <ul class="jm-mobile-nav__sublist" id="{{ $childrenId }}" hidden>
            @foreach ($item->childrenRecursive as $child)
                @include('partials.mobile-navigation', ['item' => $child])
            @endforeach
        </ul>
    @endif
</li>
