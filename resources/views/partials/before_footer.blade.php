<section class="jm-newsletter" id="jm-newsletter-section">
    <div class="container">
        <div class="jm-newsletter__inner">
            <div class="jm-newsletter__intro">
                <div class="jm-eyebrow">The JMOR Newsletter</div>
                <h2>Tech tips with a side of fun</h2>
                <p class="jm-newsletter__sub">
                    We won&rsquo;t sell you shoes &mdash; but we will keep you in the loop.
                    IT insights, laughs, and the good stuff from JMOR, straight to your inbox.
                </p>
                <a href="{{ route('contact') }}" class="jm-btn jm-btn--outline">Contact Us</a>
            </div>

            <div class="jm-newsletter__panel">
                @php
                    $newsletterSuccess = session('newsletter_success');
                    $newsletterAlready = $newsletterSuccess !== null
                        && str_contains((string) $newsletterSuccess, 'already subscribed');
                @endphp

                @if ($newsletterSuccess || request()->cookie('jmor_newsletter_done'))
                    <div class="jm-newsletter__done" role="status"
                        @if ($newsletterSuccess) id="jm-newsletter-alert" @endif>
                        <div class="jm-newsletter__done-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="20 6 9 17 4 12"></polyline>
                            </svg>
                        </div>
                        <div class="jm-newsletter__done-copy">
                            <strong>
                                @if ($newsletterAlready)
                                    You&rsquo;re already on the list
                                @elseif ($newsletterSuccess)
                                    You&rsquo;re in!
                                @else
                                    You&rsquo;re subscribed
                                @endif
                            </strong>
                            <p>
                                @if ($newsletterAlready)
                                    No need to sign up again &mdash; we&rsquo;ve got you covered.
                                @elseif ($newsletterSuccess)
                                    {{ $newsletterSuccess }}
                                @else
                                    Thanks for joining the JMOR newsletter. Watch your inbox for fun, tech tips, and zero shoe sales.
                                @endif
                            </p>
                        </div>
                    </div>
                @else
                    @php
                        $newsletterErrors = [];
                        $nBag = ($errors ?? null);
                        if ($nBag !== null) {
                            foreach (['FNAME', 'LNAME', 'EMAIL', 'NEWSLETTER_CONSENT'] as $nField) {
                                if ($nBag->has($nField)) {
                                    $newsletterErrors[$nField] = $nBag->first($nField);
                                }
                            }
                        }
                    @endphp

                    @if (count($newsletterErrors))
                        <div class="jm-newsletter__alert jm-newsletter__alert--err" role="alert" id="jm-newsletter-alert">
                            @foreach (['FNAME' => 'First Name', 'LNAME' => 'Last Name', 'EMAIL' => 'Email', 'NEWSLETTER_CONSENT' => 'Consent'] as $field => $label)
                                @if (isset($newsletterErrors[$field]))
                                    <div>{{ $label }}: {{ $newsletterErrors[$field] }}</div>
                                @endif
                            @endforeach
                        </div>
                    @endif

                    @php($newsletterAction = config('newsletter.action') ?: route('newsletter.subscribe'))
                    <form action="{{ $newsletterAction }}" method="post"
                        class="jm-newsletter__form"
                        {{ config('newsletter.action') ? 'target="_blank"' : '' }}>
                        @csrf

                        <div class="jm-newsletter__fields">
                            <div class="jm-newsletter__field">
                                <label for="mce-FNAME">First name</label>
                                <input type="text" name="FNAME" id="mce-FNAME" autocomplete="given-name" required>
                            </div>
                            <div class="jm-newsletter__field">
                                <label for="mce-LNAME">Last name</label>
                                <input type="text" name="LNAME" id="mce-LNAME" autocomplete="family-name" required>
                            </div>
                            <div class="jm-newsletter__field jm-newsletter__field--full">
                                <label for="mce-EMAIL">Email address</label>
                                <input type="email" name="EMAIL" id="mce-EMAIL" autocomplete="email" required>
                            </div>
                        </div>

                        <label class="jm-newsletter__consent" for="mc-embedded-subscribe-consent">
                            <input type="checkbox" name="NEWSLETTER_CONSENT" value="I agree"
                                id="mc-embedded-subscribe-consent" required>
                            <span>
                                I agree to receive the JMOR newsletter and accept the
                                <a href="{{ route('privacy-policy') }}" target="_blank" rel="noopener">Privacy Policy</a>.
                            </span>
                        </label>

                        <div class="jm-newsletter__honeypot" aria-hidden="true">
                            <input type="text" name="b_162c559900d0da871b5ac38b9_8ad51d0bdf" tabindex="-1" value="">
                        </div>

                        <button type="submit" name="subscribe" class="jm-btn jm-btn--orange jm-newsletter__submit">
                            Subscribe
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </div>
</section>

<script>
    (function () {
        var target = document.getElementById('jm-newsletter-alert');
        if (!target) {
            return;
        }

        if ('scrollRestoration' in history) {
            history.scrollRestoration = 'manual';
        }

        function scrollToNewsletter() {
            var section = document.getElementById('jm-newsletter-section');
            if (!section) {
                return;
            }
            var top = section.getBoundingClientRect().top + window.pageYOffset - 24;
            if (top < 0) {
                top = 0;
            }
            window.scrollTo({ top: top, behavior: 'smooth' });
        }

        scrollToNewsletter();
        window.addEventListener('load', scrollToNewsletter);
        setTimeout(scrollToNewsletter, 120);
        setTimeout(scrollToNewsletter, 400);
    })();
</script>
