<?php

namespace Tests\Feature\Api;

use Tests\TestCase;
use Illuminate\Foundation\Testing\DatabaseMigrations;

class TagTest extends TestCase
{
    use DatabaseMigrations;

    /** @test */
    public function it_returns_an_array_of_tags()
    {
        $tags = factory(\App\Tag::class)->times(5)->create();

        $response = $this->getJson('/api/tags');

        $response->assertStatus(200)
            ->assertJson([
                'tags' => $tags->pluck('name')->toArray()
            ]);
    }

    /** @test */
    public function it_returns_an_empty_array_of_tags_when_there_are_none_in_database()
    {
        $response = $this->getJson('/api/tags');

        $response->assertStatus(200)
            ->assertJson([
                'tags' => []
            ]);

        $this->assertEmpty($response->json()['tags'], 'Expected empty tags array');
    }

    /** @test */
    public function it_returns_404_when_counting_nonexistent_tag()
    {
        $response = $this->getJson('/api/tags/nonexistent/count');

        $response->assertStatus(404);
    }

    /** @test */
    public function it_returns_the_article_count_for_a_tag()
    {
        // Create a tag and articles
        $tag = factory(\App\Tag::class)->create(['name' => 'php']);
        $articles = factory(\App\Article::class, 3)->create();
        
        // Attach articles to the tag
        $tag->articles()->attach($articles->pluck('id'));
        
        // Make request and assert
        $response = $this->getJson('/api/tags/php/count');
        $response->assertStatus(200)
                 ->assertJson(['count' => 3]);
    }

    /** @test */
    public function test_count_returns_article_count_for_valid_tag(): void
    {
        // Create a tag and articles
        $tag = factory(\App\Tag::class)->create(['name' => 'javascript']);
        $articles = factory(\App\Article::class, 5)->create();
        
        // Attach articles to the tag
        $tag->articles()->attach($articles->pluck('id'));
        
        // Make request and assert
        $response = $this->getJson('/api/tags/javascript/count');
        $response->assertStatus(200)
                 ->assertJson(['count' => 5]);
    }

    /** @test */
    public function test_count_returns_404_for_nonexistent_tag(): void
    {
        // Make request with non-existent tag name
        $response = $this->getJson('/api/tags/nonexistent/count');
        
        // Assert 404 response
        $response->assertStatus(404);
    }
}
