{{-- Offline status bar. It keeps the current page visible when the connection drops. --}}
<div id="jm-offline-bar" class="jm-offline-bar" role="status" aria-live="polite" hidden>
    <span class="jm-offline-bar__dot" aria-hidden="true"></span>
    <span class="jm-offline-bar__text">You are offline. The page stays available, but links and forms wait for the connection.</span>
</div>

<style>
.jm-offline-bar {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    z-index: 10000;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    padding: 0.5rem 1rem;
    background: #7a2e0e;
    color: #fff;
    font-size: 0.9rem;
    text-align: center;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.25);
}
.jm-offline-bar[hidden] { display: none !important; }
.jm-offline-bar--online { background: #1e7a3c; }
.jm-offline-bar__dot {
    width: 0.55rem;
    height: 0.55rem;
    border-radius: 50%;
    background: currentColor;
    flex: none;
}
</style>

<script>
(function () {
    var bar = document.getElementById('jm-offline-bar');
    if (!bar) { return; }

    var label = bar.querySelector('.jm-offline-bar__text');
    var offlineMessage = 'You are offline. The page stays available, but links and forms wait for the connection.';
    var backOnlineMessage = 'Back online.';
    var retryQueue = [];
    var hideTimer = null;

    function isOnline() {
        return navigator.onLine !== false;
    }

    function showBar(message, tone) {
        if (hideTimer) {
            clearTimeout(hideTimer);
            hideTimer = null;
        }
        label.textContent = message;
        bar.classList.toggle('jm-offline-bar--online', tone === 'online');
        bar.hidden = false;
    }

    function showOffline(message) {
        showBar(message || offlineMessage, 'offline');
    }

    function hideBar() {
        bar.hidden = true;
    }

    function flushRetryQueue() {
        var pending = retryQueue.slice();
        retryQueue = [];
        pending.forEach(function (callback) {
            try {
                callback();
            } catch (error) {
                // Keep the page alive if a retried action fails.
            }
        });
    }

    function blockWhileOffline(event, message) {
        if (isOnline()) { return; }
        event.preventDefault();
        event.stopPropagation();
        showOffline(message);
    }

    window.jmorOffline = {
        isOnline: isOnline,
        retry: function (callback) {
            if (isOnline()) {
                callback();
                return;
            }
            retryQueue.push(callback);
            showOffline();
        }
    };

    window.addEventListener('offline', function () {
        showOffline();
    });

    window.addEventListener('online', function () {
        flushRetryQueue();
        showBar(backOnlineMessage, 'online');
        hideTimer = setTimeout(hideBar, 3000);
        document.dispatchEvent(new CustomEvent('jmor:online'));
    });

    // Forms need the network. Block them while offline and keep the page visible.
    document.addEventListener('submit', function (event) {
        blockWhileOffline(event, 'You are offline. This form was not sent. Try again when the connection returns.');
    }, true);

    // Same-tab links would hit the browser error page. Block them until online.
    document.addEventListener('click', function (event) {
        if (isOnline() || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
            return;
        }
        var link = event.target.closest ? event.target.closest('a[href]') : null;
        if (!link || link.hasAttribute('download') || link.target === '_blank') {
            return;
        }
        var href = link.getAttribute('href');
        if (!href || href.charAt(0) === '#' || href.indexOf('javascript:') === 0 || href.indexOf('mailto:') === 0 || href.indexOf('tel:') === 0) {
            return;
        }
        blockWhileOffline(event, 'You are offline. This page will open when the connection returns.');
    });

    if (!isOnline()) {
        showOffline();
    }
})();
</script>
