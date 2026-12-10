# Work Tree: GET /api/tags/{tag}/count Endpoint

## Branch 1: Route Model Binding by Tag Name

### Task 1.1: Add getRouteKeyName() to Tag model
- **Files to change**: `app/Tag.php`
- **Change**: Add method to Tag class:
  ```php
  public function getRouteKeyName(): string
  {
      return 'name';
  }
  ```
- **Verification test**: `it_returns_404_when_counting_nonexistent_tag`
  - This test passes only if implicit model binding by tag name is working
  - When a non-existent tag name is used in the route, Laravel's model binding throws ModelNotFoundException, which is converted to a 404 response

**Branch 1 complete when**: `vendor/bin/phpunit tests/Feature/Api/TagTest.php::TagTest::it_returns_404_when_counting_nonexistent_tag` passes

---

## Branch 2: Count Controller Action

**Prerequisite**: Branch 1 must be complete (route model binding by name working)

### Task 2.1: Add count() method to TagController
- **Files to change**: `app/Http/Controllers/Api/TagController.php`
- **Change**: Add method to TagController class:
  ```php
  public function count(Tag $tag): \Illuminate\Http\JsonResponse
  {
      return $this->respond(['count' => $tag->articles()->count()]);
  }
  ```
- **Context**: The Tag instance is provided by Laravel's implicit model binding (enabled in Branch 1). The method uses the `articles()` relationship to count articles and returns the response via the inherited `respond()` method from ApiController.

### Task 2.2: Register the route
- **Files to change**: `routes/api.php`
- **Change**: Add route registration in the tag routes section:
  ```php
  Route::get('tags/{tag}/count', 'TagController@count');
  ```
- **Placement note**: Place this route immediately after the existing tag routes to maintain consistency with the route grouping

### Task 2.3: Add integration test for valid tag count
- **Files to change**: `tests/Feature/Api/TagTest.php`
- **Change**: Add test method:
  ```php
  public function it_returns_the_article_count_for_a_tag()
  {
      // Create a tag and articles
      $tag = factory(Tag::class)->create(['name' => 'php']);
      $articles = factory(Article::class, 3)->create();
      
      // Attach articles to the tag
      $tag->articles()->attach($articles->pluck('id'));
      
      // Make request and assert
      $response = $this->get('/api/tags/php/count');
      $response->assertStatus(200)
               ->assertJson(['count' => 3]);
  }
  ```
- **Verification**: This test verifies that the count endpoint returns the correct count for a valid tag

**Branch 2 complete when**: `vendor/bin/phpunit tests/Feature/Api/TagTest.php::TagTest::it_returns_the_article_count_for_a_tag` passes

---

## Branch 3: Comprehensive Feature Tests

**Prerequisite**: Branch 2 must be complete (count action working)

### Task 3.1: Add test for valid tag with articles
- **Files to change**: `tests/Feature/Api/TagTest.php`
- **Change**: Add test method:
  ```php
  /** @test */
  public function test_count_returns_article_count_for_valid_tag(): void
  {
      // Create a tag and articles
      $tag = factory(Tag::class)->create(['name' => 'javascript']);
      $articles = factory(Article::class, 5)->create();
      
      // Attach articles to the tag
      $tag->articles()->attach($articles->pluck('id'));
      
      // Make request and assert
      $response = $this->get('/api/tags/javascript/count');
      $response->assertStatus(200)
               ->assertJson(['count' => 5]);
  }
  ```
- **Purpose**: Comprehensive test ensuring the endpoint returns correct count for valid tags

### Task 3.2: Add test for non-existent tag
- **Files to change**: `tests/Feature/Api/TagTest.php`
- **Change**: Add test method:
  ```php
  /** @test */
  public function test_count_returns_404_for_nonexistent_tag(): void
  {
      // Make request with non-existent tag name
      $response = $this->get('/api/tags/nonexistent/count');
      
      // Assert 404 response
      $response->assertStatus(404);
  }
  ```
- **Purpose**: Verify the endpoint properly handles non-existent tags via implicit model binding

**Branch 3 complete when**: `vendor/bin/phpunit tests/Feature/Api/TagTest.php` passes (all tests including both new tests and existing tests)

---

## Dependency Chain

```
Branch 1 (Model Binding)
    ↓ (enables)
Branch 2 (Controller + Route)
    ↓ (enables)
Branch 3 (Tests)
```

Each branch must be implemented in order. The verification test for each branch confirms that slice works before moving to the next branch.
