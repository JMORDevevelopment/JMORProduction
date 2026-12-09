<?php

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;

beforeEach(function () {
    $this->withoutMiddleware(PreventRequestForgery::class);

    DB::table('settings')->insert([
        ['option' => 'email', 'value' => 'admin@test.com'],
    ]);
});

test('contact page seeds the captcha challenge in session', function () {
    $this->get(route('contact'))->assertSuccessful();

    $captcha = session('captcha_numbers');
    expect($captcha)->toBeArray();
    expect($captcha)->toHaveCount(2);
});

test('contact form rejects a wrong captcha answer', function () {
    $this->get(route('contact'));

    $response = $this->post(route('contact.submit'), [
        'name' => 'Jane Doe',
        'email' => 'jane@example.com',
        'phone' => '555-1234',
        'reason' => 'General Inquiry',
        'message' => 'Hello there',
        'firstNumber' => 5,
        'secondNumber' => 3,
        'protection_question' => 99,
    ]);

    $response->assertSessionHasErrors('protection_question');
    $this->assertDatabaseMissing('contact_us', ['email' => 'jane@example.com']);
});

test('contact form rejects a captcha without a rendered challenge', function () {
    $response = $this->post(route('contact.submit'), [
        'name' => 'Jane Doe',
        'email' => 'jane@example.com',
        'phone' => '555-1234',
        'reason' => 'General Inquiry',
        'message' => 'Hello there',
        'firstNumber' => 5,
        'secondNumber' => 3,
        'protection_question' => 8,
    ]);

    $response->assertSessionHasErrors('protection_question');
});

test('contact form creates a record with the session captcha answer', function () {
    $this->get(route('contact'));
    $captcha = session('captcha_numbers');

    $response = $this->post(route('contact.submit'), [
        'name' => 'Jane Doe',
        'email' => 'jane@example.com',
        'phone' => '555-1234',
        'reason' => 'General Inquiry',
        'message' => 'Hello there',
        'firstNumber' => 5,
        'secondNumber' => 3,
        'protection_question' => $captcha[0] + $captcha[1],
    ]);

    $response->assertRedirect(route('contact'));
    $this->assertDatabaseHas('contact_us', [
        'name' => 'Jane Doe',
        'email' => 'jane@example.com',
    ]);
});

test('request information form creates a record with the session captcha answer', function () {
    $this->get(route('request-information'));
    $captcha = session('captcha_numbers');

    $response = $this->post(route('request-information.validate'), [
        'first_name' => 'Jane',
        'last_name' => 'Doe',
        'company' => 'Acme',
        'email' => 'jane@example.com',
        'phone' => '555-1234',
        'fax' => '(973) 555-1212',
        'zip' => '07417',
        'service_intersted' => 'Managed IT',
        'message' => 'Please send details',
        'firstNumber' => 5,
        'secondNumber' => 3,
        'protection_question' => $captcha[0] + $captcha[1],
    ]);

    $response->assertRedirect(route('request-information'))
        ->assertSessionHas('request_success');
    $this->assertDatabaseHas('request_information', [
        'first_name' => 'Jane',
        'email' => 'jane@example.com',
        'fax' => '(973) 555-1212',
        'zip' => '07417',
    ]);

    $this->get(route('request-information'))
        ->assertSuccessful()
        ->assertSee('Request received')
        ->assertSee('Your request has been received');
});

test('request information filters and rejects invalid contact details', function () {
    $this->get(route('request-information'))
        ->assertSuccessful()
        ->assertSee('data-input-filter="phone"', false)
        ->assertSee('data-input-filter="zip"', false)
        ->assertSee('maxlength="10"', false);

    $captcha = session('captcha_numbers');
    $payload = [
        'first_name' => 'Jane',
        'last_name' => 'Doe',
        'company' => 'Acme',
        'email' => 'jane@example.com',
        'phone' => '555-1234',
        'service_intersted' => 'Managed IT',
        'message' => 'Please send details',
        'protection_question' => $captcha[0] + $captcha[1],
    ];

    $this->post(route('request-information.validate'), array_merge($payload, ['phone' => '555-ABCD']))
        ->assertSessionHasErrors('phone');

    $this->post(route('request-information.validate'), array_merge($payload, ['fax' => 'fax-123']))
        ->assertSessionHasErrors('fax');

    $this->post(route('request-information.validate'), array_merge($payload, ['zip' => '!!!']))
        ->assertSessionHasErrors('zip');
});

test('contact page wires the talk show tile to the interview application form', function () {
    $this->get(route('contact'))
        ->assertSuccessful()
        ->assertSee('onclick="inquiryformtwo()"', false)
        ->assertSee('Talk Show Guest', false)
        ->assertSee('Apply Now', false);
});

test('contact page wires the inquiry and chat tiles to the inquiry form', function () {
    $this->get(route('contact'))
        ->assertSuccessful()
        ->assertSee('data-chat-launch', false)
        ->assertSee('onclick="inquiryform()"', false)
        ->assertSee('Inquire Now', false)
        ->assertSee('Chat With Us', false);
});

test('contact page replaces the address and phone tiles with direct actions', function () {
    DB::table('settings')->insert([
        ['option' => 'phone', 'value' => '(973) 394-1000'],
    ]);

    $html = $this->get(route('contact'))->assertSuccessful()->getContent();

    // The View Address card and its reveal toggle are gone (issue 043).
    expect($html)->not->toContain('viewadres');
    expect($html)->not->toContain('View Address');

    // The phone tile is a direct tel: link instead of a reveal toggle.
    expect($html)->toContain('href="tel:+19733941000"');
    expect($html)->toContain('(973) 394-1000');
    expect($html)->not->toContain('View Number');
});

test('contact page renders the address line break instead of raw markup', function () {
    DB::table('settings')->insert([
        ['option' => 'address', 'value' => '799 Franklin Avenue, Suite 3<br>Franklin Lakes, NJ 07417'],
    ]);

    $this->get(route('contact'))
        ->assertSuccessful()
        ->assertSee('799 Franklin Avenue, Suite 3<br />', false)
        ->assertSee('Franklin Lakes, NJ 07417', false)
        ->assertDontSee('&lt;br&gt;', false);
});

test('contact page publishes the verified address in the map and directions link', function () {
    DB::table('settings')->insert([
        ['option' => 'address', 'value' => '799 Franklin Avenue, Suite 3<br>Franklin Lakes, NJ 07417'],
    ]);

    $encoded = urlencode('799 Franklin Avenue, Suite 3, Franklin Lakes, NJ 07417');

    $this->get(route('contact'))
        ->assertSuccessful()
        ->assertSee('https://www.google.com/maps?q='.$encoded.'&output=embed', false)
        ->assertSee('https://maps.google.com/?q='.$encoded, false)
        ->assertSee('title="Map of 799 Franklin Avenue, Suite 3, Franklin Lakes, NJ 07417"', false)
        ->assertDontSee('Franklin%20Ave%20%233', false)
        ->assertSee('loading="lazy"', false);
});

test('the address migration replaces the unverified formatting and keeps editor corrections', function () {
    DB::table('settings')->insert([
        ['option' => 'address', 'value' => '799 Franklin Ave  Unit 3<br> Franklin Lakes NJ 07417'],
        ['option' => 'meta_title', 'value' => 'JMOR'],
    ]);

    DB::table('settings')->insert([
        ['option' => 'address', 'value' => '799 Franklin Avenue, Suite 300<br>Franklin Lakes, NJ 07417'],
    ]);

    $migration = include database_path('migrations/2026_11_13_173000_publish_verified_office_address.php');
    $migration->up();

    $addresses = DB::table('settings')->where('option', 'address')->orderBy('id')->pluck('value')->all();

    expect($addresses)->toBe([
        '799 Franklin Avenue, Suite 3<br>Franklin Lakes, NJ 07417',
        '799 Franklin Avenue, Suite 300<br>Franklin Lakes, NJ 07417',
    ]);
});

test('contact page renders the talk show interview form', function () {
    $this->get(route('contact'))
        ->assertSuccessful()
        ->assertSee('id="form_two"', false)
        ->assertSee('action="'.route('contact.interview').'"', false)
        ->assertSee('Interview Pitch Concept', false)
        ->assertSee('id="captchab"', false)
        ->assertSee('id="add_work"', false);
});

function interviewPayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'Jane',
        'last_name' => 'Doe',
        'company_name' => 'Acme',
        'phone' => '555-1234',
        'email' => 'jane@example.com',
        'bio' => 'Long time radio producer',
        'work_name' => ['The Tonight Show'],
        'work_detail' => ['Guest appearance'],
        'weblink' => ['https://example.com/show'],
        'work_from' => ['2020-01'],
        'work_to' => ['2022-06'],
        'interview' => 'I want to talk about edge computing',
        'signature' => 'Jane Doe',
        'agreement_accepted' => '1',
        'counter' => '1',
        'firstNumber' => 5,
        'secondNumber' => 3,
    ], $overrides);
}

test('talk show interview application creates a record with the session captcha answer', function () {
    $this->get(route('contact'));
    $captcha = session('captcha_numbers');

    $response = $this->post(route('contact.interview'), interviewPayload([
        'protection_question' => $captcha[0] + $captcha[1],
    ]));

    $response->assertRedirect(route('contact'));
    $response->assertSessionHas('contact_success');
    $this->assertDatabaseHas('talk_show', [
        'name' => 'Jane',
        'last_name' => 'Doe',
        'email' => 'jane@example.com',
        'work_name' => 'The Tonight Show',
        'status' => 0,
    ]);
});

test('talk show interview application rejects a wrong captcha answer', function () {
    $this->get(route('contact'));

    $response = $this->post(route('contact.interview'), interviewPayload([
        'protection_question' => 99,
    ]));

    $response->assertSessionHasErrors('protection_question');
    $this->assertDatabaseMissing('talk_show', ['email' => 'jane@example.com']);
});

test('talk show interview application validates its required fields', function () {
    $this->get(route('contact'));
    $captcha = session('captcha_numbers');

    $response = $this->post(route('contact.interview'), [
        'protection_question' => $captcha[0] + $captcha[1],
        'firstNumber' => 5,
        'secondNumber' => 3,
    ]);

    $response->assertSessionHasErrors([
        'name', 'last_name', 'phone', 'email', 'bio', 'work_name', 'interview',
    ]);
    $this->assertDatabaseMissing('talk_show', ['email' => 'jane@example.com']);
});

test('a failed interview submission reopens the interview form with its errors', function () {
    $this->get(route('contact'));

    // Note: assertSessionHasErrors() ages the flash data in this Laravel
    // version, so the follow-up GET would lose the errors — assert the
    // rendered page directly instead.
    $this->post(route('contact.interview'), interviewPayload([
        'protection_question' => 99,
    ]));

    $this->get(route('contact'))
        ->assertSuccessful()
        ->assertSee('inquiryformtwo();', false)
        ->assertSee('Your answer is wrong!', false);
});

test('the add work endpoint returns an html block with escaped values', function () {
    $response = $this->post(route('contact.load_restaurants'), [
        'id' => 2,
        'work_name' => '<b>My Show</b>',
        'work_detail' => 'A detail',
        'work_web' => 'https://example.com',
    ]);

    $payload = $response->json();

    expect($payload['msg'] ?? null)->toBeNull();
    expect($payload['html'])->toContain('work_name[]');
    expect($payload['html'])->toContain('ts-work-card');
    expect($payload['html'])->toContain('&lt;b&gt;My Show&lt;/b&gt;');
    expect($payload['html'])->not->toContain('<b>My Show</b>');
});

test('the talk show form exposes required from and to month fields', function () {
    $html = $this->get(route('contact'))->assertSuccessful()->getContent();

    expect($html)
        ->toContain('id="work_from"')
        ->toContain('id="work_to"')
        ->toContain('data-ts-date')
        ->toContain('data-ts-date-month')
        ->toContain('data-ts-date-year')
        ->not->toContain('type="month"');
});

test('the add work endpoint includes from and to fields in the card', function () {
    $response = $this->post(route('contact.load_restaurants'), [
        'id' => 3,
        'work_name' => 'My Show',
        'work_detail' => 'A detail',
        'work_web' => '',
        'work_from' => '2020-01',
        'work_to' => '2022-06',
    ]);

    $html = $response->json('html');

    expect($html)
        ->toContain('name="work_from[]"')
        ->toContain('name="work_to[]"')
        ->toContain('value="2020-01"')
        ->toContain('value="2022-06"');
});

test('a talk show submission requires experience dates', function () {
    $this->get(route('contact'));
    $captcha = session('captcha_numbers');
    $payload = interviewPayload([
        'protection_question' => $captcha[0] + $captcha[1],
    ]);
    unset($payload['work_from'], $payload['work_to']);

    $response = $this->post(route('contact.interview'), $payload);

    $response->assertSessionHasErrors(['work_from', 'work_to']);
    $this->assertDatabaseMissing('talk_show', ['email' => 'jane@example.com']);
});

test('a talk show submission requires dates for every entry', function () {
    $this->get(route('contact'));
    $captcha = session('captcha_numbers');

    $response = $this->post(route('contact.interview'), interviewPayload([
        'work_name' => ['The Tonight Show', 'Senior Network Engineer'],
        'work_detail' => ['Guest appearance', 'Managed the network'],
        'weblink' => ['https://example.com/show', ''],
        'work_from' => ['2020-01'],
        'work_to' => ['2022-06'],
        'protection_question' => $captcha[0] + $captcha[1],
    ]));

    $response->assertSessionHasErrors(['work_from', 'work_to']);
    $this->assertDatabaseMissing('talk_show', ['email' => 'jane@example.com']);
});

test('a talk show submission stores experience from and to months', function () {
    $this->get(route('contact'));
    $captcha = session('captcha_numbers');

    $response = $this->post(route('contact.interview'), interviewPayload([
        'work_from' => ['2020-01'],
        'work_to' => ['2022-06'],
        'protection_question' => $captcha[0] + $captcha[1],
    ]));

    $response->assertRedirect(route('contact'));
    $this->assertDatabaseHas('talk_show', [
        'email' => 'jane@example.com',
        'work_from' => '2020-01',
        'work_to' => '2022-06',
    ]);
});

test('a talk show submission accepts a show and a teaching role as separate entries', function () {
    $this->get(route('contact'));
    $captcha = session('captcha_numbers');

    $response = $this->post(route('contact.interview'), interviewPayload([
        'work_name' => ['The Tonight Show', 'Lincoln High School'],
        'work_detail' => ['Guest appearance', 'Taught computer science'],
        'weblink' => ['https://example.com/show', ''],
        'work_from' => ['2020-01', '2015-09'],
        'work_to' => ['2022-06', '2019-06'],
        'protection_question' => $captcha[0] + $captcha[1],
    ]));

    $response->assertRedirect(route('contact'));
    $this->assertDatabaseHas('talk_show', [
        'email' => 'jane@example.com',
        'work_name' => 'The Tonight Show,Lincoln High School',
        'work_from' => '2020-01,2015-09',
        'work_to' => '2022-06,2019-06',
    ]);
});

test('a talk show submission adds https to a bare web link', function () {
    $this->get(route('contact'));
    $captcha = session('captcha_numbers');

    $response = $this->post(route('contact.interview'), interviewPayload([
        'weblink' => ['jmor.com'],
        'protection_question' => $captcha[0] + $captcha[1],
    ]));

    $response->assertRedirect(route('contact'));
    $this->assertDatabaseHas('talk_show', [
        'email' => 'jane@example.com',
        'weblink' => 'https://jmor.com',
    ]);
});

test('a talk show submission rejects malformed experience months', function () {
    $this->get(route('contact'));
    $captcha = session('captcha_numbers');

    $response = $this->post(route('contact.interview'), interviewPayload([
        'work_from' => ['not-a-month'],
        'protection_question' => $captcha[0] + $captcha[1],
    ]));

    $response->assertSessionHasErrors('work_from.0');
});

test('all phone inputs declare a client side pattern', function () {
    $assertPattern = function (string $html, string $id) {
        expect(preg_match('/id="'.preg_quote($id, '/').'"(?:(?!>).)*pattern=/s', $html))->toBe(1);
    };

    $contact = $this->get(route('contact'))->assertSuccessful()->getContent();
    $assertPattern($contact, 'phone');
    $assertPattern($contact, 'phoneb');
    $assertPattern($contact, 'phone_intl');

    $home = $this->get(route('home'))->assertSuccessful()->getContent();
    $assertPattern($home, 'lead-phone');

    $media = $this->get(route('media-inquiries'))->assertSuccessful()->getContent();
    $assertPattern($media, 'phone');

    $requestInfo = $this->get(route('request-information'))->assertSuccessful()->getContent();
    $assertPattern($requestInfo, 'phone');
});

test('request information rejects a phone number containing letters', function () {
    $response = $this->post(route('request-information.validate'), [
        'first_name' => 'Jane',
        'last_name' => 'Doe',
        'company' => 'Acme',
        'email' => 'jane@example.com',
        'phone' => 'call me maybe',
        'service_intersted' => 'Managed IT',
        'message' => 'Please send details',
    ]);

    $response->assertSessionHasErrors('phone');
    $this->assertDatabaseMissing('request_information', ['email' => 'jane@example.com']);
});

test('a talk show submission rejects experience dates in the future', function () {
    $this->get(route('contact'));
    $captcha = session('captcha_numbers');

    $response = $this->post(route('contact.interview'), interviewPayload([
        'work_from' => [now()->addMonth()->format('Y-m')],
        'work_to' => [now()->addMonths(2)->format('Y-m')],
        'protection_question' => $captcha[0] + $captcha[1],
    ]));

    $response->assertSessionHasErrors(['work_from.0', 'work_to.0']);
    $this->assertDatabaseMissing('talk_show', ['email' => 'jane@example.com']);
});

test('an electronic signature does not have to match the applicant name', function () {
    $this->get(route('contact'));
    $captcha = session('captcha_numbers');

    $response = $this->post(route('contact.interview'), interviewPayload([
        'signature' => 'asdasd',
        'protection_question' => $captcha[0] + $captcha[1],
    ]));

    $response->assertRedirect(route('contact'));
    $this->assertDatabaseHas('talk_show', [
        'email' => 'jane@example.com',
        'signature' => 'asdasd',
    ]);
});

test('an electronic signature is stored with normalized whitespace', function () {
    $this->get(route('contact'));
    $captcha = session('captcha_numbers');

    $response = $this->post(route('contact.interview'), interviewPayload([
        'signature' => '  jane   DOE  ',
        'protection_question' => $captcha[0] + $captcha[1],
    ]));

    $response->assertRedirect(route('contact'));
    $this->assertDatabaseHas('talk_show', [
        'email' => 'jane@example.com',
        'signature' => 'jane DOE',
    ]);
});

test('names and electronic signatures reject numbers and symbols', function (string $field, string $value) {
    $this->get(route('contact'));
    $captcha = session('captcha_numbers');

    $response = $this->post(route('contact.interview'), interviewPayload([
        $field => $value,
        'protection_question' => $captcha[0] + $captcha[1],
    ]));

    $response->assertSessionHasErrors($field);
    $this->assertDatabaseMissing('talk_show', ['email' => 'jane@example.com']);
})->with([
    'first name with a number' => ['name', 'Jane2'],
    'first name with a symbol' => ['name', 'Jane@Doe'],
    'first name without a letter' => ['name', '---'],
    'last name with a number' => ['last_name', 'Doe3'],
    'last name with a symbol' => ['last_name', 'Doe!'],
    'last name without a letter' => ['last_name', "''"],
    'signature with a number' => ['signature', 'Jane Doe1'],
    'signature with a symbol' => ['signature', 'Jane Doe!'],
    'signature without a letter' => ['signature', '...'],
]);

test('names and signatures allow letters from any language and permitted punctuation', function () {
    $this->get(route('contact'));
    $captcha = session('captcha_numbers');

    $response = $this->post(route('contact.interview'), interviewPayload([
        'name' => 'José',
        'last_name' => 'O’Neill-Smith Jr.',
        'signature' => 'josé O’Neill-Smith Jr.',
        'protection_question' => $captcha[0] + $captcha[1],
    ]));

    $response->assertRedirect(route('contact'));
    $this->assertDatabaseHas('talk_show', [
        'name' => 'José',
        'last_name' => 'O’Neill-Smith Jr.',
        'signature' => 'josé O’Neill-Smith Jr.',
    ]);
});

test('a failed submission repopulates experience from and to months', function () {
    $this->get(route('contact'));
    $captcha = session('captcha_numbers');

    $this->post(route('contact.interview'), interviewPayload([
        'work_from' => ['2020-01'],
        'work_to' => ['2022-06'],
        'interview' => '',
        'protection_question' => $captcha[0] + $captcha[1],
    ]));

    $html = $this->get(route('contact'))->assertSuccessful()->getContent();

    expect($html)
        ->toContain('name="work_from[]"')
        ->toContain('value="2020-01"')
        ->toContain('value="2022-06"');
});
