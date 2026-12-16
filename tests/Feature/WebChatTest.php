<?php

test('the contact page offers a chat entry point instead of live support', function () {
    config([
        'services.webchat.chat_url' => 'https://chat.example.test/WebChat/chat',
        'services.webchat.widget_url' => 'https://chat.example.test/WebChat/widget.js',
    ]);

    $this->get(route('contact'))
        ->assertSuccessful()
        ->assertSee('Chat With Us')
        ->assertDontSee('Live Support')
        ->assertSee('href="https://chat.example.test/WebChat/chat"', false)
        ->assertSee('data-chat-launch', false)
        ->assertSee('aria-label="Chat with a JMOR representative (opens in a new tab)"', false);
});

test('the local web chat engine is bundled and its public entry points exist', function () {
    expect(public_path('WebChat/index.php'))->toBeFile();
    expect(public_path('WebChat/admin/index.php'))->toBeFile();
    expect(public_path('WebChat/core/config/db.config.php'))->toBeFile();
    expect(public_path('WebChat/.env.example'))->toBeFile();
    expect(public_path('assets/css/jmor-webchat.css'))->toBeFile();
    expect(public_path('assets/js/jmor-webchat.js'))->toBeFile();

    expect(config('services.webchat.widget_url'))->toBe('/WebChat/widget.js');
    expect(config('services.webchat.chat_url'))->toBe('/WebChat/chat');
});

test('the configured chat loads the JMOR stylesheet and frame enhancement script', function () {
    config([
        'services.webchat.widget_url' => 'https://chat.example.test/WebChat/widget.js',
        'services.webchat.chat_url' => 'https://chat.example.test/WebChat/chat',
    ]);

    $html = $this->get(route('home'))->assertSuccessful()->getContent();

    expect($html)
        ->toContain('href="'.asset('assets/css/jmor-webchat.css').'"')
        ->toContain('src="'.asset('assets/js/jmor-webchat.js').'"')
        ->toContain('data-jmor-webchat-style="'.asset('assets/css/jmor-webchat.css').'"');
});

test('the existing web chat widget is loaded sitewide', function (string $route) {
    config([
        'services.webchat.widget_url' => 'https://chat.example.test/WebChat/widget.js',
        'services.webchat.chat_url' => 'https://chat.example.test/WebChat/chat',
    ]);

    $this->get(route($route))
        ->assertSuccessful()
        ->assertSee('https://chat.example.test/WebChat/widget.js', false)
        ->assertSee('window.jmorWebChat', false);
})->with(['home', 'contact', 'blog']);

test('chat controls fall back to the direct chat page when the widget is unavailable', function () {
    $html = $this->get(route('contact'))->assertSuccessful()->getContent();

    expect($html)
        ->toContain('chatUrl:')
        ->toContain('\\/WebChat\\/chat')
        ->not->toContain('jmor.com')
        ->toContain('window.open(window.jmorWebChat.chatUrl')
        // Every launch control shares one handler, so keyboard and pointer
        // activation both open the chat.
        ->toContain("closest('[data-chat-launch]')")
        ->toContain('event.preventDefault()');
});

test('chat has a no javascript fallback with the phone number', function () {
    $html = $this->get(route('contact'))->assertSuccessful()->getContent();

    expect($html)
        ->toContain('<noscript>')
        ->toContain('live chat needs JavaScript')
        ->toContain('href="tel:+19733941000"');
});

test('the widget script is gated by cookie consent and not loaded before acceptance', function () {
    config([
        'services.webchat.widget_url' => 'https://chat.example.test/WebChat/widget.js',
        'services.webchat.chat_url' => 'https://chat.example.test/WebChat/chat',
    ]);

    $html = $this->get(route('home'))->assertSuccessful()->getContent();

    expect($html)
        ->toContain('data-optional-embed')
        ->toContain('data-embed-src="https://chat.example.test/WebChat/widget.js"')
        ->not->toMatch('/<script\b[^>]*\ssrc=["\'][^"\']*WebChat\/widget\.js/i')
        // The consent loader handles gated scripts as well as iframes.
        ->toContain("el.tagName === 'IFRAME' || el.tagName === 'SCRIPT'")
        ->toContain('if (consent && consent.optional === true)');
});

test('an unreachable widget shows the contact fallback instead of an error', function () {
    config([
        'services.webchat.widget_url' => 'https://chat.example.test/WebChat/widget.js',
        'services.webchat.chat_url' => 'https://chat.example.test/WebChat/chat',
    ]);

    $html = $this->get(route('home'))->assertSuccessful()->getContent();

    expect($html)
        ->toContain('window.jmorWebChat.showFallback()')
        ->toContain('id="jm-webchat-fallback"')
        ->toContain('href="'.route('contact').'"')
        ->toContain('href="tel:+19733941000"');
});

test('the chat falls back to contact details when it is not configured', function () {
    config([
        'services.webchat.widget_url' => '',
        'services.webchat.chat_url' => '',
    ]);

    $html = $this->get(route('home'))->assertSuccessful()->getContent();

    expect($html)
        ->toContain('id="jm-webchat-fallback"')
        ->toContain('Live chat is unavailable.')
        ->toContain('href="'.route('contact').'"')
        ->toContain('href="tel:+19733941000"')
        ->not->toContain('WebChat/widget.js')
        ->not->toContain('assets/css/jmor-webchat.css')
        ->not->toContain('assets/js/jmor-webchat.js')
        ->not->toContain('{{');
});

test('the chat widget is not loaded in the admin panel', function () {
    config([
        'services.webchat.widget_url' => 'https://chat.example.test/WebChat/widget.js',
        'services.webchat.chat_url' => 'https://chat.example.test/WebChat/chat',
    ]);

    $html = $this->get('/admin/login')->assertSuccessful()->getContent();

    expect($html)
        ->not->toContain('https://chat.example.test/WebChat/widget.js')
        ->not->toContain('assets/css/jmor-webchat.css')
        ->not->toContain('assets/js/jmor-webchat.js')
        ->not->toContain('window.jmorWebChat');
});
