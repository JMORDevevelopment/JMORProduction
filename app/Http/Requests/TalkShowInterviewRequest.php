<?php

namespace App\Http\Requests;

use Closure;
use Illuminate\Foundation\Http\FormRequest;

class TalkShowInterviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge($this->trimRecursive($this->all()));

        if (is_string($this->input('phone'))) {
            $this->merge([
                'phone' => preg_replace('/\s+/', ' ', $this->input('phone')),
            ]);
        }

        if (is_string($this->input('signature'))) {
            $this->merge([
                'signature' => preg_replace('/\s+/', ' ', trim($this->input('signature'))),
            ]);
        }

        $links = $this->input('weblink');

        if (is_array($links)) {
            $this->merge([
                'weblink' => array_map(function ($link) {
                    if (! is_string($link)) {
                        return $link;
                    }

                    $link = trim($link);

                    if ($link !== '' && ! preg_match('#^https?://#i', $link)) {
                        $link = 'https://'.$link;
                    }

                    return $link;
                }, $links),
            ]);
        }
    }

    private function trimRecursive($value)
    {
        if (is_array($value)) {
            return array_map([$this, 'trimRecursive'], $value);
        }

        return is_string($value) ? trim($value) : $value;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:80', 'regex:/^(?=.*\p{L})[\p{L}\p{M} \'’.-]+$/u'],
            'last_name' => ['required', 'string', 'max:80', 'regex:/^(?=.*\p{L})[\p{L}\p{M} \'’.-]+$/u'],
            'company_name' => ['nullable', 'string', 'max:100'],
            'phone' => ['required', 'string', 'regex:/^[0-9\s\-\+\(\)]+(?:\s*(?:x|ext\.?|#)\s*\d{1,6})?$/i', 'max:30'],
            'email' => ['required', 'email', 'max:50'],
            'bio' => ['required', 'string', 'max:999'],
            'work_name' => ['required', 'array', 'min:1'],
            // nullable: empty strings are converted to null by middleware, and
            // description / web link are optional on an entry.
            'work_name.*' => ['nullable', 'string', 'max:500'],
            'work_detail' => ['required', 'array', 'min:1'],
            'work_detail.*' => ['nullable', 'string', 'max:5000'],
            'weblink' => ['required', 'array', 'min:1'],
            'weblink.*' => ['nullable', 'string', 'max:500'],
            'work_from' => ['required', 'array', 'min:1'],
            'work_from.*' => ['required', 'date_format:Y-m'],
            'work_to' => ['required', 'array', 'min:1'],
            'work_to.*' => ['required', 'date_format:Y-m'],
            'interview' => ['required', 'string', 'max:10000'],
            'signature' => ['required', 'string', 'max:100', 'regex:/^(?=.*\p{L})[\p{L}\p{M} \'’.-]+$/u'],
            'agreement_accepted' => ['required', 'accepted'],
            'protection_question' => [
                'required',
                'integer',
                function (string $attribute, mixed $value, Closure $fail) {
                    // Validate against the numbers seeded in session when the
                    // form was rendered; posted firstNumber/secondNumber are
                    // ignored so the challenge cannot be solved client-side (M12).
                    $numbers = session('captcha_numbers');
                    if (! is_array($numbers) || count($numbers) !== 2) {
                        $fail('Your answer is wrong!');

                        return;
                    }
                    $expected = (int) $numbers[0] + (int) $numbers[1];
                    if ((int) $value !== $expected) {
                        $fail('Your answer is wrong!');
                    }
                },
            ],
        ];
    }

    public function after(): array
    {
        return [
            function ($validator) {
                $names = $this->input('work_name');

                if (! is_array($names)) {
                    return;
                }

                $currentMonth = now()->format('Y-m');

                foreach (['work_from' => 'start', 'work_to' => 'end'] as $field => $label) {
                    $dates = $this->input($field);

                    if (! is_array($dates)) {
                        continue;
                    }

                    if (count($dates) !== count($names)) {
                        $validator->errors()->add($field, "Please choose a {$label} month and year for every show or experience.");
                    }

                    foreach ($dates as $index => $date) {
                        if (is_string($date) && $date > $currentMonth) {
                            $validator->errors()->add("{$field}.{$index}", "The {$label} month cannot be in the future.");
                        }
                    }
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Please enter your first name.',
            'name.max' => 'First name cannot exceed 80 characters.',
            'name.regex' => 'First name may only contain letters, spaces, hyphens, apostrophes, and periods, and must include at least one letter.',
            'last_name.required' => 'Please enter your last name.',
            'last_name.max' => 'Last name cannot exceed 80 characters.',
            'last_name.regex' => 'Last name may only contain letters, spaces, hyphens, apostrophes, and periods, and must include at least one letter.',
            'company_name.max' => 'Company name cannot exceed 100 characters.',
            'phone.required' => 'Phone number is required.',
            'phone.regex' => 'Please enter a valid phone number (digits, spaces, +, -, parentheses), optionally followed by an extension such as x108.',
            'phone.max' => 'Phone number cannot exceed 30 characters.',
            'email.required' => 'Email address is required.',
            'email.email' => 'Please enter a valid email address.',
            'email.max' => 'Email cannot exceed 50 characters.',
            'bio.required' => 'Please enter your bio.',
            'bio.max' => 'Bio cannot exceed 999 characters.',
            'work_name.required' => 'Please add at least one show or experience.',
            'work_name.min' => 'Please add at least one show or experience.',
            'work_name.*.max' => 'Show or experience name cannot exceed 500 characters.',
            'work_detail.required' => 'Please add at least one show or experience.',
            'work_detail.min' => 'Please add at least one show or experience.',
            'work_detail.*.max' => 'Description cannot exceed 5000 characters.',
            'weblink.required' => 'Please add at least one show or experience.',
            'weblink.min' => 'Please add at least one show or experience.',
            'weblink.*.max' => 'Web link cannot exceed 500 characters.',
            'work_from.required' => 'Please choose a start month and year for every show or experience.',
            'work_from.*.required' => 'Please choose a start month and year for every show or experience.',
            'work_from.*.date_format' => 'Please choose a valid start month and year.',
            'work_to.required' => 'Please choose an end month and year for every show or experience.',
            'work_to.*.required' => 'Please choose an end month and year for every show or experience.',
            'work_to.*.date_format' => 'Please choose a valid end month and year.',
            'interview.required' => 'Please enter your interview pitch concept.',
            'interview.max' => 'Interview pitch cannot exceed 10000 characters.',
            'signature.required' => 'Please type your full name as your electronic signature.',
            'signature.max' => 'Signature cannot exceed 100 characters.',
            'signature.regex' => 'Signature may only contain letters, spaces, hyphens, apostrophes, and periods, and must include at least one letter.',
            'agreement_accepted.required' => 'You must accept the guest agreement before submitting.',
            'agreement_accepted.accepted' => 'You must accept the guest agreement before submitting.',
            'protection_question.required' => 'Please answer the protection question.',
            'protection_question.integer' => 'Your answer must be a number.',
        ];
    }
}
