{{-- Foundation/vendor scripts: @prepend keeps them first in the scripts stack (as in CI, where jQuery loaded at the start). --}}
@prepend('scripts')
<!-- JS Script Files -->
<!-- Global Vendor -->
<script src="{{ asset('assets_2/vendors/jquery.min.js') }}"></script>
<script src="{{ asset('assets_2/vendors/jquery.migrate.min.js') }}"></script>
<script src="{{ asset('assets_2/vendors/bootstrap/js/bootstrap.min.js') }}"></script>
<script src="{{ asset('assets_2/vendors/aos/aos.js') }}"></script>

<!-- Components Vendor --> 
<script src="{{ asset('assets_2/vendors/slick-carousel/slick.min.js') }}"></script>
<script src="{{ asset('assets_2/vendors/ace-responsive-menu/ace-responsive-menu.js') }}"></script>
<!-- Plugin Initialize -->
<script src="{{ asset('assets_2/js/global.js') }}"></script>
<script src="{{ asset('assets_2/vendors/carousel.js') }}"></script>

<!-- Slider Captcha -->
<script src="{{ asset('assets/plugins/image-puzzle-slider-captcha/disk/longbow.slidercaptcha.min.js') }}"></script>
<script>
    if ($('#captcha').length) {
        var captchaWidth = Math.floor($('#captcha').parent().innerWidth());
        captchaWidth = Math.min(280, Math.max(160, captchaWidth || 280));
        var captcha = sliderCaptcha({
            id: 'captcha',
            width: captchaWidth,
            crossOrigin: true,
            headers: { 'Access-Control-Allow-Origin': 'https://imgs.blazor.zone' },
            onSuccess: function() {
                $('#qasubmitBtn').show();
                if ($('#random_number1').length) {
                    var num_one = $('#random_number1').val();
                    var num_two = $('#random_number2').val();
                    var protection_question = Number(num_one) + Number(num_two);
                    $('#protection_question').val(protection_question);
                }
                setTimeout(function() {
                    resetCaptcha();
                }, 300000);
            },
            onFail: function() {
                $('#qasubmitBtn').hide();
            },
            onRefresh: function() {
                $('#qasubmitBtn').hide();
            }
        });
        var resetCaptcha = function() {
            captcha.reset();
            $('#qasubmitBtn').hide();
        };
    }
    // Talk-show captcha lives inside a hidden multi-step form; init it
    // only once its container is visible so the slider has real dimensions.
    window.jmorInitTalkShowCaptcha = function() {
        if (window.__jmorTsCaptchaReady || !document.getElementById('captchab')) {
            return;
        }
        if (typeof sliderCaptcha === 'undefined') {
            return;
        }
        // The plugin has a fixed 280px default. Fit it to the card so the
        // slider cannot travel past the container on narrow screens.
        var captchaWidth = Math.floor($('#captchab').parent().innerWidth());
        captchaWidth = Math.min(280, Math.max(160, captchaWidth || 280));
        window.__jmorTsCaptchaReady = true;
        window.captchab = sliderCaptcha({
            id: 'captchab',
            width: captchaWidth,
            crossOrigin: true,
            headers: { 'Access-Control-Allow-Origin': 'https://imgs.blazor.zone' },
            onSuccess: function() {
                $('#qasubmitBtnb').prop('disabled', false);
                $('#ts_submit_hint').hide();
                if ($('#random_number1b').length) {
                    var num_one = $('#random_number1b').val();
                    var num_two = $('#random_number2b').val();
                    var protection_question = Number(num_one) + Number(num_two);
                    $('#protection_questionb').val(protection_question);
                }
                setTimeout(function() {
                    resetCaptchaB();
                }, 300000);
            },
            onFail: function() {
                $('#qasubmitBtnb').prop('disabled', true);
                $('#ts_submit_hint').show();
            },
            onRefresh: function() {
                $('#qasubmitBtnb').prop('disabled', true);
                $('#ts_submit_hint').show();
            }
        });
        var resetCaptchaB = function() {
            window.captchab.reset();
            $('#qasubmitBtnb').prop('disabled', true);
            $('#ts_submit_hint').show();
        };
    };
    if ($('#captchab').length && !$('#captchab').closest('.ts-step').is('[hidden]')) {
        window.jmorInitTalkShowCaptcha();
    }

    function applyInputFilters() {
        document.querySelectorAll('[data-input-filter]').forEach(function (input) {
            var filter = input.getAttribute('data-input-filter');

            input.addEventListener('input', function () {
                var value = this.value;
                var start = this.selectionStart || value.length;
                var cleaned = value;

                if (filter === 'phone') {
                    cleaned = value.replace(/[^0-9+\-()\sxX#]/g, '');
                } else if (filter === 'zip') {
                    cleaned = value.replace(/[^a-zA-Z0-9\s\-]/g, '').slice(0, 10);
                }

                if (cleaned !== value) {
                    var removed = value.length - cleaned.length;
                    this.value = cleaned;
                    this.setSelectionRange(
                        Math.max(0, start - removed),
                        Math.max(0, start - removed)
                    );
                }

                this.setCustomValidity('');
            });

            if (filter === 'phone') {
                input.addEventListener('blur', function () {
                    var label = this.id === 'fax' ? 'fax number' : 'phone number';
                    this.setCustomValidity(this.value !== '' && !/\d/.test(this.value)
                        ? 'Enter a ' + label + ' with at least one digit.'
                        : '');
                });
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', applyInputFilters);
    } else {
        applyInputFilters();
    }
</script>

@endprepend