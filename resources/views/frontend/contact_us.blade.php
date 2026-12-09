@extends('layouts.app')

@section('title', $title)

@include('partials.style_file')

@section('content')
    <section class="wt-section text-center inner-page-header contact-page-header">
        <div class="container">
            <div class="row justify-content-md-center align-items-center text-white">
                <div class="col-md-8">
                    <div class="text-center">
                        <div class="jm-eyebrow jm-eyebrow--light">Get in touch</div>
                        <h1 class="display-sm-4 display-lg-3">Contact Us</h1>
                        <p class="contact-page-header__sub">Questions, IT support, technology assessments, or guest pitches — reach our team directly.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <main class="contact-page" role="main">
        <section class="wt-section bg-light contact-tiles-section">
            <div class="container">
                @php
                    $phoneDigits = preg_replace('/\D/', '', (string) $phone_number);
                    $phoneTel = $phoneDigits === ''
                        ? null
                        : (strlen($phoneDigits) === 11 && str_starts_with($phoneDigits, '1')
                            ? '+'.$phoneDigits
                            : '+1'.$phoneDigits);
                @endphp
                <div class="text-center mb-4">
                    <a href="{{ route('request-information') }}" class="btn btn-primary btn-pill px-4 contact-assessment-cta"
                        data-conversion="technology_assessment">
                        <i class="fa fa-clipboard-check" aria-hidden="true"></i> Start with a Technology Assessment
                    </a>
                </div>
                <div class="row contact-tiles">
                    <div class="col-sm-6 col-lg-3 text-center">
                        <button type="button" class="contact-action border-0 bg-transparent w-100"
                                onclick="inquiryform()"
                                aria-label="Web inquiry: jump to the inquiry form">
                            <span class="contact-tile__icon" aria-hidden="true">
                                <i class="fa fa-envelope"></i>
                            </span>
                            <span class="h5 d-block contact-tile__title">Web Inquiry</span>
                            <span class="mb-0 d-block contact-tile__sub">Inquire Now</span>
                        </button>
                    </div>
                    <div class="col-sm-6 col-lg-3 text-center">
                        <button type="button" class="contact-action border-0 bg-transparent w-100"
                                onclick="inquiryformtwo()"
                                aria-label="Talk show guest: jump to the guest application form">
                            <span class="contact-tile__icon" aria-hidden="true">
                                <i class="fa fa-microphone"></i>
                            </span>
                            <span class="h5 d-block contact-tile__title">Talk Show Guest</span>
                            <span class="mb-0 d-block contact-tile__sub">Apply Now</span>
                        </button>
                    </div>
                    <div class="col-sm-6 col-lg-3 text-center">
                        <a class="contact-action d-block w-100 text-decoration-none"
                           href="{{ config('services.webchat.chat_url') }}" target="_blank" rel="noopener"
                           data-chat-launch
                           aria-label="Chat with a JMOR representative (opens in a new tab)">
                            <span class="contact-tile__icon" aria-hidden="true">
                                <i class="fa fa-comment-dots"></i>
                            </span>
                            <span class="h5 d-block contact-tile__title">Chat With Us</span>
                            <span class="mb-0 d-block contact-tile__sub">Message now</span>
                        </a>
                    </div>
                    <div class="col-sm-6 col-lg-3 text-center">
                        @if($phoneTel)
                            <a class="contact-action d-block w-100 text-decoration-none"
                               href="tel:{{ $phoneTel }}"
                               aria-label="Call us at {{ $phone_number }}">
                                <span class="contact-tile__icon" aria-hidden="true">
                                    <i class="fa fa-phone"></i>
                                </span>
                                <span class="h5 d-block contact-tile__title">Call Us</span>
                                <span class="mb-0 d-block contact-tile__sub">{{ $phone_number }}</span>
                            </a>
                        @else
                            <div class="contact-action d-block w-100">
                                <span class="contact-tile__icon" aria-hidden="true">
                                    <i class="fa fa-phone"></i>
                                </span>
                                <span class="h5 d-block contact-tile__title">Call Us</span>
                                <span class="mb-0 d-block contact-tile__sub">{{ $phone_number }}</span>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </section>

        <section class="wt-section inquirysection">
            <div class="container">
                <div class="contact-form-head">
                    <h2 id="hed">Let us know</h2>
                    <p id="hed_sub">Tell us what you need and our team will get back to you.</p>
                </div>

                <div class="row contact-layout justify-content-center align-items-stretch" id="contact_layout">
                    <div id="map_box" class="col-lg-5 contact-map-col mb-4 mb-lg-0 order-2 order-lg-1">
                        @php
                            $addressLine = trim(preg_replace(
                                '/\s+/',
                                ' ',
                                strip_tags(str_replace(['<br>', '<br/>', '<br />'], ', ', (string) $address))
                            ));
                        @endphp
                        <div class="contact-map">
                            <iframe data-optional-embed
                                data-embed-src="https://www.google.com/maps?q={{ urlencode('799 Franklin Avenue, Suite 3, Franklin Lakes, NJ 07417') }}&output=embed"
                                data-embed-title="Map of 799 Franklin Avenue, Suite 3, Franklin Lakes, NJ 07417"
                                title="Map of 799 Franklin Avenue, Suite 3, Franklin Lakes, NJ 07417"
                                loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen=""></iframe>
                        </div>
                        <div class="contact-map-details">
                            <p class="mb-1">{!! nl2br(e(str_replace(['<br>', '<br/>', '<br />'], "\n", $address))) !!}</p>
                            <a href="https://maps.google.com/?q={{ urlencode($addressLine) }}"
                                target="_blank" rel="noopener" data-conversion="directions">Get directions &rarr;</a>
                        </div>
                    </div>
                    <div class="col-lg-7 contact-form-col order-1 order-lg-2">
                        <div class="contact-form-card">
                        @if($success)
                            <div id="contact-thanks" class="contact-thanks text-center" role="alert" aria-live="polite"
                                data-redirect-url="{{ route('contact') }}" data-redirect-delay="5000">
                                <div class="contact-thanks-card bg-white rounded shadow-sm p-5 mx-auto">
                                    <i class="fa fa-check-circle text-success fa-3x mb-3" aria-hidden="true"></i>
                                    <h2 class="h4">Thank you!</h2>
                                    <p class="mb-4">{{ $success }}</p>
                                    <p class="mb-2">This confirms your message was sent. A confirmation email is on its way.</p>
                                    <div class="d-flex justify-content-center flex-wrap mb-3 contact-thanks-actions">
                                        @if($phoneTel)
                                            <a class="btn btn-primary btn-pill px-4 mr-2 mb-2" href="tel:{{ $phoneTel }}">
                                                <i class="fa fa-phone" aria-hidden="true"></i> {{ $phone_number }}
                                            </a>
                                        @endif
                                        <a class="btn btn-outline-primary btn-pill px-4 mb-2" id="thanks-chat"
                                            href="{{ config('services.webchat.chat_url') }}" target="_blank" rel="noopener"
                                            data-chat-launch
                                            aria-label="Chat with a JMOR representative (opens in a new tab)">
                                            <i class="fa fa-comment-dots" aria-hidden="true"></i> Chat With Us
                                        </a>
                                        <button type="button" class="btn btn-success btn-pill px-4 mb-2" id="thanks-continue">
                                            <i class="fa fa-check" aria-hidden="true"></i> Continue
                                        </button>
                                    </div>
                                    <p class="text-muted small mb-0">Need help right away? Call us — returning to Contact Us in <span id="thanks-count">5</span> seconds.</p>
                                </div>
                            </div>
                        @endif

                        <form id="form_one" class="inquiry contact-form" action="{{ route('contact.submit') }}" method="post"
                              enctype="multipart/form-data" data-conversion="web_inquiry">
                            @csrf

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <div class="form-group contact-field{{ isset($error['name']) ? ' has-error' : '' }}">
                                        <label class="contact-field__label" for="contact_name">Full name <span class="text-danger" aria-hidden="true">*</span></label>
                                        <input type="text" class="form-control form-control-lg" id="contact_name"
                                               name="name" placeholder="e.g. Jane Doe" required autocomplete="name"
                                               value="{{ $name }}" />
                                        @if(isset($error['name']))
                                            <span class="help-block text-danger">{{ $error['name'] }}</span>
                                        @endif
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group contact-field{{ isset($error['email']) ? ' has-error' : '' }}">
                                        <label class="contact-field__label" for="email">Email <span class="text-danger" aria-hidden="true">*</span></label>
                                        <input type="email" name="email" class="form-control form-control-lg"
                                               placeholder="you@example.com" id="email" required autocomplete="email"
                                               value="{{ $email }}" />
                                        @if(isset($error['email']))
                                            <span class="help-block text-danger">{{ $error['email'] }}</span>
                                        @endif
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group contact-field{{ isset($error['phone']) ? ' has-error' : '' }}">
                                        <label class="contact-field__label" for="phone">Phone <span class="text-danger" aria-hidden="true">*</span></label>
                                        <input id="phone" name="phone" type="tel" inputmode="tel" autocomplete="tel"
                                               required
                                               pattern="[0-9\s\-\+\(\)]+(?:\s*(?:x|ext\.?|#)\s*\d{1,6})?"
                                               title="Enter a valid phone number, for example (973) 555-1212 or +44 20 7946 0958."
                                               class="form-control form-control-lg phone ph"
                                               placeholder="(973) 555-1212" value="{{ $phone }}">
                                        @if(isset($error['phone']))
                                            <span class="help-block text-danger">{{ $error['phone'] }}</span>
                                        @endif
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group contact-field{{ isset($error['reason']) ? ' has-error' : '' }}">
                                        <label class="contact-field__label" for="reason">Reason for contact <span class="text-danger" aria-hidden="true">*</span></label>
                                        <select name="reason" id="reason" class="form-select form-select-lg" required>
                                            <option value="">Select a reason</option>
                                            <option value="Already Client" {{ $reason === 'Already Client' ? 'selected' : '' }}>Already Client</option>
                                            <option value="Donate a Product to be Unboxed" {{ $reason === 'Donate a Product to be Unboxed' ? 'selected' : '' }}>Donate a Product to be Unboxed</option>
                                            <option value="General Inquiry" {{ $reason === 'General Inquiry' ? 'selected' : '' }}>General Inquiry</option>
                                            <option value="Employment &amp; Internships" {{ $reason === 'Employment & Internships' ? 'selected' : '' }}>Employment &amp; Internships</option>
                                            <option value="Technology Assessment" {{ $reason === 'Technology Assessment' ? 'selected' : '' }}>Technology Assessment</option>
                                            <option value="Residential Support" {{ $reason === 'Residential Support' ? 'selected' : '' }}>Residential Support</option>
                                            <option value="Business Support" {{ $reason === 'Business Support' ? 'selected' : '' }}>Business Support</option>
                                            <option value="Vendor" {{ $reason === 'Vendor' ? 'selected' : '' }}>Vendor</option>
                                        </select>
                                        @if(isset($error['reason']))
                                            <span class="help-block text-danger">{{ $error['reason'] }}</span>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <div id="resume_group" class="form-group contact-field contact-subpanel mt-4{{ isset($error['resume']) ? ' has-error' : '' }}" style="display: none;">
                                <div class="controls">
                                    <label for="resume" class="contact-field__label">Resume (PDF, max 5 MB) <span class="text-danger">*</span></label>
                                    <input type="file" name="resume" id="resume" accept="application/pdf,.pdf"
                                           class="form-control form-control-lg">
                                    @if(isset($error['resume']))
                                        <span class="help-block text-danger">{{ $error['resume'] }}</span>
                                    @endif
                                </div>
                            </div>

                            <div id="assessment_group" class="form-group contact-field contact-subpanel mt-4{{ isset($error['assessment_scope']) || isset($error['business_name']) || isset($error['business_type']) ? ' has-error' : '' }}" style="display: none;">
                                <div class="controls text-left">
                                    <label class="contact-field__label">Assessment type <span class="text-danger">*</span></label>
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="radio" name="assessment_scope"
                                               id="scope_residential" value="residential"
                                               {{ $assessment_scope === 'residential' ? 'checked' : '' }}>
                                        <label class="form-check-label" for="scope_residential">Residential</label>
                                    </div>
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="radio" name="assessment_scope"
                                               id="scope_business" value="business"
                                               {{ $assessment_scope === 'business' ? 'checked' : '' }}>
                                        <label class="form-check-label" for="scope_business">Business</label>
                                    </div>
                                    @if(isset($error['assessment_scope']))
                                        <span class="help-block text-danger d-block">{{ $error['assessment_scope'] }}</span>
                                    @endif

                                    <div id="business_fields" style="display: {{ $assessment_scope === 'business' ? 'block' : 'none' }};">
                                        <div class="row g-3 mt-2">
                                            <div class="col-md-6">
                                                <div class="form-group contact-field">
                                                    <label class="contact-field__label" for="business_name">Business name <span class="text-danger">*</span></label>
                                                    <input type="text" name="business_name" id="business_name"
                                                           class="form-control form-control-lg" placeholder="Business Name"
                                                           maxlength="100" value="{{ $business_name }}">
                                                    @if(isset($error['business_name']))
                                                        <span class="help-block text-danger">{{ $error['business_name'] }}</span>
                                                    @endif
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group contact-field">
                                                    <label class="contact-field__label" for="business_type">Business type <span class="text-danger">*</span></label>
                                                    <input type="text" name="business_type" id="business_type"
                                                           class="form-control form-control-lg" placeholder="e.g. Retail, Healthcare, Finance"
                                                           maxlength="100" value="{{ $business_type }}">
                                                    @if(isset($error['business_type']))
                                                        <span class="help-block text-danger">{{ $error['business_type'] }}</span>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="form-group contact-field mt-4{{ isset($error['message']) ? ' has-error' : '' }}">
                                <label class="contact-field__label" for="message">Message <span class="text-danger" aria-hidden="true">*</span></label>
                                <textarea rows="6" name="message" class="form-control form-control-lg"
                                          placeholder="Tell us a little about what you need." id="message" required
                                          maxlength="999">{{ $message }}</textarea>
                                @if(isset($error['message']))
                                    <span class="help-block text-danger">{{ $error['message'] }}</span>
                                @endif
                            </div>

                            <div class="control-group{{ isset($error['protection_question']) ? ' has-error' : '' }} text-left">
                                <label class="control-label text-left" style="font-weight:bold; text-align:left;"></label>
                                <div class="form-group mb-4">
                                    <input type="hidden" name="protection_question" class="form-control form-control-lg"
                                           placeholder="Protection question" id="protection_question" />
                                    <input name="firstNumber" type="hidden" id="random_number1" value="{{ $random_number1 }}" />
                                    <input name="secondNumber" type="hidden" id="random_number2" value="{{ $random_number2 }}" />
                                    @if(isset($error['protection_question']))
                                        <span class="help-block text-danger">{{ $error['protection_question'] }}</span>
                                    @endif
                                </div>
                            </div>

                            <div class="control-group">
                                <div class="slidercaptcha card">
                                    <div class="card-header">
                                        <span>Drag To Verify <small class="text-muted d-block">Slide the puzzle piece to unlock the Send button</small></span>
                                    </div>
                                    <div class="card-body">
                                        <div id="captcha"></div>
                                    </div>
                                </div>
                            </div>

                            <div id="qasubmitBtn" class="contact-submit" style="display: none;">
                                <button class="btn btn-primary btn-pill px-4 py-2" type="submit">Send Your Message</button>
                            </div>
                        </form>

                        @php
                            // After a validation error, reopen only the step that failed.
                            $errorStep = 1;
                            if (count($error)) {
                                $stepFields = [
                                    1 => ['name', 'last_name', 'company_name', 'phone', 'email'],
                                    2 => ['bio', 'work_name', 'work_detail', 'weblink', 'interview', 'counter'],
                                    3 => ['agreement_accepted', 'signature', 'protection_question'],
                                ];
                                foreach ($stepFields as $stepNumber => $fieldNames) {
                                    foreach ($fieldNames as $fieldName) {
                                        if (isset($error[$fieldName])) {
                                            $errorStep = $stepNumber;
                                            break 2;
                                        }
                                    }
                                }
                            }
                        @endphp

                        <form id="form_two" class="inquiry" style="display:none;"
                              onsubmit="return checkwork();"
                              action="{{ route('contact.interview') }}" method="post">
                            @csrf

                            @if(count($error))
                                <div class="alert alert-danger ts-error-summary" role="alert" id="ts-error-summary" tabindex="-1">
                                    <strong><i class="fa fa-exclamation-circle" aria-hidden="true"></i> Please fix the following before sending:</strong>
                                    <ul>
                                        @foreach($error as $fieldError)
                                            <li>{{ $fieldError }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            <nav class="ts-steps mb-4" aria-label="Application progress">
                                <span class="ts-step-pill{{ $errorStep === 1 ? ' active' : '' }}" data-step-pill="1">1. Contact</span>
                                <span class="ts-step-pill{{ $errorStep === 2 ? ' active' : '' }}" data-step-pill="2">2. Experience</span>
                                <span class="ts-step-pill{{ $errorStep === 3 ? ' active' : '' }}" data-step-pill="3">3. Agreement</span>
                            </nav>

                            <fieldset class="ts-step" data-step="1"{{ $errorStep !== 1 ? ' hidden' : '' }}>
                                <legend class="ts-step__title">Step 1: Contact information</legend>

                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <div class="ts-field{{ isset($error['name']) ? ' has-error' : '' }}">
                                            <label for="ts_name">First Name <span class="text-danger" aria-hidden="true">*</span></label>
                                            <input type="text" class="form-control" id="ts_name"
                                                   name="name" placeholder="e.g. Jane" required
                                                   value="{{ ($interview_old ?? false) ? old('name', '') : '' }}" />
                                            @if(isset($error['name']))
                                                <span class="help-block text-danger">{{ $error['name'] }}</span>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="ts-field{{ isset($error['last_name']) ? ' has-error' : '' }}">
                                            <label for="ts_last_name">Last Name <span class="text-danger" aria-hidden="true">*</span></label>
                                            <input type="text" class="form-control" id="ts_last_name"
                                                   name="last_name" placeholder="e.g. Doe" required
                                                   value="{{ old('last_name', '') }}" />
                                            @if(isset($error['last_name']))
                                                <span class="help-block text-danger">{{ $error['last_name'] }}</span>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="col-12">
                                        <div class="ts-field{{ isset($error['company_name']) ? ' has-error' : '' }}">
                                            <label for="ts_company">Company / Organization <small class="text-muted">(optional)</small></label>
                                            <input type="text" class="form-control" id="ts_company"
                                                   name="company_name" placeholder="e.g. Acme Corp"
                                                   value="{{ old('company_name', '') }}" />
                                            @if(isset($error['company_name']))
                                                <span class="help-block text-danger">{{ $error['company_name'] }}</span>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="col-12">
                                        <div class="ts-field">
                                            <label class="ts-switch" for="twophone">
                                                <input id="twophone" type="checkbox" class="swi" checked
                                                       aria-label="Toggle US phone format when you are a US resident">
                                                <span class="sliderp round"></span>
                                                <span class="ts-switch-row">
                                                    <span class="ts-switch-row__label">US Resident</span>
                                                    <small class="ts-switch-row__hint">On: US phone format. Toggle off if you live outside the US.</small>
                                                </span>
                                            </label>
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <div class="ts-field{{ isset($error['phone']) ? ' has-error' : '' }}">
                                            <label for="phoneb">Phone Number <span class="text-danger" aria-hidden="true">*</span></label>
                                            <input id="phoneb" name="phone" type="tel" inputmode="tel" autocomplete="tel"
                                                   aria-label="Phone number (US format)"
                                                   class="form-control phone bph" required
                                                   pattern="[0-9\s\-\+\(\)]+(?:\s*(?:x|ext\.?|#)\s*\d{1,6})?"
                                                   title="Enter a valid phone number, for example (973) 555-1212 or with an extension."
                                                   placeholder="(999) 999-9999 or with extension"
                                                   value="{{ ($interview_old ?? false) ? old('phone', '') : '' }}">
                                            <input id="phone_intl" name="" type="tel" inputmode="tel" autocomplete="tel"
                                                   aria-label="Phone number (international format)"
                                                   pattern="[0-9\s\-\+\(\)]+(?:\s*(?:x|ext\.?|#)\s*\d{1,6})?"
                                                   title="Enter a valid phone number, for example +44 20 7946 0958."
                                                   style="display: none;" class="form-control bphb"
                                                   placeholder="e.g. +44 20 7946 0958" value="{{ ($interview_old ?? false) ? old('phone', '') : '' }}">
                                            @if(isset($error['phone']))
                                                <span class="help-block text-danger">{{ $error['phone'] }}</span>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="ts-field{{ isset($error['email']) ? ' has-error' : '' }}">
                                            <label for="emailb">Email <span class="text-danger" aria-hidden="true">*</span></label>
                                            <input type="email" name="email" class="form-control" placeholder="you@example.com"
                                                   id="emailb" required value="{{ ($interview_old ?? false) ? old('email', '') : '' }}" />
                                            @if(isset($error['email']))
                                                <span class="help-block text-danger">{{ $error['email'] }}</span>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                <div class="ts-nav ts-nav--end">
                                    <button type="button" class="btn btn-primary ts-next" data-next="2">Next</button>
                                </div>
                            </fieldset>

                            <fieldset class="ts-step" data-step="2"{{ $errorStep !== 2 ? ' hidden' : '' }}>
                                <legend class="ts-step__title">Step 2: Experience and pitch</legend>

                                <div class="ts-field mb-4{{ isset($error['bio']) ? ' has-error' : '' }}">
                                    <label for="bio">Your Bio <span class="text-danger" aria-hidden="true">*</span></label>
                                    <textarea rows="6" name="bio" class="form-control"
                                              placeholder="Tell us about your background, expertise, and what you would bring to the show." id="bio" required
                                              maxlength="999">{{ old('bio', '') }}</textarea>
                                    @if(isset($error['bio']))
                                        <span class="help-block text-danger">{{ $error['bio'] }}</span>
                                    @endif
                                </div>

                                <div class="mb-4">
                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                                        <div>
                                            <h5 class="mb-1">Show Appearance or Past Experience</h5>
                                            <p class="text-muted small mb-0">Add each show, role, or experience below — at least one is required.</p>
                                        </div>
                                        <span id="work_count" class="ts-work-count" hidden>0 entries</span>
                                    </div>

                                    @php
                                        $oldWorkNames = old('work_name');
                                        $oldWorkDetails = old('work_detail');
                                        $oldWorkLinks = old('weblink');
                                        $oldWorkFrom = old('work_from');
                                        $oldWorkTo = old('work_to');
                                        $hasOldWorks = is_array($oldWorkNames) && $oldWorkNames !== [];
                                    @endphp
                                    <div id="append" class="ts-work-list" style="{{ $hasOldWorks ? 'display: flex;' : 'display: none;' }}">
                                        @if($hasOldWorks)
                                            @foreach($oldWorkNames as $oldIndex => $oldWorkName)
                                                @include('frontend.ajaxv', [
                                                    'id' => 900 + (int) $oldIndex,
                                                    'work_name' => (string) $oldWorkName,
                                                    'work_detail' => is_array($oldWorkDetails) ? (string) ($oldWorkDetails[$oldIndex] ?? '') : '',
                                                    'work_web' => is_array($oldWorkLinks) ? (string) ($oldWorkLinks[$oldIndex] ?? '') : '',
                                                    'work_from' => is_array($oldWorkFrom) ? (string) ($oldWorkFrom[$oldIndex] ?? '') : '',
                                                    'work_to' => is_array($oldWorkTo) ? (string) ($oldWorkTo[$oldIndex] ?? '') : '',
                                                ])
                                            @endforeach
                                        @endif
                                    </div>

                                    <div class="ts-work-composer">
                                        <div class="ts-work-composer__header">
                                            <span class="ts-work-composer__badge" aria-hidden="true">
                                                <i class="fa fa-plus"></i>
                                            </span>
                                            <div>
                                                <div class="ts-work-composer__title">Add a show, role, or experience</div>
                                                <div class="text-muted small">Fill in the details, then add it to your list.</div>
                                            </div>
                                        </div>

                                        <div class="ts-work-composer__fields">
                                            <div class="ts-work-composer__field">
                                                <label class="ts-work-label" for="work_name">Show or Experience <span class="text-danger" aria-hidden="true">*</span></label>
                                                <input type="text" id="work_name" class="form-control" value=""
                                                       placeholder="e.g. The Tonight Show, Senior Network Engineer"
                                                       aria-label="Show or experience name" maxlength="255">
                                            </div>

                                            <div class="ts-work-composer__row">
                                                <div class="ts-work-composer__field">
                                                    <label class="ts-work-label" for="work_from">From <span class="text-danger" aria-hidden="true">*</span></label>
                                                    <div class="ts-date" data-ts-date data-value="">
                                                        <select class="form-select ts-date__month" data-ts-date-month
                                                                aria-label="Experience start month">
                                                            <option value="">Month</option>
                                                        </select>
                                                        <select class="form-select ts-date__year" data-ts-date-year
                                                                aria-label="Experience start year">
                                                            <option value="">Year</option>
                                                        </select>
                                                        <input type="hidden" id="work_from" value="">
                                                    </div>
                                                </div>
                                                <div class="ts-work-composer__field">
                                                    <label class="ts-work-label" for="work_to">To <span class="text-danger" aria-hidden="true">*</span></label>
                                                    <div class="ts-date" data-ts-date data-value="">
                                                        <select class="form-select ts-date__month" data-ts-date-month
                                                                aria-label="Experience end month">
                                                            <option value="">Month</option>
                                                        </select>
                                                        <select class="form-select ts-date__year" data-ts-date-year
                                                                aria-label="Experience end year">
                                                            <option value="">Year</option>
                                                        </select>
                                                        <input type="hidden" id="work_to" value="">
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="text-muted small">Every entry needs a start and end month — use the current month if it’s ongoing.</div>

                                            <div class="ts-work-composer__field">
                                                <label class="ts-work-label" for="work_detail">Description <span class="ts-work-optional">optional</span></label>
                                                <textarea id="work_detail" class="form-control" rows="3" maxlength="500"
                                                          placeholder="Brief description of the show or your role"
                                                          aria-label="Show or experience description"></textarea>
                                            </div>

                                            <div class="ts-work-composer__field">
                                                <label class="ts-work-label" for="work_web">Web Link <span class="ts-work-optional">optional</span></label>
                                                <input type="url" id="work_web" class="form-control" value=""
                                                       placeholder="https://" aria-label="Show or experience web link">
                                            </div>
                                        </div>

                                        <div class="ts-work-composer__footer">
                                            <span class="ts-work-composer__hint small text-muted">You can add as many entries as you need.</span>
                                            <button type="button" id="add_work" class="btn btn-primary ts-work-composer__add"
                                                    aria-controls="append">
                                                <i class="fa fa-plus" aria-hidden="true"></i> Add to list
                                            </button>
                                        </div>
                                    </div>

                                    <span id="work_error" class="text-danger d-block mt-2" role="alert"></span>

                                    @if(isset($error['work_name']))
                                        <span class="help-block text-danger">{{ $error['work_name'] }}</span>
                                    @endif
                                </div>

                                <input type="hidden" id="counter" name="counter" value="{{ old('counter', 1) }}">

                                <div class="ts-field{{ isset($error['interview']) ? ' has-error' : '' }}">
                                    <label for="interview">Interview Pitch Concept <span class="text-danger" aria-hidden="true">*</span></label>
                                    <textarea rows="6" name="interview" class="form-control"
                                              placeholder="What would you like to talk about on the show?" id="interview" required>{{ old('interview') }}</textarea>
                                    @if(isset($error['interview']))
                                        <span class="help-block text-danger">{{ $error['interview'] }}</span>
                                    @endif
                                </div>

                                <div class="ts-nav">
                                    <button type="button" class="btn btn-outline-secondary ts-back" data-back="1">Back</button>
                                    <button type="button" class="btn btn-primary ts-next" data-next="3">Next</button>
                                </div>
                            </fieldset>

                            <fieldset class="ts-step" data-step="3"{{ $errorStep !== 3 ? ' hidden' : '' }}>
                                <legend class="ts-step__title">Step 3: Agreement and signature</legend>

                                <div class="ts-agreement mb-4 p-3 border rounded">
                                    <h5>Guest Agreement</h5>
                                    @if(! empty($agreementUrl))
                                        <p class="mb-3">
                                            Please review the
                                            <a href="{{ $agreementUrl }}" target="_blank" rel="noopener">JMOR guest agreement (PDF)</a>
                                            before signing.
                                        </p>
                                    @else
                                        <p class="mb-3">
                                            By signing below you confirm that the information provided is accurate and
                                            agree to be considered as a guest on the JMOR Tech Talk Show, including
                                            publication of your biography and appearance details.
                                        </p>
                                    @endif
                                    <div class="form-check{{ isset($error['agreement_accepted']) ? ' has-error' : '' }}">
                                        <input class="form-check-input" type="checkbox" name="agreement_accepted"
                                               value="1" id="agreement_accepted"
                                               {{ old('agreement_accepted') ? 'checked' : '' }} required>
                                        <label class="form-check-label" for="agreement_accepted">
                                            I have reviewed and accept the guest agreement.
                                        </label>
                                        @if(isset($error['agreement_accepted']))
                                            <span class="help-block text-danger">{{ $error['agreement_accepted'] }}</span>
                                        @endif
                                    </div>
                                </div>

                                <div class="ts-field mb-4{{ isset($error['signature']) ? ' has-error' : '' }}">
                                    <label for="signatureb">Electronic Signature <span class="text-danger" aria-hidden="true">*</span></label>
                                    <input type="text" class="form-control" id="signatureb"
                                           name="signature" maxlength="100" required
                                           placeholder="Type your full name as your signature"
                                           value="{{ old('signature', '') }}" />
                                    @if(isset($error['signature']))
                                        <span class="help-block text-danger">{{ $error['signature'] }}</span>
                                    @endif
                                </div>

                                <div class="ts-field{{ isset($error['protection_question']) ? ' has-error' : '' }}">
                                    <input type="hidden" name="protection_question" id="protection_questionb" />
                                    <input name="firstNumber" type="hidden" id="random_number1b" value="{{ $random_number1 }}" />
                                    <input name="secondNumber" type="hidden" id="random_number2b" value="{{ $random_number2 }}" />
                                    @if(isset($error['protection_question']))
                                        <span class="help-block text-danger">{{ $error['protection_question'] }}</span>
                                    @endif
                                </div>

                                <div class="ts-captcha mb-4">
                                    <div class="ts-captcha__head">
                                        <span>
                                            <strong><i class="fa fa-lock" aria-hidden="true"></i> Drag To Verify</strong>
                                            <small class="d-block text-muted">Slide the puzzle piece to unlock the submit button</small>
                                        </span>
                                    </div>
                                    <div class="ts-captcha__body">
                                        <div id="captchab"></div>
                                    </div>
                                </div>

                                <div class="ts-nav ts-nav--between">
                                    <button type="button" class="btn btn-outline-secondary ts-back" data-back="2">Back</button>
                                    <span class="ts-nav__submit">
                                        <span class="ts-nav__hint" id="ts_submit_hint">Drag the slider above to enable submit.</span>
                                        <button id="qasubmitBtnb" class="btn btn-primary btn-lg px-4" type="submit"
                                                disabled>Submit Application</button>
                                    </span>
                                </div>
                            </fieldset>
                        </form>
                        </div>
                    </div>
                </div>
            </div>
        </section>
        @include('partials.before_footer')
    </main>
@endsection

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery.maskedinput/1.4.1/jquery.maskedinput.js" type="text/javascript"></script>
<script>
    function scrollToForm(formId) {
        var form = document.getElementById(formId);
        if (!form) {
            return;
        }
        form.scrollIntoView({behavior: 'smooth', block: 'start'});
        var focusable = form.querySelector('input:not([type="hidden"]), select, textarea');
        if (focusable) {
            setTimeout(function () {
                focusable.focus({preventScroll: true});
            }, 400);
        }
    }

    function inquiryform() {
        $('#form_one').css('display', '').show();
        $('#form_two').hide();
        $('#map_box').css('display', 'block');
        $('#contact_layout').removeClass('is-solo');
        $('#hed').html('Let us know');
        $('#hed_sub').text('Tell us what you need and our team will get back to you.');
        scrollToForm('form_one');
    }

    function inquiryformtwo() {
        $('#form_one').hide();
        $('#form_two').show();
        $('#map_box').hide();
        $('#contact_layout').addClass('is-solo');
        $('#hed').html('Talk Show Guest Application');
        $('#hed_sub').text('Tell us about your background and what you would like to discuss.');
        scrollToForm('form_two');
    }

    function tsShowStep(step) {
        var form = document.getElementById('form_two');
        if (!form) {
            return;
        }
        form.querySelectorAll('.ts-step').forEach(function (fieldset) {
            fieldset.hidden = fieldset.getAttribute('data-step') !== String(step);
        });
        form.querySelectorAll('.ts-step-pill').forEach(function (pill) {
            pill.classList.toggle('active', pill.getAttribute('data-step-pill') === String(step));
        });
        var active = form.querySelector('.ts-step:not([hidden]) input:not([type="hidden"]), .ts-step:not([hidden]) textarea');
        if (active) {
            active.focus({preventScroll: true});
        }
        form.scrollIntoView({behavior: 'smooth', block: 'start'});
        // Step 3 hosts the drag captcha — init now that it is visible.
        if (String(step) === '3' && window.jmorInitTalkShowCaptcha) {
            window.jmorInitTalkShowCaptcha();
        }
    }

    function tsValidateStep(step) {
        var form = document.getElementById('form_two');
        var fieldset = form.querySelector('.ts-step[data-step="' + step + '"]');
        if (!fieldset) {
            return true;
        }
        var fields = fieldset.querySelectorAll('input, textarea, select');
        for (var i = 0; i < fields.length; i++) {
            if (fields[i].type === 'hidden' || fields[i].disabled) {
                continue;
            }
            if (fields[i].type === 'url') {
                fields[i].value = normalizeWebUrl(fields[i].value);
            }
            if (fields[i].id === 'ts_name' || fields[i].id === 'ts_last_name' || fields[i].id === 'signatureb') {
                if (!validatePersonNameField(fields[i])) {
                    fields[i].reportValidity();
                    fields[i].focus();
                    return false;
                }
            }
            if (!fields[i].checkValidity()) {
                fields[i].reportValidity();
                fields[i].focus();
                return false;
            }
        }
        return true;
    }

    document.addEventListener('click', function (event) {
        var next = event.target.closest('.ts-next');
        if (next) {
            var form = document.getElementById('form_two');
            var current = parseInt(next.getAttribute('data-next'), 10) - 1;
            if (tsValidateStep(current)) {
                tsShowStep(parseInt(next.getAttribute('data-next'), 10));
            }
            return;
        }
        var back = event.target.closest('.ts-back');
        if (back) {
            tsShowStep(parseInt(back.getAttribute('data-back'), 10));
        }
    });

    function chatNow() {
        inquiryform();
        var message = document.getElementById('message');
        if (message) {
            setTimeout(function () {
                message.focus({preventScroll: true});
            }, 400);
        }
    }

    $('#twophone').change(function () {
        var isUs = this.checked;
        $('#phoneb').toggle(isUs).attr('name', isUs ? 'phone' : '').prop('required', isUs);
        $('#phone_intl').toggle(!isUs).attr('name', isUs ? '' : 'phone').prop('required', !isUs);
    });

    if ($.fn.mask) {
        $('.phone').mask('(999) 999-9999? x9999', {autoclear: false});
    }

    function syncWorkflowFields() {
        var reason = ($('#reason').val() || '');
        $('#resume_group').toggle(reason === 'Employment & Internships');
        $('#assessment_group').toggle(reason === 'Technology Assessment');
        if (reason !== 'Employment & Internships') {
            var resumeInput = document.getElementById('resume');
            if (resumeInput) {
                resumeInput.value = '';
            }
        }
    }

    $('#reason').on('change', syncWorkflowFields);
    $('input[name="assessment_scope"]').on('change', function () {
        $('#business_fields').toggle($(this).val() === 'business' && this.checked);
    });
    syncWorkflowFields();

    function normalizeWebUrl(value) {
        var trimmed = (value || '').trim();
        if (trimmed === '' || /^https?:\/\//i.test(trimmed)) {
            return trimmed;
        }
        return 'https://' + trimmed.replace(/^\/+/, '');
    }

    var personNamePattern = /^(?=.*\p{L})[\p{L}\p{M} '’.-]+$/u;

    function personNameLabel(field) {
        if (field.id === 'ts_name') {
            return 'First name';
        }
        if (field.id === 'ts_last_name') {
            return 'Last name';
        }
        return 'Signature';
    }

    function validatePersonNameField(field) {
        var label = personNameLabel(field);

        if (field.value !== '' && !personNamePattern.test(field.value)) {
            field.setCustomValidity(label + ' may only contain letters, spaces, hyphens, apostrophes, and periods, and must include at least one letter.');
            return false;
        }

        field.setCustomValidity('');
        return true;
    }

    function validatePersonNameFields() {
        var fields = ['ts_name', 'ts_last_name'];

        for (var i = 0; i < fields.length; i++) {
            var field = document.getElementById(fields[i]);
            if (field && !validatePersonNameField(field)) {
                field.reportValidity();
                field.focus();
                return false;
            }
        }

        return true;
    }

    function validateSignature() {
        var signature = document.getElementById('signatureb');
        if (!signature) {
            return true;
        }

        if (!validatePersonNameField(signature)) {
            signature.reportValidity();
            signature.focus();
            return false;
        }

        return true;
    }

    function isValidURL(string) {
        var res = string.match(/(http(s)?:\/\/.)?(www\.)?[-a-zA-Z0-9@:%._\+~#=]{2,256}\.[a-z]{2,6}\b([-a-zA-Z0-9@:%_\+.~#?&//=]*)/g);
        return (res !== null);
    }

    function showWorkError(message) {
        var el = document.getElementById('work_error');
        if (el) {
            el.textContent = message;
        }
    }

    function clearWorkError() {
        var el = document.getElementById('work_error');
        if (el) {
            el.textContent = '';
        }
    }

    function currentMonthValue() {
        var now = new Date();
        return now.getFullYear() + '-' + ('0' + (now.getMonth() + 1)).slice(-2);
    }

    function isFutureMonth(value) {
        return value !== '' && value > currentMonthValue();
    }

    function isValidMonthRange(fromVal, toVal) {
        if (fromVal && toVal && fromVal > toVal) {
            return false;
        }
        return true;
    }

    function updateWorkCount() {
        var count = $('#append .ts-work-card').length;
        var badge = document.getElementById('work_count');
        if (!badge) {
            return;
        }
        if (count > 0) {
            badge.hidden = false;
            badge.textContent = count + (count === 1 ? ' entry' : ' entries');
        } else {
            badge.hidden = true;
        }
    }

    var TS_DATE_MONTHS = [
        'January', 'February', 'March', 'April', 'May', 'June',
        'July', 'August', 'September', 'October', 'November', 'December'
    ];

    function tsDateYearOptions() {
        var years = [];
        var end = new Date().getFullYear();
        for (var y = end; y >= 1950; y--) {
            years.push(y);
        }
        return years;
    }

    function initTsDateWidgets(root) {
        var $root = root ? $(root) : $(document);
        var years = tsDateYearOptions();
        $root.find('[data-ts-date]').each(function () {
            var $widget = $(this);
            if ($widget.data('tsDateReady')) {
                return;
            }
            var $month = $widget.find('[data-ts-date-month]').first();
            var $year = $widget.find('[data-ts-date-year]').first();
            var $hidden = $widget.find('input[type="hidden"]').first();

            TS_DATE_MONTHS.forEach(function (name, index) {
                var value = String(index + 1);
                $month.append($('<option></option>').attr('value', value).text(name));
            });
            years.forEach(function (year) {
                $year.append($('<option></option>').attr('value', String(year)).text(String(year)));
            });

            var initial = $hidden.val() || $widget.attr('data-value') || '';
            if (initial && /^\d{4}-\d{2}$/.test(initial)) {
                $month.val(String(parseInt(initial.slice(5), 10)));
                $year.val(initial.slice(0, 4));
            }

            function syncFromSelects() {
                var month = $month.val();
                var year = $year.val();
                if (month && year) {
                    $hidden.val(year + '-' + (month.length === 1 ? '0' + month : month));
                } else {
                    $hidden.val('');
                }
            }

            $month.on('change.tsDate', syncFromSelects);
            $year.on('change.tsDate', syncFromSelects);
            $widget.data('tsDateReady', true);
        });
    }

    function checkwork() {
        clearWorkError();

        // Every added entry must have a name, required dates, and a valid optional link.
        var cardsValid = true;
        $('#append .ts-work-card').each(function () {
            var nameInput = $(this).find('input[name="work_name[]"]').first();
            var webInput = $(this).find('input[name="weblink[]"]').first();
            var fromInput = $(this).find('input[name="work_from[]"]').first();
            var toInput = $(this).find('input[name="work_to[]"]').first();
            var cardName = (nameInput.val() || '').trim();
            var cardWeb = normalizeWebUrl(webInput.val());
            var cardFrom = (fromInput.val() || '').trim();
            webInput.val(cardWeb);
            var cardTo = (toInput.val() || '').trim();
            if (!cardName) {
                showWorkError('Please give every entry a name so we know which show or experience it is.');
                nameInput.trigger('focus');
                cardsValid = false;
                return false;
            }
            if (!cardFrom || !cardTo) {
                showWorkError('Please choose both a start and end month for every entry.');
                fromInput.closest('[data-ts-date]').find('[data-ts-date-month]').trigger('focus');
                cardsValid = false;
                return false;
            }
            if (isFutureMonth(cardFrom) || isFutureMonth(cardTo)) {
                showWorkError('Experience dates can’t be in the future — choose a month up to ' + currentMonthValue() + '.');
                fromInput.closest('[data-ts-date]').find('[data-ts-date-month]').trigger('focus');
                cardsValid = false;
                return false;
            }
            if (cardWeb && !isValidURL(cardWeb)) {
                showWorkError('That web link doesn’t look right — it should start with https://, or you can leave it blank.');
                webInput.trigger('focus');
                cardsValid = false;
                return false;
            }
            if (!isValidMonthRange(cardFrom, cardTo)) {
                showWorkError('The end date is before the start date — please swap the From and To months.');
                fromInput.closest('[data-ts-date]').find('[data-ts-date-month]').trigger('focus');
                cardsValid = false;
                return false;
            }
        });
        if (!cardsValid) {
            jumpToWorkFields();
            return false;
        }

        // If the user filled the composer fields but forgot "Add", auto-add on submit.
        var name = ($('#work_name').val() || '').trim();
        if (name) {
            var detail = ($('#work_detail').val() || '').trim();
            var web = normalizeWebUrl($('#work_web').val());
            $('#work_web').val(web);
            var from = ($('#work_from').val() || '').trim();
            var to = ($('#work_to').val() || '').trim();
            if (!from || !to) {
                showWorkError('Please choose both a start and end month before adding this entry.');
                jumpToWorkFields();
                return false;
            }
            if (isFutureMonth(from) || isFutureMonth(to)) {
                showWorkError('Experience dates can’t be in the future — choose a month up to ' + currentMonthValue() + '.');
                jumpToWorkFields();
                return false;
            }
            if (web && !isValidURL(web)) {
                showWorkError('That web link doesn’t look right — it should start with https://, or you can leave it blank.');
                jumpToWorkFields();
                return false;
            }
            if (!isValidMonthRange(from, to)) {
                showWorkError('The end date is before the start date — please swap the From and To months.');
                jumpToWorkFields();
                return false;
            }
            appendWorkEntry(name, detail, web, from, to);
            return true;
        }

        if ($('#append .ts-work-card').length > 0) {
            return true;
        }

        showWorkError('Please add at least one show or experience — fill in the form above and click “Add to list”.');
        jumpToWorkFields();
        return false;
    }

    function jumpToWorkFields() {
        if (typeof tsShowStep === 'function') {
            tsShowStep(2);
        }
        var workName = document.getElementById('work_name');
        if (workName) {
            setTimeout(function () {
                workName.scrollIntoView({behavior: 'smooth', block: 'center'});
                workName.focus({preventScroll: true});
            }, 100);
        }
    }

    function escapeAttr(value) {
        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function buildWorkCard(id, workName, workDetail, workWeb, workFrom, workTo) {
        workFrom = workFrom || '';
        workTo = workTo || '';
        return '' +
            '<div class="ts-work-card" id="accordion' + id + '">' +
                '<div class="ts-work-card__head">' +
                    '<span class="ts-work-card__title"><i class="fa fa-tv" aria-hidden="true"></i> Entry ' + id + '</span>' +
                    '<button type="button" class="ts-work-card__remove" onclick="remove_parent(this);" ' +
                        'aria-label="Remove entry ' + id + '">' +
                        '<i class="fa fa-trash" aria-hidden="true"></i> Remove' +
                    '</button>' +
                '</div>' +
                '<div class="ts-work-card__grid">' +
                    '<div class="ts-work-card__field ts-work-card__field--wide">' +
                        '<label for="work_name' + id + '">Show or Experience <span class="text-danger" aria-hidden="true">*</span></label>' +
                        '<input type="text" name="work_name[]" id="work_name' + id + '" class="form-control" ' +
                            'value="' + escapeAttr(workName) + '" maxlength="255" required>' +
                    '</div>' +
                    '<div class="ts-work-card__field">' +
                        '<label for="work_from' + id + '">From <span class="text-danger" aria-hidden="true">*</span></label>' +
                        '<div class="ts-date" data-ts-date data-value="' + escapeAttr(workFrom) + '">' +
                            '<select class="form-select ts-date__month" data-ts-date-month aria-label="Experience start month" required>' +
                                '<option value="">Month</option>' +
                            '</select>' +
                            '<select class="form-select ts-date__year" data-ts-date-year aria-label="Experience start year" required>' +
                                '<option value="">Year</option>' +
                            '</select>' +
                            '<input type="hidden" name="work_from[]" id="work_from' + id + '" value="' + escapeAttr(workFrom) + '" required>' +
                        '</div>' +
                    '</div>' +
                    '<div class="ts-work-card__field">' +
                        '<label for="work_to' + id + '">To <span class="text-danger" aria-hidden="true">*</span></label>' +
                        '<div class="ts-date" data-ts-date data-value="' + escapeAttr(workTo) + '">' +
                            '<select class="form-select ts-date__month" data-ts-date-month aria-label="Experience end month" required>' +
                                '<option value="">Month</option>' +
                            '</select>' +
                            '<select class="form-select ts-date__year" data-ts-date-year aria-label="Experience end year" required>' +
                                '<option value="">Year</option>' +
                            '</select>' +
                            '<input type="hidden" name="work_to[]" id="work_to' + id + '" value="' + escapeAttr(workTo) + '" required>' +
                        '</div>' +
                    '</div>' +
                    '<div class="ts-work-card__field ts-work-card__field--wide">' +
                        '<label for="detail' + id + '">Description <span class="ts-work-optional">optional</span></label>' +
                        '<textarea name="work_detail[]" id="detail' + id + '" class="form-control" rows="2" ' +
                            'maxlength="500">' + escapeAttr(workDetail) + '</textarea>' +
                    '</div>' +
                    '<div class="ts-work-card__field ts-work-card__field--wide">' +
                        '<label for="web' + id + '">Web Link <span class="ts-work-optional">optional</span></label>' +
                        '<input type="url" name="weblink[]" id="web' + id + '" class="form-control" ' +
                            'value="' + escapeAttr(workWeb) + '" placeholder="https://">' +
                    '</div>' +
                '</div>' +
            '</div>';
    }

    function appendWorkEntry(workName, workDetail, workWeb, workFrom, workTo) {
        var counter = parseInt($('#counter').val(), 10) || 1;
        counter += 1;
        $('#append').append(buildWorkCard(counter, workName, workDetail, workWeb, workFrom, workTo));
        $('#append').css('display', 'flex');
        $('#counter').val(counter);
        initTsDateWidgets('#append');
        resetWorkComposer();
        updateWorkCount();
    }

    function resetWorkComposer() {
        $('#work_name').val('');
        $('#work_web').val('');
        $('#work_detail').val('');
        $('#work_from').val('');
        $('#work_to').val('');
        $('#work_from').closest('[data-ts-date]').find('[data-ts-date-month], [data-ts-date-year]').val('');
        $('#work_to').closest('[data-ts-date]').find('[data-ts-date-month], [data-ts-date-year]').val('');
    }

    function remove_parent(element) {
        $(element).closest('.ts-work-card').remove();
        if ($('#append .ts-work-card').length < 1) {
            $('#append').css('display', 'none');
        }
        updateWorkCount();
    }

    $('#add_work').click(function () {
        clearWorkError();

        var counter = parseInt($('#counter').val());
        counter = counter + 1;

        var work_name = $('#work_name').val().trim();
        var work_web = normalizeWebUrl($('#work_web').val());
        $('#work_web').val(work_web);
        var work_detail = $('#work_detail').val();
        var work_from = $('#work_from').val().trim();
        var work_to = $('#work_to').val().trim();

        if (work_name === '') {
            showWorkError('Please enter the name of the show or experience first.');
            $('#work_name').focus();
            return;
        }
        if (work_web !== '' && !isValidURL(work_web)) {
            showWorkError('That web link doesn’t look right — it should start with https://, or you can leave it blank.');
            $('#work_web').focus();
            return;
        }
        if (!work_from || !work_to) {
            showWorkError('Please choose both a start and end month before adding this entry.');
            $('#work_from').closest('[data-ts-date]').find('[data-ts-date-month]').trigger('focus');
            return;
        }
        if (isFutureMonth(work_from) || isFutureMonth(work_to)) {
            showWorkError('Experience dates can’t be in the future — choose a month up to ' + currentMonthValue() + '.');
            $('#work_from').closest('[data-ts-date]').find('[data-ts-date-month]').trigger('focus');
            return;
        }
        if (!isValidMonthRange(work_from, work_to)) {
            showWorkError('The end date is before the start date — please swap the From and To months.');
            $('#work_from').closest('[data-ts-date]').find('[data-ts-date-month]').trigger('focus');
            return;
        }

        $.ajax({
            type: 'post',
            data: {
                _token: '{{ csrf_token() }}',
                id: counter,
                work_name: work_name,
                work_detail: work_detail,
                work_web: work_web,
                work_from: work_from,
                work_to: work_to
            },
            dataType: 'json',
            url: '{{ route('contact.load_restaurants') }}',
            success: function (response) {
                $('#append').append(response.html);
                $('#append').css('display', 'flex');
                $('#counter').val(counter);
                initTsDateWidgets('#append');
                resetWorkComposer();
                updateWorkCount();
                $('#work_name').focus();
            },
            error: function (xhr, status, error) {
                showWorkError('We couldn’t add that entry — check your connection and try again.');
            }
        });
    });

    $(document).on('blur', '#form_two input[type="url"]', function () {
        var normalized = normalizeWebUrl(this.value);
        if (normalized !== this.value) {
            this.value = normalized;
        }
    });

    $(document).on('input', '#ts_name, #ts_last_name, #signatureb', function () {
        this.setCustomValidity('');
    });

    $('#form_two').on('submit', function (event) {
        if (!validatePersonNameFields() || !validateSignature()) {
            event.preventDefault();
        }
    });

    $('#form_two input[type="url"]').each(function () {
        this.value = normalizeWebUrl(this.value);
    });

    initTsDateWidgets(document);
    updateWorkCount();

    @if($open_interview)
        inquiryformtwo();
        (function () {
            // Land on the step that failed so the user can fix it in place.
            @if(count($error))
                if (typeof tsShowStep === 'function') {
                    tsShowStep({{ $errorStep }});
                }
            @endif
            var summary = document.getElementById('ts-error-summary');
            if (summary) {
                setTimeout(function () {
                    summary.scrollIntoView({behavior: 'smooth', block: 'center'});
                    summary.focus({preventScroll: true});
                }, 250);
                return;
            }
            var firstError = document.querySelector('#form_two .help-block.text-danger, #work_error:not(:empty)');
            if (firstError) {
                setTimeout(function () {
                    firstError.scrollIntoView({behavior: 'smooth', block: 'center'});
                }, 250);
            }
        })();
    @endif

    (function () {
        var overlay = document.getElementById('contact-thanks');
        if (!overlay) {
            return;
        }

        // Bring the confirmation into view immediately — this is the
        // "dialogue box" the user must not miss after submit.
        window.scrollTo({top: 0, behavior: 'smooth'});

        function dismissOverlay() {
            overlay.remove();
        }

        var continueButton = document.getElementById('thanks-continue');
        if (continueButton) {
            continueButton.addEventListener('click', dismissOverlay);
        }

        overlay.addEventListener('click', function (event) {
            if (event.target === overlay) {
                dismissOverlay();
            }
        });

        var chatButton = document.getElementById('thanks-chat');
        if (chatButton) {
            chatButton.addEventListener('click', function (event) {
                dismissOverlay();
                // The link itself opens the chat page when the widget script
                // is not present; the widget can take over when it is loaded.
                if (window.jmorWebChat && typeof window.jmorWebChat.open === 'function') {
                    event.preventDefault();
                    window.jmorWebChat.open();
                }
            });
        }

        // Return to Contact Us after about five seconds (issue 058).
        var countElement = document.getElementById('thanks-count');
        var redirectUrl = overlay.dataset.redirectUrl;
        var redirectDelay = parseInt(overlay.dataset.redirectDelay || '5000', 10);
        var remaining = Math.max(1, Math.round(redirectDelay / 1000));
        if (countElement) {
            countElement.textContent = remaining;
        }
        var timer = setInterval(function () {
            remaining -= 1;
            if (remaining <= 0) {
                clearInterval(timer);
                if (redirectUrl) {
                    window.location.assign(redirectUrl);
                }
                return;
            }
            if (countElement) {
                countElement.textContent = remaining;
            }
        }, 1000);
    })();
</script>
@endpush

@push('styles')
    <style>
        #form_one, #form_two {
            scroll-margin-top: 120px;
            text-align: left;
        }
    </style>
@endpush

@include('partials.script_file')
