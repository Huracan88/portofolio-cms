<?php

namespace App\Livewire\Pages;

use App\Mail\ContactMessageReceived;
use App\Models\ContactMessage;
use App\Rules\TurnstileToken;
use App\Services\TurnstileVerifier;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Throwable;

#[Layout('layouts.app')]
class Contact extends Component
{
    private const RATE_LIMIT_MAX_ATTEMPTS = 5;

    private const RATE_LIMIT_DECAY_SECONDS = 600;

    private const MIN_FILL_SECONDS = 3;

    public string $name = '';

    public string $email = '';

    public string $subject = '';

    public string $message = '';

    public string $website = '';

    public bool $sent = false;

    public string $captchaToken = '';

    public int $formRenderedAt = 0;

    public function mount(): void
    {
        $this->formRenderedAt = now()->timestamp;
    }

    public function submit(): void
    {
        if (filled($this->website)) {
            $this->sent = true;
            $this->resetFormFields();
            $this->dispatch('contact-turnstile-reset');

            return;
        }

        $this->sent = false;

        $ip = request()->ip() ?? 'unknown';
        $key = 'contact-submit:'.sha1($ip);

        if (RateLimiter::tooManyAttempts($key, self::RATE_LIMIT_MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($key);
            $this->addError('form', __('Too many messages sent. Please try again in :seconds seconds.', [
                'seconds' => $seconds,
            ]));

            return;
        }

        RateLimiter::hit($key, self::RATE_LIMIT_DECAY_SECONDS);

        if ($this->formRenderedAt > 0 && (now()->timestamp - $this->formRenderedAt) < self::MIN_FILL_SECONDS) {
            $this->sent = true;
            $this->resetFormFields();
            $this->dispatch('contact-turnstile-reset');

            return;
        }

        $this->name = trim($this->name);
        $this->email = trim($this->email);
        $this->subject = trim($this->subject);
        $this->message = trim($this->message);

        $this->validate($this->fieldRules(), $this->fieldMessages());

        $turnstile = app(TurnstileVerifier::class);

        if ($turnstile->isEnabled()) {
            $validator = Validator::make(
                ['captchaToken' => $this->captchaToken],
                [
                    'captchaToken' => [
                        'bail',
                        'required',
                        'string',
                        'max:2048',
                        new TurnstileToken($turnstile, request()->ip()),
                    ],
                ],
                [
                    'captchaToken.required' => __('Please complete the security verification.'),
                ],
            );

            if ($validator->fails()) {
                $message = $validator->errors()->first('captchaToken');

                $this->reset('captchaToken');
                $this->dispatch('contact-turnstile-reset');
                $this->addError(
                    'captchaToken',
                    is_string($message) && $message !== ''
                        ? $message
                        : __('Security verification failed. Please try again.'),
                );

                return;
            }
        }

        $contactMessage = ContactMessage::create([
            'name' => $this->name,
            'email' => $this->email,
            'subject' => filled($this->subject) ? $this->subject : null,
            'message' => $this->message,
            'is_read' => false,
        ]);

        $recipient = config('mail.contact_recipient') ?: config('mail.from.address');

        if (is_string($recipient) && filled($recipient)) {
            try {
                Mail::to($recipient)->send(new ContactMessageReceived($contactMessage));
            } catch (Throwable $e) {
                Log::error('Failed to send contact notification email.', [
                    'contact_message_id' => $contactMessage->id,
                    'exception' => $e,
                ]);
            }
        }

        $this->sent = true;
        $this->resetFormFields();
        $this->dispatch('contact-turnstile-reset');
    }

    public function resetForm(): void
    {
        $this->sent = false;
        $this->resetErrorBag();
        $this->resetFormFields();
        $this->dispatch('contact-turnstile-reset');
    }

    public function render()
    {
        return view('livewire.pages.contact', [
            'turnstileSiteKey' => app(TurnstileVerifier::class)->siteKey(),
        ])->title(__('Contact'));
    }

    private function resetFormFields(): void
    {
        $this->reset(['name', 'email', 'subject', 'message', 'website', 'captchaToken']);
        $this->formRenderedAt = now()->timestamp;
    }

    /**
     * @return array<string, array<int, string>>
     */
    private function fieldRules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'email' => ['required', 'string', 'email:rfc', 'max:255'],
            'subject' => ['nullable', 'string', 'min:2', 'max:255'],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function fieldMessages(): array
    {
        return [
            'name.required' => __('Please enter your name.'),
            'name.min' => __('Your name must be at least 2 characters.'),
            'name.max' => __('Your name may not be greater than 255 characters.'),
            'email.required' => __('Please enter your email address.'),
            'email.email' => __('Please enter a valid email address.'),
            'email.rfc' => __('Please enter a valid email address.'),
            'email.max' => __('Your email may not be greater than 255 characters.'),
            'subject.min' => __('The subject must be at least 2 characters.'),
            'subject.max' => __('The subject may not be greater than 255 characters.'),
            'message.required' => __('Please enter a message.'),
            'message.min' => __('The message must be at least 10 characters.'),
            'message.max' => __('The message may not be greater than 5000 characters.'),
        ];
    }
}
