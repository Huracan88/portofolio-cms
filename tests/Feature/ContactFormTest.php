<?php

use App\Livewire\Pages\Contact;
use App\Mail\ContactMessageReceived;
use App\Models\ContactMessage;
use App\Services\TurnstileVerifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function fillValidContactForm($component)
{
    return $component
        ->set('name', 'Jane Doe')
        ->set('email', 'jane@example.com')
        ->set('subject', 'Proyecto web')
        ->set('message', 'Hola, me gustaría hablar sobre un proyecto Laravel.')
        ->set('formRenderedAt', now()->subSeconds(10)->timestamp);
}

beforeEach(function () {
    Http::preventStrayRequests();
    Mail::fake();

    $key = 'contact-submit:'.sha1('127.0.0.1');
    RateLimiter::clear($key);
    RateLimiter::clear('contact-submit:'.sha1('::1'));
    RateLimiter::clear('contact-submit:'.sha1('unknown'));

    config([
        'mail.contact_recipient' => 'andrespintocamara@gmail.com',
        'mail.from.address' => 'noreply@example.com',
        'services.turnstile.site_key' => '0x4AAAAAAAtestsitekey',
        'services.turnstile.secret_key' => 'test-secret-key-abcdef123456',
        'services.turnstile.verify_url' => 'https://challenges.cloudflare.com/turnstile/v0/siteverify',
    ]);
});

afterEach(function () {
    RateLimiter::clear('contact-submit:'.sha1('127.0.0.1'));
});

test('valid submission with active turnstile saves message, sends email and verifies token', function () {
    Http::fake([
        'https://challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response([
            'success' => true,
            'hostname' => 'andrespinto.com',
        ]),
    ]);

    fillValidContactForm(Livewire::test(Contact::class))
        ->set('captchaToken', 'token-valido-1')
        ->call('submit')
        ->assertHasNoErrors()
        ->assertSet('sent', true)
        ->assertSet('captchaToken', '')
        ->assertSet('name', '')
        ->assertDispatched('contact-turnstile-reset');

    $saved = ContactMessage::query()->sole();
    expect($saved->name)->toBe('Jane Doe')
        ->and($saved->email)->toBe('jane@example.com')
        ->and($saved->subject)->toBe('Proyecto web')
        ->and($saved->message)->toBe('Hola, me gustaría hablar sobre un proyecto Laravel.')
        ->and($saved->is_read)->toBeFalse();

    Mail::assertSent(ContactMessageReceived::class, function (ContactMessageReceived $mail) {
        $envelope = $mail->envelope();
        $firstTo = $mail->to[0] ?? null;
        $replyTo = $envelope->replyTo[0] ?? null;

        return $mail->hasTo('andrespintocamara@gmail.com')
            && is_array($firstTo)
            && ($firstTo['address'] ?? null) === 'andrespintocamara@gmail.com'
            && $replyTo instanceof Address
            && $replyTo->address === 'jane@example.com'
            && $replyTo->name === 'Jane Doe';
    });
    Mail::assertSent(ContactMessageReceived::class, 1);

    Http::assertSent(fn (Request $request) => str_contains($request->url(), 'siteverify')
        && $request['response'] === 'token-valido-1'
        && $request['secret'] === 'test-secret-key-abcdef123456'
        && $request['remoteip'] === '127.0.0.1');
    Http::assertSentCount(1);
});

test('empty captcha token fails validation without calling siteverify or saving', function () {
    Http::fake(['*' => Http::response(['success' => true])]);

    fillValidContactForm(Livewire::test(Contact::class))
        ->set('captchaToken', '')
        ->call('submit')
        ->assertHasErrors(['captchaToken'])
        ->assertSet('sent', false)
        ->assertSet('captchaToken', '')
        ->assertDispatched('contact-turnstile-reset');

    expect(ContactMessage::count())->toBe(0);
    Mail::assertNothingSent();
    Http::assertNothingSent();
});

test('siteverify returning success false fails captcha, resets token and keeps input', function () {
    Http::fake([
        '*' => Http::response([
            'success' => false,
            'error-codes' => ['timeout-or-duplicate'],
        ]),
    ]);

    fillValidContactForm(Livewire::test(Contact::class))
        ->set('captchaToken', 'token-duplicado')
        ->call('submit')
        ->assertHasErrors(['captchaToken'])
        ->assertSet('sent', false)
        ->assertSet('captchaToken', '')
        ->assertSet('name', 'Jane Doe')
        ->assertSet('email', 'jane@example.com')
        ->assertSet('subject', 'Proyecto web')
        ->assertSet('message', 'Hola, me gustaría hablar sobre un proyecto Laravel.')
        ->assertDispatched('contact-turnstile-reset');

    expect(ContactMessage::count())->toBe(0);
    Mail::assertNothingSent();
    Http::assertSentCount(1);
});

test('network exception from siteverify fails closed without saving or emailing', function () {
    Log::spy();
    Http::fake(fn () => throw new ConnectionException('Connection timed out'));

    fillValidContactForm(Livewire::test(Contact::class))
        ->set('captchaToken', 'token-timeout')
        ->call('submit')
        ->assertHasErrors(['captchaToken'])
        ->assertSet('sent', false)
        ->assertSet('captchaToken', '')
        ->assertSet('name', 'Jane Doe')
        ->assertDispatched('contact-turnstile-reset');

    expect(ContactMessage::count())->toBe(0);
    Mail::assertNothingSent();
    Log::shouldHaveReceived('warning')
        ->once()
        ->with('Turnstile verification request failed', ['exception_class' => ConnectionException::class]);
});

test('http 500 from siteverify fails closed without saving or emailing', function () {
    Http::fake(['*' => Http::response('Server Error', 500)]);

    fillValidContactForm(Livewire::test(Contact::class))
        ->set('captchaToken', 'token-500')
        ->call('submit')
        ->assertHasErrors(['captchaToken'])
        ->assertSet('sent', false)
        ->assertSet('captchaToken', '')
        ->assertDispatched('contact-turnstile-reset');

    expect(ContactMessage::count())->toBe(0);
    Mail::assertNothingSent();
});

test('field validation failure does not call siteverify or spend captcha token', function () {
    Http::fake(['*' => Http::response(['success' => true])]);

    fillValidContactForm(Livewire::test(Contact::class))
        ->set('name', 'X')
        ->set('email', 'not-an-email')
        ->set('captchaToken', 'token-no-gastado')
        ->call('submit')
        ->assertHasErrors(['name', 'email'])
        ->assertSet('sent', false)
        ->assertSet('captchaToken', 'token-no-gastado');

    expect(ContactMessage::count())->toBe(0);
    Mail::assertNothingSent();
    Http::assertNothingSent();
});

test('empty subject is accepted and one character subject fails min rule', function () {
    Http::fake(['*' => Http::response(['success' => true])]);

    fillValidContactForm(Livewire::test(Contact::class))
        ->set('subject', 'a')
        ->set('captchaToken', 'token-subject')
        ->call('submit')
        ->assertHasErrors(['subject'])
        ->assertSet('captchaToken', 'token-subject');

    Http::assertNothingSent();

    fillValidContactForm(Livewire::test(Contact::class))
        ->set('subject', '')
        ->set('captchaToken', 'token-subject')
        ->call('submit')
        ->assertHasNoErrors()
        ->assertSet('sent', true);

    expect(ContactMessage::query()->sole()->subject)->toBeNull();
    Http::assertSentCount(1);
});

test('production environment rejects dummy turnstile keys and omits widget script', function () {
    Http::fake(['*' => Http::response(['success' => true])]);

    config([
        'app.env' => 'production',
        'services.turnstile.site_key' => '1x00000000000000000000AA',
        'services.turnstile.secret_key' => '1x0000000000000000000000000000000AA',
    ]);
    $this->app->instance('env', 'production');

    $verifier = app(TurnstileVerifier::class);
    expect($verifier->isEnabled())->toBeFalse()
        ->and($verifier->siteKey())->toBeNull()
        ->and($verifier->verify('XXXX.DUMMY.TOKEN.XXXX', '127.0.0.1'))->toBeFalse();

    Http::assertNothingSent();

    $this->get('/contact?lang=es')
        ->assertOk()
        ->assertDontSee('challenges.cloudflare.com/turnstile/v0/api.js', false);
});

test('production environment rejects a dummy site key even with a real secret key', function () {
    config([
        'app.env' => 'production',
        'services.turnstile.site_key' => '1x00000000000000000000AA',
        'services.turnstile.secret_key' => 'test-secret-key-abcdef123456',
    ]);

    expect(app(TurnstileVerifier::class)->isEnabled())->toBeFalse()
        ->and(app(TurnstileVerifier::class)->siteKey())->toBeNull();

    config([
        'services.turnstile.site_key' => '0x4AAAAAAAtestsitekey',
        'services.turnstile.secret_key' => '2x00000000000000000000AB',
    ]);

    expect(app(TurnstileVerifier::class)->isEnabled())->toBeFalse();
});

test('local testing environment allows official cloudflare dummy keys', function () {
    config([
        'app.env' => 'testing',
        'services.turnstile.site_key' => '1x00000000000000000000AA',
        'services.turnstile.secret_key' => '1x0000000000000000000000000000000AA',
    ]);

    expect(app(TurnstileVerifier::class)->isEnabled())->toBeTrue()
        ->and(app(TurnstileVerifier::class)->siteKey())->toBe('1x00000000000000000000AA');
});

test('honeypot filled field silently simulates success without side effects', function () {
    Http::fake(['*' => Http::response(['success' => true])]);

    fillValidContactForm(Livewire::test(Contact::class))
        ->set('website', 'https://spam.example.com')
        ->set('captchaToken', 'token-bot')
        ->call('submit')
        ->assertSet('sent', true)
        ->assertSet('name', '')
        ->assertSet('email', '')
        ->assertSet('message', '')
        ->assertSet('website', '')
        ->assertSet('captchaToken', '')
        ->assertDispatched('contact-turnstile-reset');

    expect(ContactMessage::count())->toBe(0);
    Mail::assertNothingSent();
    Http::assertNothingSent();
});

test('time trap rejects too fast submissions with simulated success and no side effects', function () {
    Http::fake(['*' => Http::response(['success' => true])]);

    fillValidContactForm(Livewire::test(Contact::class))
        ->set('formRenderedAt', now()->timestamp)
        ->set('captchaToken', 'token-fast')
        ->call('submit')
        ->assertSet('sent', true)
        ->assertSet('name', '')
        ->assertSet('captchaToken', '')
        ->assertDispatched('contact-turnstile-reset');

    expect(ContactMessage::count())->toBe(0);
    Mail::assertNothingSent();
    Http::assertNothingSent();
});

test('rate limit per ip blocks sixth attempt and allows again after decay window', function () {
    Http::fake(['*' => Http::response(['success' => true])]);
    $key = 'contact-submit:'.sha1('127.0.0.1');

    $component = Livewire::test(Contact::class);

    for ($i = 1; $i <= 5; $i++) {
        fillValidContactForm($component)
            ->set('captchaToken', 'token-'.$i)
            ->call('submit')
            ->assertHasNoErrors()
            ->assertSet('sent', true);

        $component->call('resetForm');
    }

    expect(ContactMessage::count())->toBe(5);
    Mail::assertSent(ContactMessageReceived::class, 5);
    Http::assertSentCount(5);

    fillValidContactForm($component)
        ->set('captchaToken', 'token-6')
        ->call('submit')
        ->assertHasErrors(['form'])
        ->assertSet('sent', false)
        ->assertSet('captchaToken', 'token-6');

    expect(ContactMessage::count())->toBe(5);
    Mail::assertSent(ContactMessageReceived::class, 5);
    Http::assertSentCount(5);

    $this->travel(601)->seconds();

    fillValidContactForm($component)
        ->set('captchaToken', 'token-after-decay')
        ->set('formRenderedAt', now()->subSeconds(10)->timestamp)
        ->call('submit')
        ->assertHasNoErrors()
        ->assertSet('sent', true);

    expect(ContactMessage::count())->toBe(6);
    Mail::assertSent(ContactMessageReceived::class, 6);
    Http::assertSentCount(6);

    RateLimiter::clear($key);
    expect(RateLimiter::tooManyAttempts($key, 5))->toBeFalse();
});

test('resetForm allows a second legitimate message with single use tokens and rejects token reuse', function () {
    $usedTokens = [];
    Http::fake(['*' => function (Request $request) use (&$usedTokens) {
        $token = is_string($request['response'] ?? null) ? $request['response'] : '';

        if ($token === '' || in_array($token, $usedTokens, true)) {
            return Http::response(['success' => false, 'error-codes' => ['timeout-or-duplicate']]);
        }

        $usedTokens[] = $token;

        return Http::response(['success' => true]);
    }]);

    $component = Livewire::test(Contact::class);

    fillValidContactForm($component)
        ->set('captchaToken', 'token-uno')
        ->call('submit')
        ->assertHasNoErrors()
        ->assertSet('sent', true);

    $component->call('resetForm')
        ->assertSet('sent', false)
        ->assertSet('captchaToken', '')
        ->assertSet('name', '')
        ->assertDispatched('contact-turnstile-reset');

    fillValidContactForm($component)
        ->set('captchaToken', 'token-dos')
        ->call('submit')
        ->assertHasNoErrors()
        ->assertSet('sent', true);

    expect(ContactMessage::count())->toBe(2);
    Mail::assertSent(ContactMessageReceived::class, 2);

    $component->call('resetForm');

    fillValidContactForm($component)
        ->set('captchaToken', 'token-uno')
        ->call('submit')
        ->assertHasErrors(['captchaToken'])
        ->assertSet('sent', false)
        ->assertSet('captchaToken', '')
        ->assertDispatched('contact-turnstile-reset');

    expect(ContactMessage::count())->toBe(2);
    Mail::assertSent(ContactMessageReceived::class, 2);
});

test('smtp mail failure keeps message saved in database and marks form as sent', function () {
    Http::fake(['*' => Http::response(['success' => true])]);
    Log::spy();

    $mailerMock = Mockery::mock();
    $mailerMock->shouldReceive('send')
        ->once()
        ->andThrow(new RuntimeException('SMTP 535 Authentication failed'));

    Mail::shouldReceive('to')
        ->once()
        ->with('andrespintocamara@gmail.com')
        ->andReturn($mailerMock);

    fillValidContactForm(Livewire::test(Contact::class))
        ->set('captchaToken', 'token-smtp-fail')
        ->call('submit')
        ->assertHasNoErrors()
        ->assertSet('sent', true);

    expect(ContactMessage::count())->toBe(1)
        ->and(ContactMessage::query()->first()->email)->toBe('jane@example.com');

    Log::shouldHaveReceived('error')
        ->once()
        ->with('Failed to send contact notification email.', Mockery::type('array'));

    $this->addToAssertionCount(1);
});

test('mailable escapes html, strips crlf from headers and renders escaped plain text view', function () {
    $message = ContactMessage::create([
        'name' => 'Eva <script>alert(1)</script>',
        'email' => 'eva@example.com',
        'subject' => "Hola\r\nBcc: atacante@example.com",
        'message' => '<b>negrita</b> & texto',
        'is_read' => false,
    ]);

    $mailable = new ContactMessageReceived($message);
    $html = $mailable->render();

    expect($html)->not->toContain('<script>alert(1)</script>')
        ->and($html)->toContain('&lt;script&gt;')
        ->and($html)->not->toContain('<b>negrita</b>');

    $envelope = $mailable->envelope();
    expect(str_contains((string) $envelope->subject, "\n"))->toBeFalse()
        ->and(str_contains((string) $envelope->subject, "\r"))->toBeFalse()
        ->and($envelope->subject)->toContain('Hola')
        ->and($envelope->replyTo)->toHaveCount(1)
        ->and($envelope->replyTo[0]->address)->toBe('eva@example.com')
        ->and($envelope->replyTo[0]->name)->not->toContain("\n");

    expect($mailable->content()->text)->toBe('emails.contact-message-plain');

    $text = view('emails.contact-message-plain', ['contactMessage' => $message])->render();
    expect($text)->toContain('NUEVO MENSAJE DE CONTACTO')
        ->and($text)->toContain('negrita')
        ->and($text)->not->toContain('<script>')
        ->and($text)->not->toContain('<b>negrita</b>')
        ->and($text)->not->toContain('<div');

    $noSubject = new ContactMessageReceived(new ContactMessage([
        'name' => 'Sin Asunto',
        'email' => 'sinasunto@example.com',
        'subject' => null,
        'message' => 'Mensaje de prueba suficientemente largo.',
    ]));
    expect($noSubject->envelope()->subject)->toContain('Nuevo mensaje de Sin Asunto');
});

test('public contact page renders turnstile widget and script only when enabled in both locales', function () {
    $this->get('/contact?lang=es')
        ->assertOk()
        ->assertSee('https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit', false)
        ->assertSee('wire:ignore', false)
        ->assertSee('Verificación de seguridad');

    $this->get('/contact?lang=en')
        ->assertOk()
        ->assertSee('https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit', false)
        ->assertSee('wire:ignore', false)
        ->assertSee('Security check');

    config([
        'services.turnstile.site_key' => null,
        'services.turnstile.secret_key' => null,
    ]);

    $this->get('/contact?lang=es')
        ->assertOk()
        ->assertDontSee('challenges.cloudflare.com/turnstile/v0/api.js', false);
});

test('field validation messages are localized in Spanish and English', function (): void {
    app()->setLocale('es');
    session(['locale' => 'es']);

    Livewire::test(Contact::class)
        ->set('name', '')
        ->set('email', 'no-es-email')
        ->set('message', 'corta')
        ->set('formRenderedAt', now()->subSeconds(10)->timestamp)
        ->call('submit')
        ->assertHasErrors(['name', 'email', 'message'])
        ->assertSee('Por favor, introduce tu nombre.')
        ->assertSee('Introduce una dirección de correo electrónico válida.')
        ->assertSee('El mensaje debe tener al menos 10 caracteres.');

    RateLimiter::clear('contact-submit:'.sha1('127.0.0.1'));

    app()->setLocale('en');
    session(['locale' => 'en']);

    Livewire::test(Contact::class)
        ->set('name', '')
        ->set('email', 'not-an-email')
        ->set('message', 'short')
        ->set('formRenderedAt', now()->subSeconds(10)->timestamp)
        ->call('submit')
        ->assertHasErrors(['name', 'email', 'message'])
        ->assertSee('Please enter your name.')
        ->assertSee('Please enter a valid email address.')
        ->assertSee('The message must be at least 10 characters.');
});
