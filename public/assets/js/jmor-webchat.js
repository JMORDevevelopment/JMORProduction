(function () {
    'use strict';

    var styleScript = document.querySelector('script[data-jmor-webchat-style]');
    var styleUrl = styleScript ? styleScript.getAttribute('data-jmor-webchat-style') : null;
    var fontUrl = 'https://fonts.googleapis.com/css2?family=Archivo:wght@600;700;800&family=Source+Sans+3:wght@400;500;600;700&display=swap';
    var initializedFrames = new WeakSet();
    var frameStates = new WeakMap();

    function getFrameDocument(frame) {
        try {
            return frame.contentDocument || null;
        } catch (error) {
            return null;
        }
    }

    function isFullscreen(frame) {
        return frame.style.width === '100%' && frame.style.height === '100%';
    }

    function injectFrameAssets(doc) {
        if (!doc || !doc.documentElement || !doc.head || !doc.querySelector('#rainbow-chat')) {
            return;
        }

        doc.documentElement.classList.add('jmor-webchat-document');

        if (!doc.getElementById('jmor-webchat-fonts')) {
            var fontLink = doc.createElement('link');
            fontLink.id = 'jmor-webchat-fonts';
            fontLink.rel = 'stylesheet';
            fontLink.href = fontUrl;
            doc.head.appendChild(fontLink);
        }

        if (styleUrl && !doc.getElementById('jmor-webchat-style')) {
            var styleLink = doc.createElement('link');
            styleLink.id = 'jmor-webchat-style';
            styleLink.rel = 'stylesheet';
            styleLink.href = styleUrl;
            doc.head.appendChild(styleLink);
        }

        var success = doc.querySelector('#rainbow-chat .contactSuccess');
        if (success) {
            success.setAttribute('role', 'status');
            success.setAttribute('aria-live', 'polite');
        }

        var failed = doc.querySelector('#rainbow-chat .contactFailed');
        if (failed) {
            failed.setAttribute('role', 'alert');
            failed.setAttribute('aria-live', 'assertive');
        }

        var loader = doc.querySelector('#rainbow-chat .cLoad');
        if (loader) {
            loader.setAttribute('role', 'status');
            loader.setAttribute('aria-live', 'polite');
        }
    }

    function initializeFrame(frame) {
        if (!frame || frame.tagName !== 'IFRAME' || initializedFrames.has(frame)) {
            return;
        }

        initializedFrames.add(frame);

        var parsedBottom = parseFloat(frame.style.bottom);
        var lastBottom = isNaN(parsedBottom) ? -392 : parsedBottom;
        var state = {
            open: lastBottom > -1,
            fullscreen: isFullscreen(frame)
        };

        frameStates.set(frame, state);

        function applyState() {
            frame.classList.toggle('jmor-webchat-open', state.open);
            frame.classList.toggle('jmor-webchat-is-fullscreen', state.fullscreen);

            if (document.documentElement) {
                document.documentElement.classList.toggle('jmor-webchat-page-open', state.open);
            }

            var doc = getFrameDocument(frame);
            if (doc && doc.documentElement) {
                doc.documentElement.classList.toggle('jmor-webchat-is-open', state.open);
                doc.documentElement.classList.toggle('jmor-webchat-is-fullscreen', state.fullscreen);
            }
        }

        function setOpen(open) {
            if (state.open === open) {
                applyState();
                return;
            }

            state.open = open;
            applyState();
        }

        applyState();

        var styleObserver = new MutationObserver(function () {
            var fullscreen = isFullscreen(frame);

            if (fullscreen !== state.fullscreen) {
                state.fullscreen = fullscreen;
                applyState();
            }

            var bottom = parseFloat(frame.style.bottom);

            if (isNaN(bottom) || bottom === lastBottom) {
                return;
            }

            var delta = bottom - lastBottom;
            lastBottom = bottom;

            if (delta > 0.1) {
                setOpen(true);
            } else if (delta < -0.1) {
                setOpen(false);
            }
        });

        styleObserver.observe(frame, {
            attributes: true,
            attributeFilter: ['style']
        });

        frame.addEventListener('load', function () {
            injectFrameAssets(getFrameDocument(frame));
            applyState();
        });

        var initialDocument = getFrameDocument(frame);
        if (initialDocument && initialDocument.readyState === 'complete' && initialDocument.querySelector('#rainbow-chat')) {
            injectFrameAssets(initialDocument);
            applyState();
        }
    }

    function scanForChatFrame() {
        var frame = document.getElementById('rainbow-chat');

        if (frame) {
            initializeFrame(frame);
        }
    }

    function start() {
        var observer = new MutationObserver(scanForChatFrame);
        observer.observe(document.documentElement, {
            childList: true,
            subtree: true
        });
        scanForChatFrame();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
})();
