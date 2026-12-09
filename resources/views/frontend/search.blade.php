@extends('layouts.app')

@section('title', $title)

@include('partials.style_file')

@section('content')
    <section class="wt-section bg-gray text-center inner-page-header">
        <div class="container">
            <div class="row justify-content-md-center align-items-center text-white py-4 py-lg-5">
                <div class="col-md-7">
                    <div class="text-center">
                        <h1 class="display-sm-4 display-lg-3">Search Results</h1>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <main role="main">
        <section class="wt-section">
            <div class="container">
                <div class="jm-search-shell">
                    <form action="{{ route('search') }}" method="post" class="jm-search-form" role="search">
                        @csrf
                        <label for="site-search" class="visually-hidden">Search the site</label>
                        <input type="text" id="site-search" name="search" value="{{ $query }}"
                            placeholder="Search articles, pages, services, shows and more" autocomplete="off">
                        <button type="submit"><i class="fa fa-search" aria-hidden="true"></i><span>Search</span></button>
                    </form>

                    @if($query !== '')
                        <p class="jm-search-summary">
                            {{ count($results) }} {{ Str::plural('result', count($results)) }} for
                            <strong>&ldquo;{{ $query }}&rdquo;</strong>.
                        </p>
                    @else
                        <p class="jm-search-summary">Enter a term above to search the site.</p>
                    @endif

                    @forelse($results as $result)
                        @php
                            $image = $result['image'];
                            $imageUrl = $image && Str::startsWith($image, ['http://', 'https://'])
                                ? $image
                                : ($image ? asset($image) : null);
                            $date = $result['date'] ? date('M j, Y', strtotime($result['date'])) : null;
                        @endphp
                        <article class="jm-search-result">
                            @if($imageUrl)
                                <a href="{{ $result['url'] }}" class="jm-search-result__image">
                                    <img src="{{ $imageUrl }}" alt="" loading="lazy">
                                </a>
                            @endif
                            <div class="jm-search-result__body">
                                <div class="jm-search-result__meta">
                                    <span class="jm-search-result__type">{{ $result['type'] }}</span>
                                    @if($date)
                                        <span>{{ $date }}</span>
                                    @endif
                                </div>
                                <h2><a href="{{ $result['url'] }}">{{ $result['title'] }}</a></h2>
                                @if($result['excerpt'] !== '')
                                    <p>{{ $result['excerpt'] }}</p>
                                @endif
                                <a href="{{ $result['url'] }}" class="jm-link-arrow">Read more &rarr;</a>
                            </div>
                        </article>
                    @empty
                        @if($query !== '')
                            <div class="jm-search-empty">
                                <h2>No results found</h2>
                                <p>Try a broader term or check the spelling.</p>
                            </div>
                        @endif
                    @endforelse
                </div>
            </div>
        </section>
        @include('partials.before_footer')
    </main>
@endsection

@include('partials.script_file')
