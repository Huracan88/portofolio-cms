<?php

use App\Livewire\Pages\Contact;
use App\Mail\ContactMessageReceived;
use App\Models\ContactMessage;
use App\Models\Post;
use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('home page renders successfully', function () {
    $this->seed();
    $response = $this->get(route('home'));
    $response->assertOk();
    $response->assertSee('Andrés');
    $response->assertSee('Fullstack');
});

test('home page displays skills grouped', function () {
    $this->seed();
    $response = $this->get(route('home'));
    $response->assertOk();
    $response->assertSee('backend');
    $response->assertSee('PHP');
});

test('home page displays featured projects', function () {
    $this->seed();
    $response = $this->get(route('home'));
    $response->assertOk();
    $featured = Project::where('is_visible', true)->where('is_featured', true)->first();
    if ($featured) {
        $response->assertSee($featured->title);
    }
});

test('home page displays attribute stat blocks', function () {
    $this->seed();
    $response = $this->get(route('home'));
    $response->assertOk();
    $response->assertSee(__('YEARS'));
    $response->assertSee(__('Skills'));
});

test('home page uses neo-brutalist design elements', function () {
    $this->seed();
    $response = $this->get(route('home'));
    $response->assertOk();
    $response->assertSee(__('STATUS: READY FOR PRODUCTION'));
    $response->assertSee(__('ENGINEER'));
    $response->assertSee(__('HIRE ME'));
});

test('home page displays featured projects and skills', function () {
    $this->seed();
    $response = $this->get(route('home'));
    $response->assertOk();
    $response->assertSee(__('POWER-UPS'));
    $response->assertSee(__('ATTRIBUTES'));
    $response->assertSee(__('TECH & SKILLS'));
});

test('legacy home-2 and home-3 urls return 404', function () {
    $this->seed();
    $this->get('/home-2')->assertNotFound();
    $this->get('/home-3')->assertNotFound();
});

test('projects index renders successfully', function () {
    $this->seed();
    $response = $this->get(route('projects.index'));
    $response->assertOk();
    $response->assertSee(__('ALL PROJECTS'));
    $project = Project::where('is_visible', true)->first();
    if ($project) {
        $response->assertSee($project->title);
    }
});

test('projects index filters by sector', function () {
    $this->seed();
    $response = $this->get(route('projects.index', ['sector' => 'government']));
    $response->assertOk();
    expect(Project::where('sector', 'government')->where('is_visible', true)->count())->toBeGreaterThan(0);
});

test('project show renders successfully', function () {
    $this->seed();
    $project = Project::where('is_visible', true)->first();
    expect($project)->not->toBeNull();
    $response = $this->get(route('projects.show', $project));
    $response->assertOk();
    $response->assertSee($project->title);
});

test('project show returns 404 for hidden project', function () {
    $this->seed();
    $project = Project::factory()->create([
        'is_visible' => false,
        'slug' => 'hidden-project-test-'.uniqid(),
        'title_en' => 'Hidden Project Test',
    ]);
    $response = $this->get(route('projects.show', $project));
    $response->assertNotFound();
});

test('blog index renders successfully', function () {
    $this->seed();
    $response = $this->get(route('blog.index'));
    $response->assertOk();
    $response->assertSee(__('ARTICLES'));
    $response->assertSee('Eloquent');
});

test('blog show renders successfully for published post', function () {
    $this->seed();
    $post = Post::where('is_published', true)->whereNotNull('published_at')->first();
    expect($post)->not->toBeNull();
    $response = $this->get(route('blog.show', $post));
    $response->assertOk();
    $response->assertSee($post->title);
});

test('blog show returns 404 for unpublished post', function () {
    $this->seed();
    $post = Post::where('is_published', false)->first();
    expect($post)->not->toBeNull();
    $response = $this->get(route('blog.show', $post));
    $response->assertNotFound();
});

test('contact page renders successfully', function () {
    $this->seed();
    $response = $this->get(route('contact'));
    $response->assertOk();
    $response->assertSee(__('GET IN TOUCH'));
    $response->assertSee('Contact');
});

test('contact form submits, saves to database and sends notification email', function () {
    $this->seed();
    Mail::fake();
    RateLimiter::clear('contact-submit:'.sha1('127.0.0.1'));
    config(['services.turnstile.site_key' => null, 'services.turnstile.secret_key' => null]);

    Livewire::test(Contact::class)
        ->set('name', 'John Doe')
        ->set('email', 'john@example.com')
        ->set('subject', 'Test Subject')
        ->set('message', 'This is a test message with enough length to pass validation.')
        ->set('formRenderedAt', now()->subSeconds(10)->timestamp)
        ->call('submit')
        ->assertSet('sent', true);

    expect(ContactMessage::where('email', 'john@example.com')->count())->toBe(1);

    Mail::assertSent(ContactMessageReceived::class, function (ContactMessageReceived $mail) {
        return $mail->contactMessage->email === 'john@example.com'
            && $mail->contactMessage->name === 'John Doe';
    });
});

test('contact form validates required fields', function () {
    $this->seed();
    RateLimiter::clear('contact-submit:'.sha1('127.0.0.1'));
    config(['services.turnstile.site_key' => null, 'services.turnstile.secret_key' => null]);

    Livewire::test(Contact::class)
        ->set('name', '')
        ->set('email', '')
        ->set('message', '')
        ->set('formRenderedAt', now()->subSeconds(10)->timestamp)
        ->call('submit')
        ->assertHasErrors(['name', 'email', 'message']);
});

test('contact form honeypot rejects silently and does not send email', function () {
    $this->seed();
    Mail::fake();
    RateLimiter::clear('contact-submit:'.sha1('127.0.0.1'));
    config(['services.turnstile.site_key' => null, 'services.turnstile.secret_key' => null]);

    Livewire::test(Contact::class)
        ->set('name', 'Bot')
        ->set('email', 'bot@example.com')
        ->set('message', 'This is a spam message that should be caught by the honeypot.')
        ->set('website', 'https://spam.com')
        ->set('formRenderedAt', now()->subSeconds(10)->timestamp)
        ->call('submit')
        ->assertSet('sent', true);

    expect(ContactMessage::where('email', 'bot@example.com')->count())->toBe(0);
    Mail::assertNothingSent();
});

test('locale switch changes app locale', function () {
    $this->seed();
    $this->get(route('locale.switch', ['locale' => 'en']));
    $this->get(route('home'));
    expect(app()->getLocale())->toBe('en');
    $this->get(route('locale.switch', ['locale' => 'es']));
    $this->get(route('home'));
    expect(app()->getLocale())->toBe('es');
});

test('locale switch rejects invalid locale', function () {
    $this->seed();
    $this->get(route('locale.switch', ['locale' => 'fr']));
    $this->get(route('home'));
    expect(app()->getLocale())->toBe('es');
});

test('auto detects spanish when browser Accept-Language header is spanish', function () {
    $this->seed();
    $this->withHeaders(['Accept-Language' => 'es-ES,es;q=0.9'])
        ->get(route('home'));
    expect(app()->getLocale())->toBe('es');
});

test('auto detects english when browser Accept-Language header is english', function () {
    $this->seed();
    $this->withHeaders(['Accept-Language' => 'en-US,en;q=0.9'])
        ->get(route('home'));
    expect(app()->getLocale())->toBe('en');
});

test('defaults to english when browser Accept-Language is any non-spanish language', function () {
    $this->seed();
    $this->withHeaders(['Accept-Language' => 'fr-FR,fr;q=0.9,de;q=0.8'])
        ->get(route('home'));
    expect(app()->getLocale())->toBe('en');
});

test('explicit locale session or cookie overrides browser Accept-Language header', function () {
    $this->seed();
    $this->withHeaders(['Accept-Language' => 'en-US,en;q=0.9'])
        ->withSession(['locale' => 'es'])
        ->get(route('home'));
    expect(app()->getLocale())->toBe('es');
});

test('robots.txt returns allowed content with sitemap reference', function () {
    $response = $this->get('/robots.txt');
    $response->assertOk();
    $response->assertHeader('Content-Type', 'text/plain; charset=utf-8');
    $response->assertSee('User-agent: *');
    $response->assertSee('Allow: /');
    $response->assertSee('Sitemap: ');
    $response->assertSee('/sitemap.xml');
});

test('sitemap.xml returns valid xml with correct content type', function () {
    $this->seed();
    $response = $this->get('/sitemap.xml');
    $response->assertOk();
    $response->assertHeader('Content-Type', 'application/xml; charset=utf-8');
    $response->assertSee('<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">', false);
    $response->assertSee(route('home'));
    $response->assertSee(route('projects.index'));
    $response->assertSee(route('blog.index'));
    $response->assertSee(route('contact'));
});

test('sitemap.xml includes visible projects', function () {
    $this->seed();
    $response = $this->get('/sitemap.xml');
    $visibleProjects = Project::where('is_visible', true)->get();
    foreach ($visibleProjects as $project) {
        $response->assertSee(route('projects.show', $project));
    }
});

test('sitemap.xml includes published posts', function () {
    $this->seed();
    $response = $this->get('/sitemap.xml');
    $publishedPosts = Post::where('is_published', true)
        ->where('published_at', '<=', now())
        ->get();
    foreach ($publishedPosts as $post) {
        $response->assertSee(route('blog.show', $post));
    }
});

test('home page has og meta tags', function () {
    $this->seed();
    $response = $this->get(route('home'));
    $response->assertOk();
    $response->assertSee('<meta property="og:title"', false);
    $response->assertSee('<meta property="og:description"', false);
    $response->assertSee('<meta property="og:type" content="profile"', false);
    $response->assertSee('<meta name="twitter:card" content="summary_large_image"', false);
});

test('project show has og meta tags with image', function () {
    $this->seed();
    $project = Project::where('is_visible', true)->first();
    expect($project)->not->toBeNull();
    $response = $this->get(route('projects.show', $project));
    $response->assertOk();
    $response->assertSee('<meta property="og:title"', false);
    $response->assertSee('<link rel="canonical"', false);
});

test('blog show has article og type', function () {
    $this->seed();
    $post = Post::where('is_published', true)->whereNotNull('published_at')->first();
    expect($post)->not->toBeNull();
    $response = $this->get(route('blog.show', $post));
    $response->assertOk();
    $response->assertSee('<meta property="og:type" content="article"', false);
});

test('home page renders the AI portrait carousel', function () {
    $this->seed();
    $response = $this->get(route('home'));
    $response->assertOk();
    $response->assertSee('aria-roledescription="'.__('carousel').'"', false);
    $response->assertSee(__('AI generated portraits'), false);
    foreach (range(1, 9) as $i) {
        $extension = is_file(public_path('images/gemini-portraits/gemini-portrait-'.$i.'.png')) ? 'png' : 'jpg';
        $response->assertSee('gemini-portrait-'.$i.'.'.$extension, false);
        $response->assertSee(__('AI generated pixel portrait :n', ['n' => $i]), false);
    }
    $response->assertSee(__('Next portrait'), false);
    $response->assertSee(__('Previous portrait'), false);
});

test('header renders mobile language switcher alongside hamburger menu and removes it from drawer', function () {
    $this->seed();
    $response = $this->get(route('home'));
    $response->assertOk();
    $response->assertSee('flex md:hidden items-center gap-2', false);
    $response->assertDontSee('// '.__('Language').':', false);
});
