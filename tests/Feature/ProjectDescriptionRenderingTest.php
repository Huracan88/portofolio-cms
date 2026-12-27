<?php

use App\Filament\Resources\ProjectResource\Pages\EditProject;
use App\Models\Post;
use App\Models\Project;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Cache::flush();
    $this->seed(RoleAndPermissionSeeder::class);
    app()[PermissionRegistrar::class]->forgetCachedPermissions();

    $this->admin = User::factory()->create();
    $this->admin->assignRole('admin', 'super_admin');
    app()[PermissionRegistrar::class]->forgetCachedPermissions();
});

it('renders html descriptions on the public project page in spanish and english', function (): void {
    $project = Project::factory()->create([
        'title_es' => 'Proyecto HTML',
        'title_en' => 'HTML Project',
        'slug' => 'proyecto-html',
        'excerpt_es' => null,
        'excerpt_en' => null,
        'description_es' => '<h2>Características</h2><ul><li><p>Primera característica ES</p></li></ul><p style="text-align: justify">Párrafo en español</p>',
        'description_en' => '<h2>Features</h2><ul><li><p>First feature EN</p></li></ul><p>Paragraph in English</p>',
        'is_visible' => true,
    ]);

    $this->get("/projects/{$project->slug}?lang=es")
        ->assertOk()
        ->assertSee('prose-project', false)
        ->assertSee('<h2>Características</h2>', false)
        ->assertSee('<ul>', false)
        ->assertSee('Primera característica ES', false)
        ->assertSee('<meta name="description" content="Características Primera característica ES Párrafo en español">', false);

    $this->get("/projects/{$project->slug}?lang=en")
        ->assertOk()
        ->assertSee('prose-project', false)
        ->assertSee('<h2>Features</h2>', false)
        ->assertSee('<ul>', false)
        ->assertSee('First feature EN', false)
        ->assertSee('<meta name="description" content="Features First feature EN Paragraph in English">', false);
});

it('renders legacy plain text descriptions as formatted html on the public page without mutating storage', function (): void {
    $legacy = "Intro del proyecto.\n\nFuncionalidades:\n- Uno\n- Dos";

    $project = Project::factory()->create([
        'title_es' => 'Proyecto Legacy',
        'title_en' => 'Legacy Project',
        'slug' => 'proyecto-legacy',
        'description_es' => $legacy,
        'description_en' => $legacy,
        'is_visible' => true,
    ]);

    $this->get("/projects/{$project->slug}?lang=es")
        ->assertOk()
        ->assertSee('<h2>Funcionalidades:</h2>', false)
        ->assertSee('<li>', false)
        ->assertSee('<li><p>Uno</p></li>', false)
        ->assertSee('<li><p>Dos</p></li>', false);

    expect($project->refresh()->description_es)->toBe($legacy);
});

it('sanitizes script tags from blog post bodies on the public page', function (): void {
    $post = Post::factory()->create([
        'title_es' => 'Post Seguro',
        'title_en' => 'Safe Post',
        'slug' => 'post-seguro',
        'body_es' => '<p>Texto</p><script>alert(1)</script>',
        'body_en' => '<p>Text EN</p><script>alert(1)</script>',
        'is_published' => true,
        'published_at' => now()->subDay(),
    ]);

    $this->get(route('blog.show', $post).'?lang=es')
        ->assertOk()
        ->assertSee('<p>Texto</p>', false)
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertDontSee('alert(1)', false);

    $this->get(route('blog.show', $post).'?lang=en')
        ->assertOk()
        ->assertSee('<p>Text EN</p>', false)
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertDontSee('alert(1)', false);
});

it('does not flatten legacy plain text descriptions when saving from filament edit project', function (): void {
    $descriptionEs = implode("\n", [
        'Plataforma de administración fiscal desarrollada para entidades estatales.',
        '',
        'Funcionalidades principales:',
        '- Declaraciones en línea con validación fiscal',
        '- Motor de cálculo de impuestos y recargos',
        '- Integración con el portal de pagos bancarios',
        '',
        'Mi contribución:',
        'Diseñé la arquitectura backend en Laravel y coordiné la migración de datos legacy.',
    ]);

    $descriptionEn = implode("\n", [
        'Tax administration platform developed for state entities.',
        '',
        'Main features:',
        '- Online tax returns with fiscal validation',
        '- Tax and penalty calculation engine',
        '- Integration with the banking payment gateway',
        '',
        'My contribution:',
        'Designed the backend architecture in Laravel and led the legacy data migration.',
    ]);

    $project = Project::factory()->create([
        'title_es' => 'Administración Fiscal',
        'title_en' => 'Tax Administration',
        'slug' => 'administracion-fiscal-filament',
        'description_es' => $descriptionEs,
        'description_en' => $descriptionEn,
        'is_visible' => true,
    ]);

    $component = Livewire::actingAs($this->admin)
        ->test(EditProject::class, ['record' => $project->getRouteKey()]);

    $stateEs = $component->get('data.description_es');
    expect($stateEs)->toBeArray();
    $blockTypes = array_column($stateEs['content'] ?? [], 'type');
    expect($blockTypes)->toContain('heading', 'bulletList', 'paragraph')
        ->and(substr_count(json_encode($blockTypes), 'paragraph'))->toBeGreaterThan(1);

    $component->call('save')->assertHasNoFormErrors();

    $saved = $project->refresh();
    expect($saved->description_es)->toContain('<h2')
        ->and($saved->description_es)->toContain('<ul')
        ->and($saved->description_es)->toContain('<li')
        ->and(substr_count($saved->description_es, '<h2'))->toBe(2);

    $normalize = static function (string $text): string {
        $lines = preg_split('/\R/u', $text) ?: [];
        $cleaned = array_map(
            static fn (string $line): string => preg_replace('/^\s*-\s+/u', '', trim($line)) ?? '',
            $lines,
        );

        return trim(preg_replace('/\s+/u', ' ', implode(' ', $cleaned)) ?? '');
    };

    $extractPlain = static function (string $html) use ($normalize): string {
        $spaced = preg_replace('/<\/[^>]+>/', ' ', $html) ?? $html;
        $decoded = html_entity_decode(strip_tags($spaced), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return $normalize($decoded);
    };

    expect($extractPlain($saved->description_es))->toBe($normalize($descriptionEs))
        ->and($extractPlain($saved->description_en))->toBe($normalize($descriptionEn));
});
