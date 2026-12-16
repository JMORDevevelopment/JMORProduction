<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', $title ?? config('app.name', 'The JMOR Connection, Inc.'))</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Archivo:wght@500;600;700;800&family=Source+Sans+3:wght@400;500;600;700&display=swap" rel="stylesheet">
    @filamentStyles
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @if (trim((string) config('services.webchat.widget_url')) !== '' && trim((string) config('services.webchat.chat_url')) !== '')
        <link rel="stylesheet" href="{{ asset('assets/css/jmor-webchat.css') }}">
    @endif

    @stack('styles')

    {{-- Scripts that must load at the start (e.g. analytics/conversion snippets) --}}
    @stack('scripts-top')
</head>
<body>
    @include('partials.offline-status')
    <x-header />
    @yield('content')
    <x-footer />
    @include('partials.cookie-consent')
    @include('partials.webchat')
    @stack('scripts')
    @filamentScripts
</body>
</html>
