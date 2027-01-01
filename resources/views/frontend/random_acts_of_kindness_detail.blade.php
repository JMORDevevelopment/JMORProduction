@extends('layouts.app')

@section('title', $title)

@include('partials.style_file')

@section('content')
    <section class="wt-section bg-gray text-center inner-page-header">
        <div class="container">
            <div class="row justify-content-md-center align-items-center text-white py-4 py-lg-5">
                <div class="col-md-7">
                    <div class="text-center">
                        <h1 class="display-sm-4 display-lg-3">{{ $random_acts_of_kindness_datas['name'] }}</h1>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <main role="main">
        <section class="wt-section">
            <div class="container">
                <div class="row justify-content-between">
                    <div class="col-lg-8">
                        <div class="jmor_radio-post">
                            <a href="{{ route('random-acts-of-kindness.detail', $random_acts_of_kindness_datas['link']) }}">
                                <img class="jm-square-img rounded mb-lg-4 mb-3 img-fluid" src="{{ asset($random_acts_of_kindness_datas['image']) }}" alt="card image">
                            </a>
                            <div class="meta font-lora mb-3">
                                <a href="#">Post Date</a>
                                <a href="#">{{ date('m-d-Y', strtotime($random_acts_of_kindness_datas['published'])) }}</a>
                            </div>
                        </div>
                        <div class="jm-rich-content">{!! \App\Support\RichText::sanitize($random_acts_of_kindness_datas['description']) !!}</div>
                    </div>
                    <div class="col-lg-4">
                        <div class="jmor_radio-widget mb-4">
                            <h6 class="mb-4">Latest Post</h6>
                            @foreach($latestPosts as $latestPost)
                                <div class="card border-0 bg-light mb-1">
                                    <div class="card-body row align-items-center">
                                        <div class="col-12">
                                            <h6 class="my-2 font-size-14">
                                                <a href="{{ route('random-acts-of-kindness.detail', $latestPost->link) }}">{{ $latestPost->name }}</a>
                                            </h6>
                                            <span class="font-size-14 text-muted">{{ date('m-d-Y', strtotime($latestPost->published)) }}</span>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </section>
        @include('partials.before_footer')
    </main>
@endsection

@include('partials.script_file')
