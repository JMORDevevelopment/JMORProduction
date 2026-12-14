<div class="jm-topbar">
    <div class="container">
        <div class="jm-topbar__row">
            <div class="jm-topbar__left">
                <a href="tel:+19733941000" class="jm-topbar__phone">(973) 394-1000</a>
                <span class="jm-topbar__divider" aria-hidden="true"></span>
                <span class="jm-topbar__tagline">Serving New Jersey homes &amp; businesses since 1993</span>
            </div>

            <div class="jm-topbar__right">
                <div class="jm-topbar__languages" aria-label="Language switcher">
                    @foreach ($languages as $language)
                        @unless($loop->first)
                            <span class="jm-topbar__divider" aria-hidden="true">|</span>
                        @endunless
                        <a href="{{ route('lang.change', $language->name) }}"
                            class="jm-topbar__link{{ session('lang', 'english') === $language->name ? ' jm-topbar__link--strong' : '' }}"
                            hreflang="{{ $language->code }}">{{ ucfirst($language->name) }}</a>
                    @endforeach
                </div>

                <span class="jm-topbar__divider" aria-hidden="true"></span>
                <a href="{{ route('gift-card') }}" class="jm-topbar__link">Gift Card</a>

                @auth
                    <span class="jm-topbar__divider" aria-hidden="true"></span>
                    <a href="{{ route('dashboard') }}" class="jm-topbar__link--strong">My Account</a>
                    <span class="jm-topbar__divider" aria-hidden="true"></span>
                    <a href="{{ route('logout') }}" class="jm-topbar__link"
                        onclick="event.preventDefault(); document.getElementById('logout-form').submit();">{{ __('header.text_logout') }}</a>
                    <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">@csrf</form>
                @else
                    <a href="{{ route('login') }}" class="jm-topbar__link--strong">{{ __('header.text_login') }}</a>
                @endauth
            </div>
        </div>
    </div>
</div>

<header class="jm-header" role="banner">
    <div class="container">
        <div class="jm-header__top">
            <a href="{{ route('home') }}" class="jm-header__brand" aria-label="JMOR home">
                <img src="{{ asset('assets/images/logo.png') }}" alt="The JMOR Connection, Inc.">
            </a>

            <div class="jm-header__actions">
                <form action="{{ route('search') }}" method="post" autocomplete="off"
                    class="jm-header__search d-none d-lg-flex" role="search">
                    @csrf
                    <input type="text" name="search" placeholder="Search" aria-label="Search site">
                    <button type="submit" aria-label="Search"><i class="fa fa-search" aria-hidden="true"></i></button>
                </form>

                <a href="{{ route('contact') }}" class="jm-header__cta-btn d-none d-md-inline-flex">Reach Out Today</a>

                <button class="jm-header__toggle d-lg-none" type="button"
                    aria-controls="jmMobileNav" aria-expanded="false"
                    aria-label="Open main menu" data-jm-mobile-toggle>
                    <span></span><span></span><span></span>
                </button>
            </div>
        </div>

        <nav class="jm-header__nav d-none d-lg-flex" aria-label="Primary navigation">
            <ul class="jm-header__navlist">
                @foreach ($navigation as $item)
                    @include('partials.navigation', ['item' => $item, 'depth' => 0, 'desktop' => true])
                @endforeach
            </ul>
        </nav>

        @foreach ($navigation as $item)
            @if ($item->childrenRecursive->isNotEmpty())
                <div class="jm-megamenu" data-megamenu="{{ $item->id }}">
                    <div class="container">
                        <div class="jm-megamenu__inner">
                            <div class="jm-megamenu__intro">
                                <div class="jm-megamenu__title">{{ $item->title }}</div>
                                <a href="{{ request()->routeIs($item->url) && Route::has($item->url) ? route($item->url) : url($item->url) }}" class="jm-megamenu__all">
                                    See all {{ $item->title }} &rarr;
                                </a>
                            </div>
                            <div class="jm-megamenu__cols">
                                @php
                                    $cols = $item->childrenRecursive->chunk((int) ceil($item->childrenRecursive->count() / 3) ?: 1);
                                @endphp
                                @foreach ($cols as $chunk)
                                    <div class="jm-megamenu__col">
                                        @foreach ($chunk as $child)
                                            @if ($child->childrenRecursive->isNotEmpty())
                                                <div class="jm-megamenu__col-title">{{ $child->title }}</div>
                                                <ul class="jm-megamenu__links">
                                                    @foreach ($child->childrenRecursive as $grandchild)
                                                        <li><a href="{{ request()->routeIs($grandchild->url) && Route::has($grandchild->url) ? route($grandchild->url) : url($grandchild->url) }}">{{ $grandchild->title }}</a></li>
                                                    @endforeach
                                                </ul>
                                            @else
                                                <a href="{{ request()->routeIs($child->url) && Route::has($child->url) ? route($child->url) : url($child->url) }}" class="jm-megamenu__direct-link">{{ $child->title }}</a>
                                            @endif
                                        @endforeach
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        @endforeach
    </div>

    <div class="jm-mobile-nav d-lg-none" id="jmMobileNav" tabindex="-1"
        aria-label="Main menu" data-jm-mobile-panel hidden>
        <div class="container jm-mobile-nav__inner">
            <form action="{{ route('search') }}" method="post" autocomplete="off"
                class="jm-header__mobile-search" role="search">
                @csrf
                <label for="mobile-site-search" class="visually-hidden">Search the site</label>
                <input type="text" id="mobile-site-search" name="search" placeholder="Search the site">
                <button type="submit" aria-label="Search"><i class="fa fa-search" aria-hidden="true"></i></button>
            </form>

            <ul class="jm-mobile-nav__list">
                @foreach ($navigation as $item)
                    @include('partials.mobile-navigation', ['item' => $item])
                @endforeach
            </ul>
            <a href="{{ route('contact') }}" class="jm-btn jm-btn--orange jm-mobile-nav__cta">Reach Out Today</a>
        </div>
    </div>

    <div class="jm-mobile-nav__backdrop d-lg-none" data-jm-mobile-backdrop hidden></div>
</header>
