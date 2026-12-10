<?php

namespace Tests\Feature\Api;

use Tests\TestCase;
use Illuminate\Foundation\Testing\DatabaseMigrations;

class ProfileTest extends TestCase
{
    use DatabaseMigrations;

    /** @test */
    public function it_returns_a_valid_profile()
    {
        $response = $this->getJson("/api/profiles/{$this->user->username}");

        $response->assertStatus(200)
            ->assertJson([
                'profile' => [
                    'username' => $this->user->username,
                    'bio' => $this->user->bio,
                    'image' => $this->user->image,
                    'following' => false,
                ]
            ]);
    }

    /** @test */
    public function it_returns_a_not_found_error_on_invalid_profile()
    {
        $response = $this->getJson('/api/profiles/somerandomusername');

        $response->assertStatus(404);
    }

    /** @test */
    public function it_returns_the_profile_following_property_accordingly_when_followed_and_unfollowed()
    {
        $response = $this->postJson("/api/profiles/{$this->user->username}/follow", [], $this->headers);

        $response->assertStatus(200)
            ->assertJson([
                'profile' => [
                    'username' => $this->user->username,
                    'bio' => $this->user->bio,
                    'image' => $this->user->image,
                    'following' => true,
                ]
            ]);

        $this->assertTrue($this->loggedInUser->isFollowing($this->user), 'Failed to follow user');

        $response = $this->deleteJson("/api/profiles/{$this->user->username}/follow", [], $this->headers);

        $response->assertStatus(200)
            ->assertJson([
                'profile' => [
                    'username' => $this->user->username,
                    'bio' => $this->user->bio,
                    'image' => $this->user->image,
                    'following' => false,
                ]
            ]);

        $this->assertFalse($this->loggedInUser->isFollowing($this->user), 'Failed to unfollow user');
    }

    /** @test */
    public function it_returns_a_not_found_error_when_trying_to_follow_and_unfollow_an_invalid_user()
    {
        $response = $this->postJson("/api/profiles/somerandomusername/follow", [], $this->headers);

        $response->assertStatus(404);

        $response = $this->deleteJson("/api/profiles/somerandomusername/follow", [], $this->headers);

        $response->assertStatus(404);
    }

    /** @test */
    public function it_returns_an_unauthorized_error_when_trying_to_follow_or_unfollow_without_logging_in()
    {
        $response = $this->postJson("/api/profiles/{$this->user->username}/follow");

        $response->assertStatus(401);

        $response = $this->deleteJson("/api/profiles/{$this->user->username}/follow");

        $response->assertStatus(401);
    }

    /** @test */
    public function test_stats_endpoint_returns_200_with_profile_wrapper()
    {
        $response = $this->getJson("/api/profiles/{$this->user->username}/stats");

        $response->assertStatus(200)
            ->assertJson([
                'profile' => [
                    'username' => $this->user->username,
                ]
            ]);
    }

    /** @test */
    public function test_stats_returns_correct_article_count()
    {
        $articles = factory(\App\Article::class)->times(3)->create(['user_id' => $this->user->id]);

        $response = $this->getJson("/api/profiles/{$this->user->username}/stats");

        $response->assertStatus(200)
            ->assertJson([
                'profile' => [
                    'articles_count' => 3,
                ]
            ]);
    }

    /** @test */
    public function test_stats_returns_correct_follower_count()
    {
        $followers = factory(\App\User::class)->times(5)->create();

        foreach ($followers as $follower) {
            $follower->follow($this->user);
        }

        $response = $this->getJson("/api/profiles/{$this->user->username}/stats");

        $response->assertStatus(200)
            ->assertJson([
                'profile' => [
                    'followers_count' => 5,
                ]
            ]);
    }

    /** @test */
    public function test_stats_returns_zero_counts_for_new_user()
    {
        $newUser = factory(\App\User::class)->create();

        $response = $this->getJson("/api/profiles/{$newUser->username}/stats");

        $response->assertStatus(200)
            ->assertJson([
                'profile' => [
                    'articles_count' => 0,
                    'followers_count' => 0,
                ]
            ]);
    }

    /** @test */
    public function test_stats_returns_404_for_nonexistent_user()
    {
        $response = $this->getJson('/api/profiles/nonexistent_username_xyz/stats');

        $response->assertStatus(404);
    }

    /** @test */
    public function test_stats_works_with_and_without_authentication()
    {
        $articles = factory(\App\Article::class)->times(2)->create(['user_id' => $this->user->id]);
        $followers = factory(\App\User::class)->times(3)->create();

        foreach ($followers as $follower) {
            $follower->follow($this->user);
        }

        // Test without authentication
        $response = $this->getJson("/api/profiles/{$this->user->username}/stats");

        $response->assertStatus(200)
            ->assertJson([
                'profile' => [
                    'articles_count' => 2,
                    'followers_count' => 3,
                ]
            ]);

        // Test with authentication
        $response = $this->getJson("/api/profiles/{$this->user->username}/stats", $this->headers);

        $response->assertStatus(200)
            ->assertJson([
                'profile' => [
                    'articles_count' => 2,
                    'followers_count' => 3,
                ]
            ]);
    }
}
