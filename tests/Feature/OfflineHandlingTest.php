<?php

test('the shared layout shows an offline status bar without hiding the page', function () {
    $html = $this->get(route('home'))->assertSuccessful()->getContent();

    expect($html)
        ->toContain('id="jm-offline-bar"')
        ->toContain('role="status"')
        ->toContain('aria-live="polite"')
        ->toContain("window.addEventListener('offline'")
        ->toContain("window.addEventListener('online'")
        ->toContain('navigator.onLine')
        ->toContain('Back online.');
});

test('forms and same-tab links are blocked while offline and the page stays visible', function () {
    $html = $this->get(route('home'))->assertSuccessful()->getContent();

    expect($html)
        ->toContain("document.addEventListener('submit'")
        ->toContain("document.addEventListener('click'")
        ->toContain('This form was not sent')
        ->toContain('This page will open when the connection returns')
        ->toContain('event.preventDefault()')
        // No reload or redirect on connection loss.
        ->not->toContain("window.addEventListener('offline', function () {\n        location.reload");
});

test('failed actions can queue a retry and run it when the connection returns', function () {
    $html = $this->get(route('home'))->assertSuccessful()->getContent();

    expect($html)
        ->toContain('window.jmorOffline = {')
        ->toContain('retry: function (callback)')
        ->toContain('flushRetryQueue')
        ->toContain("dispatchEvent(new CustomEvent('jmor:online'))");
});

test('the dashboard layout also includes the offline status bar', function () {
    $layout = file_get_contents(resource_path('views/layouts/dashboard.blade.php'));

    expect($layout)->toContain("@include('partials.offline-status')");
});

test('the cart keeps the row on screen and retries a quantity update when offline', function () {
    $html = $this->get(route('cart'))->assertSuccessful()->getContent();

    expect($html)
        ->toContain('function updateCartQty')
        ->toContain('window.jmorOffline.retry')
        ->toContain('updateCartQty(rowid, value)')
        ->toContain('Keep the current row on screen');
});
