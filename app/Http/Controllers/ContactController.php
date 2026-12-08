<?php

namespace App\Http\Controllers;

use App\Http\Requests\ContactRequest;
use App\Http\Requests\TalkShowInterviewRequest;
use App\Mail\TalkShowApplicationReceived;
use App\Models\ContactUs;
use App\Models\Setting;
use App\Models\TalkShow;
use App\Models\TalkShowAudit;
use App\Models\TalkShowSetting;
use App\Services\TalkShowPdfService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

class ContactController extends Controller
{
    public function show(Request $request)
    {
        $min = 1;
        $max = 15;
        $randomNumber1 = mt_rand($min, $max);
        $randomNumber2 = mt_rand($min, $max);

        // Seed the challenge server-side; the posted firstNumber/secondNumber
        // fields are ignored during validation (M12).
        session(['captcha_numbers' => [$randomNumber1, $randomNumber2]]);

        $errors = session('errors')
            ? collect(session('errors')->getBag('default')->getMessages())->map(fn ($msgs) => $msgs[0])->toArray()
            : [];

        // Which form failed validation? Talk-show fields are unique to it;
        // reason/message are unique to the web inquiry. Shared keys
        // (name/email/phone) must only repopulate the form that failed (060).
        $openInterview = old('last_name') !== null
            || old('bio') !== null
            || old('interview') !== null
            || old('work_name') !== null
            || old('company_name') !== null
            || old('counter') !== null
            || old('signature') !== null
            || old('agreement_accepted') !== null;

        $inquiryFailed = ! $openInterview
            && (old('reason') !== null || old('message') !== null || old('protection_question') !== null);

        $phoneNumber = Setting::get('phone', '');
        $phoneDigits = preg_replace('/\D/', '', $phoneNumber);
        $phoneTel = $phoneDigits === ''
            ? ''
            : (strlen($phoneDigits) === 10 ? '+1'.$phoneDigits : '+'.$phoneDigits);

        return view('frontend.contact_us', [
            'title' => 'Contact Us',
            'description' => '',
            'keywords' => '',
            'random_number1' => $randomNumber1,
            'random_number2' => $randomNumber2,
            'random_number1_show' => $randomNumber1,
            'random_number2_show' => $randomNumber2,
            'name' => $inquiryFailed ? (string) old('name', '') : '',
            'email' => $inquiryFailed ? (string) old('email', '') : '',
            'phone' => $inquiryFailed ? (string) old('phone', '') : '',
            'reason' => $inquiryFailed ? (string) old('reason', '') : '',
            'message' => $inquiryFailed ? (string) old('message', '') : '',
            'assessment_scope' => $inquiryFailed ? (string) old('assessment_scope', '') : '',
            'business_name' => $inquiryFailed ? (string) old('business_name', '') : '',
            'business_type' => $inquiryFailed ? (string) old('business_type', '') : '',
            'interview_old' => $openInterview,
            'agreementUrl' => filled($agreementPath = TalkShowSetting::query()->first()?->agreement_path)
                ? Storage::disk('public')->url($agreementPath)
                : null,
            'address' => Setting::get('address', ''),
            'phone_number' => $phoneNumber,
            'phoneTel' => $phoneTel,
            'success' => session('contact_success'),
            'error' => $errors,
            // Re-open the talk show interview form when it was the form that
            // failed validation (the original relied on query-string alerts).
            'open_interview' => $openInterview,
        ]);
    }

    public function submit(ContactRequest $request)
    {
        $post = $request->validated();

        $resumePath = null;
        if ($request->hasFile('resume')) {
            // Stored on the private local disk so resumes are never
            // publicly URL-addressable (issue 055).
            $resumePath = $request->file('resume')->store('resumes', 'local');
        }

        ContactUs::create([
            'name' => htmlspecialchars($post['name']),
            'email' => htmlspecialchars($post['email']),
            'phone' => htmlspecialchars($post['phone']),
            'reason' => $post['reason'],
            'message' => $post['message'],
            'assessment_scope' => $post['assessment_scope'] ?? null,
            'business_name' => isset($post['business_name']) ? htmlspecialchars($post['business_name']) : null,
            'business_type' => isset($post['business_type']) ? htmlspecialchars($post['business_type']) : null,
            'resume_path' => $resumePath,
            'ip' => $request->ip(),
            'date_time' => date('m/d/y h:i:s a'),
        ]);

        $this->sendNotification($post);

        return redirect()->route('contact')->with('contact_success', 'Message is sent we will contact you soon.');
    }

    public function interviewSubmit(TalkShowInterviewRequest $request)
    {
        $post = $request->validated();

        $application = TalkShow::create([
            'name' => htmlspecialchars($post['name'], ENT_QUOTES, 'UTF-8'),
            'last_name' => htmlspecialchars($post['last_name'], ENT_QUOTES, 'UTF-8'),
            'company_name' => htmlspecialchars($post['company_name'] ?? '', ENT_QUOTES, 'UTF-8'),
            'phone' => htmlspecialchars($post['phone'], ENT_QUOTES, 'UTF-8'),
            'email' => htmlspecialchars($post['email'], ENT_QUOTES, 'UTF-8'),
            'bio' => htmlspecialchars($post['bio'], ENT_QUOTES, 'UTF-8'),
            'work_name' => implode(',', array_map(fn ($v) => (string) $v, $post['work_name'])),
            'work_detail' => implode(',', array_map(fn ($v) => (string) $v, $post['work_detail'])),
            'weblink' => implode(',', array_map(fn ($v) => (string) $v, $post['weblink'])),
            'work_from' => implode(',', array_map(fn ($v) => (string) ($v ?? ''), $post['work_from'] ?? [])),
            'work_to' => implode(',', array_map(fn ($v) => (string) ($v ?? ''), $post['work_to'] ?? [])),
            'interview' => htmlspecialchars($post['interview'], ENT_QUOTES, 'UTF-8'),
            'signature' => htmlspecialchars($post['signature'], ENT_QUOTES, 'UTF-8'),
            'ip' => $request->ip(),
            'date_time' => date('m/d/y h:i:s a'),
            'status' => TalkShow::STATUS_SUBMITTED,
        ]);

        // Signed PDF lives on the private local disk (issue 054).
        try {
            $application->signed_pdf_path = app(TalkShowPdfService::class)->store($application);
            $application->save();
        } catch (\Exception $e) {
            Log::error('Failed to generate signed talk show PDF: '.$e->getMessage());
        }

        TalkShowAudit::create([
            'talk_show_id' => $application->id,
            'action' => 'submitted',
            'old_status' => null,
            'new_status' => TalkShow::STATUS_SUBMITTED,
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'details' => 'Application submitted with electronic signature and agreement acceptance.',
            'created_at' => now(),
        ]);

        $this->sendInterviewNotification($post);

        try {
            Mail::to($post['email'])->send(new TalkShowApplicationReceived($application));
        } catch (\Exception $e) {
            Log::error('Failed to send talk show confirmation email: '.$e->getMessage());
        }

        return redirect()->route('contact')->with('contact_success', 'Your application has been received. We will contact you soon.');
    }

    /**
     * Admin-only download of the signed application PDF (issue 054).
     */
    public function downloadSignedPdf(TalkShow $talkShow)
    {
        $application = $talkShow;

        if (blank($application->signed_pdf_path) || ! Storage::disk('local')->exists($application->signed_pdf_path)) {
            abort(404);
        }

        return Storage::disk('local')->download(
            $application->signed_pdf_path,
            'talk-show-application-'.$application->id.'-signed.pdf'
        );
    }

    public function loadWork(Request $request)
    {
        $html = view('frontend.ajaxv', [
            'id' => (int) $request->post('id'),
            'work_name' => $request->post('work_name'),
            'work_detail' => $request->post('work_detail'),
            'work_web' => $request->post('work_web'),
            'work_from' => $request->post('work_from'),
            'work_to' => $request->post('work_to'),
        ])->render();

        return response()->json(['html' => $html]);
    }

    private function sendInterviewNotification(array $post): void
    {
        $to = Setting::get('email');

        try {
            Mail::send('mails.talk-show', [
                'name' => $post['name'],
                'email' => $post['email'],
                'phone' => $post['phone'],
                'bio' => $post['bio'],
                'interview' => $post['interview'],
            ], function ($mail) use ($to, $post) {
                $mail->to($to)
                    ->subject('Talk Show')
                    ->from(config('mail.from.address'), config('mail.from.name'))
                    ->replyTo($post['email']);
            });
        } catch (\Exception $e) {
            Log::error('Failed to send talk show interview email: '.$e->getMessage());
        }
    }

    private function sendNotification(array $post): void
    {
        $to = Setting::get('email');

        try {
            Mail::send('mails.contact-us', [
                'name' => $post['name'],
                'email' => $post['email'],
                'phone' => $post['phone'],
                'reason' => $post['reason'],
                // Laravel's Mailer overwrites the "message" key with its own
                // Illuminate\Mail\Message instance before rendering, so the
                // body must use a different key (the view expects inquiryBody).
                'inquiryBody' => $post['message'],
            ], function ($mail) use ($to, $post) {
                $mail->to($to)
                    ->subject('Contact Us')
                    ->from(config('mail.from.address'), config('mail.from.name'))
                    ->replyTo($post['email']);
            });
        } catch (\Exception $e) {
            Log::error('Failed to send contact us email: '.$e->getMessage());
        }
    }
}
