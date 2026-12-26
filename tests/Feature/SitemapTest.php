<?php

use App\Models\Post;
use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

it('returns an xml sitemap with visible projects and published posts only', function (): void {
    Project::factory()->create([
        'slug' => 'visible-project',
        'is_visible' => true,
    ]);
    Project::factory()->create([
        'slug' => 'hidden-project',
        'is_visible' => false,
    ]);

    Post::factory()->create([
        'slug' => 'published-post',
        'is_published' => true,
        'published_at' => now()->subDay(),
    ]);
    Post::factory()->create([
        'slug' => 'draft-post',
        'is_published' => false,
        'published_at' => null,
    ]);
    Post::factory()->create([
        'slug' => 'future-post',
        'is_published' => true,
        'published_at' => now()->addDay(),
    ]);

    $response = $this->get('/sitemap.xml');

    $response->assertOk();
    expect($response->headers->get('Content-Type'))->toContain('application/xml');

    $content = $response->getContent();
    expect(simplexml_load_string($content))->not->toBeFalse()
        ->and($content)->toStartWith('<?xml version="1.0" encoding="UTF-8"?>')
        ->and($content)->toContain(url('/projects/visible-project'))
        ->and($content)->not->toContain(url('/projects/hidden-project'))
        ->and($content)->toContain(url('/blog/published-post'))
        ->and($content)->not->toContain(url('/blog/draft-post'))
        ->and($content)->not->toContain(url('/blog/future-post'));
});

it('returns 200 instead of failing when projects or posts have null timestamps', function (): void {
    $project = Project::factory()->create([
        'slug' => 'project-with-null-timestamps',
        'is_visible' => true,
    ]);

    $post = Post::factory()->create([
        'slug' => 'post-with-null-timestamps',
        'is_published' => true,
        'published_at' => now()->subDay(),
    ]);

    DB::table('projects')->where('id', $project->id)->update([
        'updated_at' => null,
        'created_at' => null,
    ]);
    DB::table('posts')->where('id', $post->id)->update([
        'updated_at' => null,
        'created_at' => null,
    ]);

    $response = $this->get('/sitemap.xml');

    $response->assertOk();

    $xml = simplexml_load_string($response->getContent());
    expect($xml)->not->toBeFalse();

    $content = $response->getContent();
    expect($content)->toContain(url('/projects/project-with-null-timestamps'))
        ->and($content)->toContain(url('/blog/post-with-null-timestamps'))
        ->and(substr_count($content, '<lastmod>'))->toBeGreaterThanOrEqual(2);
});
