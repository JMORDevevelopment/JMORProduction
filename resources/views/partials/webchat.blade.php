@php
    $webchatWidgetUrl = trim((string) config('services.webchat.widget_url'));
    $webchatChatUrl = trim((string) config('services.webchat.chat_url'));
    $webchatContactUrl = route('contact');
@endphp

<script>
    window.jmorWebChat = {
        chatUrl: @json($webchatChatUrl),
        contactUrl: @json($webchatContactUrl),
        widgetLoaded: false,
        open: function () {
            if (window.jmorWebChat.chatUrl) {
                window.open(window.jmorWebChat.chatUrl, '_blank', 'noopener');
            } else {
                window.open(window.jmorWebChat.contactUrl, '_self');
            }
        },
        showFallback: function () {
            var fallback = document.getElementById('jm-webchat-fallback');
            if (fallback) {
                fallback.style.display = 'block';
            }
        },
        hideFallback: function () {
            var fallback = document.getElementById('jm-webchat-fallback');
            if (fallback) {
                fallback.style.display = 'none';
            }
        },
    };

    document.addEventListener('click', function (event) {
        var trigger = event.target.closest('[data-chat-launch]');

        if (!trigger || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
            return;
        }

        event.preventDefault();
        window.jmorWebChat.open();
    });
</script>

@if ($webchatWidgetUrl && $webchatChatUrl)
    {{-- The existing Pinky Live Chat engine (issue 056) runs at its installed
         location. The widget script is consent-gated: the cookie-consent
         script sets its src only after the visitor accepts optional cookies.
         Chat controls fall back to the direct chat page, and a failed script
         load reveals the contact fallback below. --}}
    <script src="{{ asset('assets/js/jmor-webchat.js') }}" data-jmor-webchat-style="{{ asset('assets/css/jmor-webchat.css') }}" defer></script>

    <script data-optional-embed data-embed-src="{{ $webchatWidgetUrl }}" async
        onload="window.jmorWebChat.widgetLoaded = true; window.jmorWebChat.hideFallback();"
        onerror="window.jmorWebChat.widgetLoaded = false; window.jmorWebChat.showFallback();"></script>

    <div id="jm-webchat-fallback" class="jm-webchat-fallback" role="status" aria-live="polite"
        style="display:none;position:fixed;right:1rem;bottom:1rem;z-index:9999;max-width:20rem;background:#fff;padding:.75rem 1rem;border-radius:.5rem;box-shadow:0 2px 8px rgba(0,0,0,.15);font-size:.9rem;">
        Need help? <a href="{{ $webchatContactUrl }}">Contact Us</a> or call
        <a href="tel:+19733941000">(973) 394-1000</a>.
    </div>

    <noscript>
        <div style="position:fixed;right:1rem;bottom:1rem;z-index:9999;max-width:20rem;background:#fff;padding:.75rem 1rem;border-radius:.5rem;box-shadow:0 2px 8px rgba(0,0,0,.15);font-size:.9rem;">
            <a href="{{ $webchatChatUrl }}">Chat With Us</a> — live chat needs JavaScript.
            You can also call <a href="tel:+19733941000">(973) 394-1000</a>.
        </div>
    </noscript>
@else
    {{-- Chat is not configured: show a contact fallback, never an error. --}}
    <div id="jm-webchat-fallback" class="jm-webchat-fallback" role="status" aria-live="polite"
        style="position:fixed;right:1rem;bottom:1rem;z-index:9999;max-width:20rem;background:#fff;padding:.75rem 1rem;border-radius:.5rem;box-shadow:0 2px 8px rgba(0,0,0,.15);font-size:.9rem;">
        Live chat is unavailable.
        <a href="{{ $webchatContactUrl }}">Contact Us</a> or call
        <a href="tel:+19733941000">(973) 394-1000</a>.
    </div>

    <noscript>
        <div style="position:fixed;right:1rem;bottom:1rem;z-index:9999;max-width:20rem;background:#fff;padding:.75rem 1rem;border-radius:.5rem;box-shadow:0 2px 8px rgba(0,0,0,.15);font-size:.9rem;">
            <a href="{{ $webchatContactUrl }}">Contact Us</a> — live chat needs JavaScript.
            You can also call <a href="tel:+19733941000">(973) 394-1000</a>.
        </div>
    </noscript>
@endif
