<?php

use App\Models\Media;
use App\Models\Project;
use App\Models\Skill;
use App\Models\Visit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

const PORTFOLIO_API_TEST_URI = '/api/v1/portfolio';
const PORTFOLIO_API_TEST_TOKEN = 'test-portfolio-token-123';

beforeEach(function (): void {
    config(['portfolio.api_token' => PORTFOLIO_API_TEST_TOKEN]);
    $this->withToken = fn () => $this->withHeaders([
        'Authorization' => 'Bearer '.PORTFOLIO_API_TEST_TOKEN,
        'Accept' => 'application/json',
    ]);
});

it('rejects requests without a valid bearer token', function (): void {
    $this->getJson(PORTFOLIO_API_TEST_URI.'/projects')->assertUnauthorized();
    $this->withHeaders(['Authorization' => 'Bearer wrong-token'])->getJson(PORTFOLIO_API_TEST_URI.'/projects')->assertUnauthorized();
});

it('fails closed with 503 when the API token is not configured', function (): void {
    config(['portfolio.api_token' => null]);

    $this->getJson(PORTFOLIO_API_TEST_URI.'/projects')
        ->assertStatus(503)
        ->assertJsonPath('message', 'Portfolio API token is not configured.');
});

it('returns 422 json validation errors for invalid payloads', function (): void {
    $response = ($this->withToken)()
        ->postJson(PORTFOLIO_API_TEST_URI.'/projects', [
            'title_en' => '',
            'project_url' => 'not-a-url',
        ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['title_en', 'project_url']);
});

it('creates a project as a hidden draft by default and hides it publicly', function (): void {
    $response = ($this->withToken)()->postJson(PORTFOLIO_API_TEST_URI.'/projects', [
        'title_en' => 'Cadastre GIS Platform',
        'excerpt_en' => 'Geospatial cadastre management.',
        'description_en' => "First paragraph.\r\nSecond line.\n- Bullet one\n- Bullet two",
        'sector' => 'government',
        'skills' => ['PHP', 'Laravel', 'PostgreSQL'],
    ]);

    $response->assertCreated()
        ->assertJsonPath('data.slug', 'cadastre-gis-platform')
        ->assertJsonPath('data.title_es', 'Cadastre GIS Platform')
        ->assertJsonPath('data.is_visible', false)
        ->assertJsonPath('data.is_featured', false)
        ->assertJsonPath('data.published_at', null)
        ->assertJsonPath('data.sort_order', 1);

    expect($response->json('data.description_en'))->toBe("First paragraph.\nSecond line.\n- Bullet one\n- Bullet two");
    expect(Project::where('slug', 'cadastre-gis-platform')->firstOrFail()->published_at)->toBeNull();

    $this->get('/projects/cadastre-gis-platform')->assertNotFound();

    $project = Project::where('slug', 'cadastre-gis-platform')->firstOrFail();
    expect($project->skills)->toHaveCount(3);
    foreach ($project->skills as $skill) {
        expect($skill->is_visible)->toBeFalse();
    }
});

it('does not track API requests as visits', function (): void {
    ($this->withToken)()->getJson(PORTFOLIO_API_TEST_URI.'/projects')->assertSuccessful();

    expect(Visit::count())->toBe(0);
});

it('reuses existing skills case-insensitively and does not duplicate skills', function (): void {
    Skill::factory()->create(['name_en' => 'Laravel', 'name_es' => 'Laravel', 'is_visible' => true]);
    Skill::factory()->create(['name_en' => 'REST APIs', 'name_es' => 'APIs REST', 'is_visible' => true]);

    $response = ($this->withToken)()->postJson(PORTFOLIO_API_TEST_URI.'/projects', [
        'title_en' => 'API Integration Project',
        'skills' => ['laravel', 'APIs REST', 'Redis', 'php'],
    ]);

    $response->assertCreated();

    expect(Skill::count())->toBe(4);

    $skillNames = collect($response->json('data.skills'))->pluck('name_en')->all();
    expect($skillNames)->toContain('Laravel', 'REST APIs', 'Redis', 'php');

    $existingLaravel = Skill::where('name_en', 'Laravel')->firstOrFail();
    expect($existingLaravel->is_visible)->toBeTrue();
});

it('appends sort_order by default and publishes explicitly on approval', function (): void {
    Project::factory()->create(['sort_order' => 5, 'slug' => 'existing-project']);

    $create = ($this->withToken)()->postJson(PORTFOLIO_API_TEST_URI.'/projects', [
        'title_en' => 'Second Project',
        'description_en' => "Line 1\nLine 2",
    ])->assertCreated();

    $slug = $create->json('data.slug');
    expect($create->json('data.sort_order'))->toBe(6);

    $publish = ($this->withToken)()->patchJson(PORTFOLIO_API_TEST_URI.'/projects/'.$slug, [
        'is_visible' => true,
    ]);

    $publish->assertSuccessful()
        ->assertJsonPath('data.is_visible', true);

    expect($publish->json('data.published_at'))->not->toBeNull();

    $this->get('/projects/'.$slug.'?lang=en')
        ->assertSuccessful()
        ->assertSee('Second Project')
        ->assertSee('Line 1', false);
});

it('sanitizes html in descriptions on the public project page', function (): void {
    Project::factory()->create([
        'slug' => 'safe-project',
        'title_en' => 'Safe Project',
        'description_en' => '<p>Contenido seguro</p><script>alert(1)</script>',
        'is_visible' => true,
    ]);

    $this->get('/projects/safe-project?lang=en')
        ->assertSuccessful()
        ->assertSee('Contenido seguro', false)
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertDontSee('alert(1)', false);

    Project::factory()->create([
        'slug' => 'escaped-plain-script-project',
        'title_en' => 'Escaped Plain Script Project',
        'description_en' => '<script>alert(1)</script>',
        'is_visible' => true,
    ]);

    $this->get('/projects/escaped-plain-script-project?lang=en')
        ->assertSuccessful()
        ->assertSee('&lt;script&gt;', false)
        ->assertDontSee('<script>alert(1)</script>', false);

    Project::factory()->create([
        'slug' => 'rich-html-project',
        'title_en' => 'Rich HTML Project',
        'description_en' => '<h2>Sección</h2><p style="text-align: justify"><strong>Hola</strong> mundo</p><ul><li><p>Uno</p></li></ul>',
        'is_visible' => true,
    ]);

    $this->get('/projects/rich-html-project?lang=en')
        ->assertSuccessful()
        ->assertSee('<h2>Sección</h2>', false)
        ->assertSee('<ul>', false)
        ->assertSee('text-align: justify', false);
});

it('generates unique slugs automatically and rejects duplicate explicit slugs', function (): void {
    ($this->withToken)()->postJson(PORTFOLIO_API_TEST_URI.'/projects', ['title_en' => 'Duplicate Name'])->assertCreated();
    ($this->withToken)()->postJson(PORTFOLIO_API_TEST_URI.'/projects', ['title_en' => 'Duplicate Name'])->assertCreated();

    expect(Project::where('slug', 'like', 'duplicate-name%')->count())->toBe(2);
    expect(Project::where('slug', 'duplicate-name-2')->exists())->toBeTrue();

    ($this->withToken)()->postJson(PORTFOLIO_API_TEST_URI.'/projects', [
        'title_en' => 'Other Title',
        'slug' => 'duplicate-name',
    ])->assertUnprocessable()->assertJsonValidationErrors(['slug']);
});

it('updates only provided fields and leaves others intact', function (): void {
    $project = Project::factory()->create([
        'slug' => 'partial-update-project',
        'title_en' => 'Original Title',
        'title_es' => 'Título Original',
        'excerpt_en' => 'Original excerpt',
        'is_featured' => true,
        'is_visible' => true,
    ]);

    ($this->withToken)()->patchJson(PORTFOLIO_API_TEST_URI.'/projects/'.$project->slug, [
        'excerpt_es' => 'Nuevo resumen',
    ])->assertSuccessful()
        ->assertJsonPath('data.title_en', 'Original Title')
        ->assertJsonPath('data.title_es', 'Título Original')
        ->assertJsonPath('data.excerpt_en', 'Original excerpt')
        ->assertJsonPath('data.excerpt_es', 'Nuevo resumen')
        ->assertJsonPath('data.is_featured', true)
        ->assertJsonPath('data.is_visible', true);
});

it('lists projects including drafts with search and shows drafts via api', function (): void {
    Project::factory()->create(['title_en' => 'Alpha System', 'slug' => 'alpha-system', 'is_visible' => true]);
    Project::factory()->create(['title_en' => 'Beta Draft', 'slug' => 'beta-draft', 'is_visible' => false]);

    ($this->withToken)()->getJson(PORTFOLIO_API_TEST_URI.'/projects')
        ->assertSuccessful()
        ->assertJsonCount(2, 'data');

    ($this->withToken)()->getJson(PORTFOLIO_API_TEST_URI.'/projects?q=beta')
        ->assertSuccessful()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.slug', 'beta-draft');

    ($this->withToken)()->getJson(PORTFOLIO_API_TEST_URI.'/projects/beta-draft')
        ->assertSuccessful()
        ->assertJsonPath('data.is_visible', false);
});

it('uploads media with cover 16:9 crop and webp conversion', function (): void {
    Storage::fake('public');

    $response = ($this->withToken)()->postJson(PORTFOLIO_API_TEST_URI.'/media', [
        'file' => UploadedFile::fake()->image('screenshot.png', 2000, 1000),
        'alt_es' => 'Panel principal',
        'alt_en' => 'Main dashboard',
        'preset' => 'cover',
    ]);

    $response->assertCreated()
        ->assertJsonPath('data.mime_type', 'image/webp')
        ->assertJsonPath('data.extension', 'webp')
        ->assertJsonPath('data.width', 1600)
        ->assertJsonPath('data.height', 900)
        ->assertJsonPath('data.alt_es', 'Panel principal')
        ->assertJsonPath('data.alt_en', 'Main dashboard')
        ->assertJsonPath('data.collection', 'projects');

    $media = Media::findOrFail($response->json('data.id'));
    expect(Storage::disk('public')->exists($media->path))->toBeTrue();
    expect($response->json('data.relative_url'))->toBe('storage/'.$media->path);
});

it('uploads media without crop when preset is free', function (): void {
    Storage::fake('public');

    ($this->withToken)()->postJson(PORTFOLIO_API_TEST_URI.'/media', [
        'file' => UploadedFile::fake()->image('tall.png', 1200, 1600),
        'preset' => 'free',
        'max_width' => 800,
        'convert_webp' => false,
    ])->assertCreated()
        ->assertJsonPath('data.width', 800)
        ->assertJsonPath('data.height', 1067)
        ->assertJsonPath('data.mime_type', 'image/png');
});

it('rejects non-image payloads on media upload with 422 and cleans up failed files', function (): void {
    Storage::fake('public');

    ($this->withToken)()->postJson(PORTFOLIO_API_TEST_URI.'/media', [
        'file' => UploadedFile::fake()->create('not-image.jpg', 100, 'text/plain'),
    ])->assertUnprocessable()->assertJsonValidationErrors(['file']);

    expect(Media::count())->toBe(0);
    expect(Storage::disk('public')->allFiles('media'))->toBe([]);
});

it('sets cover from cover_media_id and syncs gallery order captions and alt text', function (): void {
    Storage::fake('public');
    $cover = Media::factory()->create(['disk' => 'public', 'path' => 'media/cover.webp']);
    $img1 = Media::factory()->create(['disk' => 'public', 'path' => 'media/one.webp']);
    $img2 = Media::factory()->create(['disk' => 'public', 'path' => 'media/two.webp']);

    $create = ($this->withToken)()->postJson(PORTFOLIO_API_TEST_URI.'/projects', [
        'title_en' => 'Gallery Project',
        'cover_media_id' => $cover->id,
        'gallery' => [
            ['media_id' => $img2->id, 'caption_es' => 'Vista 2', 'caption_en' => 'View 2', 'alt_es' => 'Alt 2 ES', 'alt_en' => 'Alt 2 EN'],
            ['media_id' => $img1->id, 'caption_es' => 'Vista 1', 'caption_en' => 'View 1'],
        ],
    ])->assertCreated();

    $slug = $create->json('data.slug');
    expect($create->json('data.image_url'))->toBe('storage/media/cover.webp');
    expect($create->json('data.gallery.0.media_id'))->toBe($img2->id);
    expect($create->json('data.gallery.0.sort_order'))->toBe(1);
    expect($create->json('data.gallery.1.media_id'))->toBe($img1->id);
    expect(Media::findOrFail($img2->id)->alt_en)->toBe('Alt 2 EN');

    // Replace gallery on PATCH
    ($this->withToken)()->patchJson(PORTFOLIO_API_TEST_URI.'/projects/'.$slug, [
        'gallery' => [
            ['media_id' => $img1->id, 'caption_es' => 'Única', 'caption_en' => 'Only one'],
        ],
    ])->assertSuccessful()
        ->assertJsonCount(1, 'data.gallery')
        ->assertJsonPath('data.gallery.0.media_id', $img1->id)
        ->assertJsonPath('data.gallery.0.caption_es', 'Única');

    // Clearing cover with cover_media_id null
    ($this->withToken)()->patchJson(PORTFOLIO_API_TEST_URI.'/projects/'.$slug, [
        'cover_media_id' => null,
    ])->assertSuccessful()
        ->assertJsonPath('data.image_url', null);
});

it('rejects duplicate media_ids in gallery validation', function (): void {
    $img = Media::factory()->create();

    ($this->withToken)()->postJson(PORTFOLIO_API_TEST_URI.'/projects', [
        'title_en' => 'Dup Gallery',
        'gallery' => [
            ['media_id' => $img->id],
            ['media_id' => $img->id],
        ],
    ])->assertUnprocessable()->assertJsonValidationErrors(['gallery.1.media_id']);
});

it('updates and safely deletes unused media only when not referenced', function (): void {
    Storage::fake('public');
    $used = Media::factory()->create();
    $unused = Media::factory()->create();
    $cover = Media::factory()->create(['disk' => 'public', 'path' => 'media/cover-unused-check.webp']);

    Project::factory()->create(['image_url' => 'storage/media/'.$cover->path]);

    ($this->withToken)()->patchJson(PORTFOLIO_API_TEST_URI.'/media/'.$used->id, [
        'alt_es' => 'Nuevo alt ES',
        'alt_en' => 'New alt EN',
    ])->assertSuccessful()
        ->assertJsonPath('data.alt_es', 'Nuevo alt ES');

    Storage::fake('public');
    $project = Project::factory()->create();
    $project->galleryImages()->create(['media_id' => $used->id, 'sort_order' => 1]);

    ($this->withToken)()->deleteJson(PORTFOLIO_API_TEST_URI.'/media/'.$used->id)
        ->assertStatus(409);

    ($this->withToken)()->deleteJson(PORTFOLIO_API_TEST_URI.'/media/'.$cover->id)
        ->assertStatus(409);

    ($this->withToken)()->deleteJson(PORTFOLIO_API_TEST_URI.'/media/'.$unused->id)
        ->assertSuccessful();

    expect(Media::find($unused->id))->toBeNull();
});

it('manages skills list and creation without showing them on home by default', function (): void {
    Skill::factory()->create(['name_en' => 'Existing Skill']);

    ($this->withToken)()->getJson(PORTFOLIO_API_TEST_URI.'/skills')
        ->assertSuccessful()
        ->assertJsonCount(1, 'data');

    ($this->withToken)()->postJson(PORTFOLIO_API_TEST_URI.'/skills', [
        'name_en' => 'Docker Swarm',
    ])->assertCreated()
        ->assertJsonPath('data.name_es', 'Docker Swarm')
        ->assertJsonPath('data.is_visible', false)
        ->assertJsonPath('data.level', 3);

    ($this->withToken)()->postJson(PORTFOLIO_API_TEST_URI.'/skills', [
        'name_en' => 'docker swarm',
    ])->assertUnprocessable()->assertJsonValidationErrors(['name_en']);
});

it('falls back title_es to title_en when explicitly nulled on update', function (): void {
    Project::factory()->create([
        'slug' => 'accent-project',
        'title_en' => 'Diseño Técnico Avanzado',
        'title_es' => 'Título Antiguo',
    ]);

    ($this->withToken)()->patchJson(PORTFOLIO_API_TEST_URI.'/projects/accent-project', [
        'title_es' => null,
    ])->assertSuccessful()
        ->assertJsonPath('data.title_es', 'Diseño Técnico Avanzado');

    ($this->withToken)()->patchJson(PORTFOLIO_API_TEST_URI.'/projects/accent-project', [
        'title_es' => '',
    ])->assertSuccessful()
        ->assertJsonPath('data.title_es', 'Diseño Técnico Avanzado');
});

it('limits gallery to at most 12 images', function (): void {
    $gallery = [];
    for ($i = 0; $i < 13; $i++) {
        $media = Media::factory()->create();
        $gallery[] = ['media_id' => $media->id];
    }

    ($this->withToken)()->postJson(PORTFOLIO_API_TEST_URI.'/projects', [
        'title_en' => 'Too Many Images',
        'gallery' => $gallery,
    ])->assertUnprocessable()->assertJsonValidationErrors(['gallery']);
});

it('prioritizes cover_media_id over image_url in the same request', function (): void {
    $cover = Media::factory()->create(['disk' => 'public', 'path' => 'media/priority-cover.webp']);

    ($this->withToken)()->postJson(PORTFOLIO_API_TEST_URI.'/projects', [
        'title_en' => 'Cover Priority Project',
        'image_url' => 'images/projects/ignored.jpg',
        'cover_media_id' => $cover->id,
    ])->assertCreated()
        ->assertJsonPath('data.image_url', 'storage/media/priority-cover.webp');
});
