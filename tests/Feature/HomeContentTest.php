<?php

use App\Models\Profile;
use App\Models\Skill;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('home displays updated Spanish copy and location', function (): void {
    $this->seed();

    $response = $this->get('/?lang=es');
    $response->assertOk();

    expect(Profile::first()->location)->toBe('Quintana Roo, México')
        ->and(Skill::where('is_visible', true)->count())->toBe(23);

    $response->assertSee('Andrés Pinto')
        ->assertDontSee('Adrián Pinto Cámara')
        ->assertSee('Quintana Roo, México')
        ->assertSee('Construyendo soluciones web a medida desde 2008')
        ->assertSee('Una selección de mis mejores proyectos')
        ->assertSee('afilado durante más de 17 años de despliegues en producción')
        ->assertSee('Convirtamos tu idea en una solución lista para producción')
        ->assertSee('>23<', false)
        ->assertDontSee('Chetumal')
        ->assertDontSee('en los sectores gubernamental y empresarial')
        ->assertDontSee('Mi arsenal')
        ->assertDontSee('Sin burocracia');
});

test('home displays updated English copy and location', function (): void {
    $this->seed();

    $response = $this->get('/?lang=en');
    $response->assertOk();

    $response->assertSee('Quintana Roo, México')
        ->assertSee('Building custom web solutions since 2008')
        ->assertSee('A selection of my best projects')
        ->assertSee('sharpened over 17+ years of production deployments')
        ->assertSee("Let's turn your idea into production-ready solution")
        ->assertDontSee('Chetumal')
        ->assertDontSee('across government and enterprise')
        ->assertDontSee('My arsenal')
        ->assertDontSee('No bureaucracy');
});

test('profile location data migration updates legacy Chetumal value', function (): void {
    $profile = Profile::factory()->create(['location' => 'Chetumal, Quintana Roo, México']);

    $migration = require database_path('migrations/2026_12_28_145728_update_profile_location_to_quintana_roo.php');

    $migration->up();
    expect($profile->fresh()->location)->toBe('Quintana Roo, México');

    $migration->down();
    expect($profile->fresh()->location)->toBe('Chetumal, Quintana Roo, México');
});

test('profile full name data migration normalizes legacy long name', function (): void {
    $profile = Profile::factory()->create(['full_name' => 'Andrés Adrián Pinto Cámara']);

    $migration = require database_path('migrations/2026_12_28_150556_normalize_profile_full_name.php');

    $migration->up();
    expect($profile->fresh()->full_name)->toBe('Andrés Pinto');

    $migration->down();
    expect($profile->fresh()->full_name)->toBe('Andrés Adrián Pinto Cámara');
});
