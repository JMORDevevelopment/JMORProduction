@extends('layouts.app')

@section('title', $title)

@include('partials.style_file')

@section('content')
    <section class="wt-section text-center inner-page-header contact-page-header">
        <div class="container">
            <div class="row justify-content-md-center align-items-center text-white">
                <div class="col-md-8">
                    <div class="text-center">
                        <div class="jm-eyebrow jm-eyebrow--light">Let&rsquo;s talk</div>
                        <h1 class="display-sm-4 display-lg-3">Request Information</h1>
                        <p class="contact-page-header__sub">Tell us what you need and our team will follow up with the right next step.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <main class="contact-page" role="main">
        <section class="wt-section">
            <div class="container">
                <div class="contact-form-head">
                    <h2>Tell us about your project</h2>
                    <p>Share a few details and we will get back to you.</p>
                </div>

                <div class="row contact-layout justify-content-center align-items-start">
                    <div class="col-lg-8">
                        <div class="contact-form-card jm-request-card">
                            @if(session('request_success'))
                                <div class="jm-request-success" role="alert" aria-live="polite">
                                    <div class="jm-request-success__icon" aria-hidden="true">
                                        <i class="fa fa-check"></i>
                                    </div>
                                    <h2>Request received</h2>
                                    <p>{{ session('request_success') }}</p>
                                    <a href="{{ route('request-information') }}" class="btn btn-primary btn-pill px-4 py-2">
                                        Submit another request
                                    </a>
                                </div>
                            @else
                                <form class="contact-form" action="{{ route('request-information.validate') }}" method="post">
                                    @csrf

                                    @if(isset($error['error_exists']))
                                        <div class="alert alert-danger" role="alert">
                                            {{ $error['error_exists'] }}
                                        </div>
                                    @endif

                                    @if(!empty($error))
                                        <div class="alert alert-danger" role="alert">
                                            Please correct the highlighted fields and try again.
                                        </div>
                                    @endif

                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <div class="form-group contact-field{{ isset($error['first_name']) ? ' has-error' : '' }}">
                                                <label class="contact-field__label" for="first_name">First name <span class="text-danger" aria-hidden="true">*</span></label>
                                                <input type="text" name="first_name" class="form-control form-control-lg"
                                                    placeholder="e.g. Jane" id="first_name" value="{{ $first_name }}"
                                                    maxlength="80" autocomplete="given-name" required>
                                                @if(isset($error['first_name']))
                                                    <span class="help-block text-danger d-block">{{ $error['first_name'] }}</span>
                                                @endif
                                            </div>
                                        </div>

                                        <div class="col-md-6">
                                            <div class="form-group contact-field{{ isset($error['last_name']) ? ' has-error' : '' }}">
                                                <label class="contact-field__label" for="last_name">Last name <span class="text-danger" aria-hidden="true">*</span></label>
                                                <input type="text" name="last_name" class="form-control form-control-lg"
                                                    placeholder="e.g. Doe" id="last_name" value="{{ $last_name }}"
                                                    maxlength="80" autocomplete="family-name" required>
                                                @if(isset($error['last_name']))
                                                    <span class="help-block text-danger d-block">{{ $error['last_name'] }}</span>
                                                @endif
                                            </div>
                                        </div>

                                        <div class="col-md-6">
                                            <div class="form-group contact-field{{ isset($error['company']) ? ' has-error' : '' }}">
                                                <label class="contact-field__label" for="company">Company <span class="text-danger" aria-hidden="true">*</span></label>
                                                <input type="text" name="company" class="form-control form-control-lg"
                                                    placeholder="Company name" id="company" value="{{ $company }}"
                                                    maxlength="100" autocomplete="organization" required>
                                                @if(isset($error['company']))
                                                    <span class="help-block text-danger d-block">{{ $error['company'] }}</span>
                                                @endif
                                            </div>
                                        </div>

                                        <div class="col-md-6">
                                            <div class="form-group contact-field{{ isset($error['email']) ? ' has-error' : '' }}">
                                                <label class="contact-field__label" for="email">Email <span class="text-danger" aria-hidden="true">*</span></label>
                                                <input type="email" name="email" class="form-control form-control-lg"
                                                    placeholder="you@company.com" id="email" value="{{ $email }}"
                                                    maxlength="80" autocomplete="email" required>
                                                @if(isset($error['email']))
                                                    <span class="help-block text-danger d-block">{{ $error['email'] }}</span>
                                                @endif
                                            </div>
                                        </div>

                                        <div class="col-md-6">
                                            <div class="form-group contact-field{{ isset($error['phone']) ? ' has-error' : '' }}">
                                                <label class="contact-field__label" for="phone">Phone <span class="text-danger" aria-hidden="true">*</span></label>
                                                <input type="tel" inputmode="tel" name="phone" class="form-control form-control-lg"
                                                    placeholder="(973) 555-1212" id="phone" value="{{ $phone }}"
                                                    required maxlength="50" autocomplete="tel" data-input-filter="phone"
                                                    pattern="[0-9\s\-\+\(\)xX#]+"
                                                    title="Enter a valid phone number, for example (973) 555-1212 or +44 20 7946 0958.">
                                                @if(isset($error['phone']))
                                                    <span class="help-block text-danger d-block">{{ $error['phone'] }}</span>
                                                @endif
                                            </div>
                                        </div>

                                        <div class="col-md-6">
                                            <div class="form-group contact-field{{ isset($error['fax']) ? ' has-error' : '' }}">
                                                <label class="contact-field__label" for="fax">Fax <span class="text-muted">(optional)</span></label>
                                                <input type="tel" inputmode="tel" name="fax" class="form-control form-control-lg"
                                                    placeholder="Fax number" id="fax" value="{{ $fax }}" maxlength="50"
                                                    data-input-filter="phone">
                                                @if(isset($error['fax']))
                                                    <span class="help-block text-danger d-block">{{ $error['fax'] }}</span>
                                                @endif
                                            </div>
                                        </div>

                                        <div class="col-md-8">
                                            <div class="form-group contact-field{{ isset($error['address']) ? ' has-error' : '' }}">
                                                <label class="contact-field__label" for="address">Address <span class="text-muted">(optional)</span></label>
                                                <input type="text" name="address" class="form-control form-control-lg"
                                                    placeholder="Street address" id="address" value="{{ $address }}"
                                                    maxlength="255" autocomplete="street-address">
                                                @if(isset($error['address']))
                                                    <span class="help-block text-danger d-block">{{ $error['address'] }}</span>
                                                @endif
                                            </div>
                                        </div>

                                        <div class="col-md-4">
                                            <div class="form-group contact-field{{ isset($error['suite']) ? ' has-error' : '' }}">
                                                <label class="contact-field__label" for="suite">Suite / floor <span class="text-muted">(optional)</span></label>
                                                <input type="text" name="suite" class="form-control form-control-lg"
                                                    placeholder="Suite 3" id="suite" value="{{ $suite }}" maxlength="255">
                                                @if(isset($error['suite']))
                                                    <span class="help-block text-danger d-block">{{ $error['suite'] }}</span>
                                                @endif
                                            </div>
                                        </div>

                                        <div class="col-md-4">
                                            <div class="form-group contact-field{{ isset($error['city']) ? ' has-error' : '' }}">
                                                <label class="contact-field__label" for="city">City <span class="text-muted">(optional)</span></label>
                                                <input type="text" name="city" class="form-control form-control-lg"
                                                    placeholder="City" id="city" value="{{ $city }}" maxlength="255"
                                                    autocomplete="address-level2">
                                                @if(isset($error['city']))
                                                    <span class="help-block text-danger d-block">{{ $error['city'] }}</span>
                                                @endif
                                            </div>
                                        </div>

                                        <div class="col-md-4">
                                            <div class="form-group contact-field{{ isset($error['state']) ? ' has-error' : '' }}">
                                                <label class="contact-field__label" for="state">State <span class="text-muted">(optional)</span></label>
                                                <input type="text" name="state" class="form-control form-control-lg"
                                                    placeholder="NJ" id="state" value="{{ $state }}" maxlength="80"
                                                    autocomplete="address-level1">
                                                @if(isset($error['state']))
                                                    <span class="help-block text-danger d-block">{{ $error['state'] }}</span>
                                                @endif
                                            </div>
                                        </div>

                                        <div class="col-md-4">
                                            <div class="form-group contact-field{{ isset($error['zip']) ? ' has-error' : '' }}">
                                                <label class="contact-field__label" for="zip">ZIP <span class="text-muted">(optional)</span></label>
                                                <input type="text" name="zip" class="form-control form-control-lg"
                                                    placeholder="07417" id="zip" value="{{ $zip }}" maxlength="10"
                                                    data-input-filter="zip" autocomplete="postal-code"
                                                    pattern="[A-Za-z0-9\s\-]{1,10}"
                                                    title="Enter a ZIP or postal code using letters, numbers, spaces, and hyphens.">
                                                @if(isset($error['zip']))
                                                    <span class="help-block text-danger d-block">{{ $error['zip'] }}</span>
                                                @endif
                                            </div>
                                        </div>

                                        <div class="col-12">
                                            <div class="form-group contact-field{{ isset($error['service_intersted']) ? ' has-error' : '' }}">
                                                <label class="contact-field__label" for="service_intersted">What services are you interested in? <span class="text-danger" aria-hidden="true">*</span></label>
                                                <select name="service_intersted" id="service_intersted" class="form-select form-select-lg" required>
                                                    <option value="">Select a service</option>
                                                    @foreach($services as $service)
                                                        <option value="{{ $service }}" {{ $service_intersted === $service ? 'selected' : '' }}>{{ $service }}</option>
                                                    @endforeach
                                                </select>
                                                @if(isset($error['service_intersted']))
                                                    <span class="help-block text-danger d-block">{{ $error['service_intersted'] }}</span>
                                                @endif
                                            </div>
                                        </div>

                                        <div class="col-12">
                                            <div class="form-group contact-field{{ isset($error['message']) ? ' has-error' : '' }}">
                                                <label class="contact-field__label" for="message">How can we help? <span class="text-danger" aria-hidden="true">*</span></label>
                                                <textarea rows="5" class="form-control form-control-lg"
                                                    placeholder="Tell us a little about your project or the support you need."
                                                    id="message" name="message" maxlength="5000" required>{{ $message }}</textarea>
                                                @if(isset($error['message']))
                                                    <span class="help-block text-danger d-block">{{ $error['message'] }}</span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>

                                    <input type="hidden" name="protection_question" id="protection_question" />
                                    <input name="firstNumber" type="hidden" id="random_number1" value="{{ $random_number1 }}" />
                                    <input name="secondNumber" type="hidden" id="random_number2" value="{{ $random_number2 }}" />
                                    @if(isset($error['protection_question']))
                                        <span class="help-block text-danger d-block">{{ $error['protection_question'] }}</span>
                                    @endif

                                    <div class="jm-request-captcha">
                                        <div class="jm-request-captcha__head">
                                            <strong><i class="fa fa-lock" aria-hidden="true"></i> Drag To Verify</strong>
                                            <small>Slide the puzzle piece to unlock the submit button</small>
                                        </div>
                                        <div class="jm-request-captcha__body">
                                            <div id="captcha"></div>
                                        </div>
                                    </div>

                                    <div id="qasubmitBtn" class="contact-submit" style="display: none;">
                                        <button class="btn btn-primary btn-pill px-4 py-2" type="submit">Submit Request</button>
                                    </div>
                                </form>
                            @endif
                        </div>
                    </div>

                    <div class="col-lg-4">
                        <aside class="jm-request-sidebar">
                            <h2>Latest insights</h2>
                            @forelse($latestPosts as $latestPost)
                                <a class="jm-request-sidebar__item"
                                    href="{{ route('blog.detail', \Illuminate\Support\Str::after($latestPost->link, 'blog/')) }}">
                                    <span class="jm-request-sidebar__date">{{ date('M j, Y', strtotime($latestPost->published)) }}</span>
                                    <span class="jm-request-sidebar__title">{{ $latestPost->name }}</span>
                                    <span class="jm-request-sidebar__cta">Read article &rarr;</span>
                                </a>
                            @empty
                                <p class="mb-0 text-muted">No articles yet.</p>
                            @endforelse
                        </aside>
                    </div>
                </div>
            </div>
        </section>
        @include('partials.before_footer')
    </main>
@endsection

@include('partials.script_file')
