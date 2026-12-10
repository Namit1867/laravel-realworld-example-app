# Implementation Plan: GET /api/tags/{tag}/count Endpoint

## Slice 1: Route Model Binding by Tag Name

Enable the tag route parameter `{tag}` to resolve by tag name instead of ID, so implicit model binding returns 404 for non-existent tags.

### Files to Change

1. **app/Tag.php** - Add `getRouteKeyName()` method to the Tag model

### Implementation Steps

1. Open `app/Tag.php`
2. Add the method `getRouteKeyName()` to the Tag class:
   ```php
   public function getRouteKeyName(): string
   {
       return 'name';
   }
   ```
3. This tells Laravel to bind the `{tag}` route parameter by the `name` column instead of the default `id`

### Tests to Add

None for this slice—route model binding is verified indirectly by Slice 2 and 3 tests. When a 404 test passes, it proves that implicit model binding by name is working.

### Command to Verify This Slice Works

This slice is verified by the test in Slice 2. Run:
```bash
vendor/bin/phpunit tests/Feature/Api/TagTest.php::TagTest::it_returns_404_when_counting_nonexistent_tag
```

If the test passes, implicit model binding by tag name is working correctly.

---

## Slice 2: Count Controller Action

Add a public endpoint that returns the count of articles for a valid tag.

### Files to Change

1. **app/Http/Controllers/Api/TagController.php** - Add `count()` method
2. **routes/api.php** - Register the new route

### Implementation Steps

1. Open `app/Http/Controllers/Api/TagController.php`
2. Add the `count()` method to the TagController class:
   ```php
   public function count(Tag $tag): \Illuminate\Http\JsonResponse
   {
       return $this->respond(['count' => $tag->articles()->count()]);
   }
   ```
   This method receives the Tag instance via implicit model binding (now by name, from Slice 1), counts its articles using the relationship, and returns a simple JSON response.

3. Open `routes/api.php`
4. Find the section with tag routes (likely near `Route::get('tags', 'TagController@index')`)
5. Add this route registration:
   ```php
   Route::get('tags/{tag}/count', 'TagController@count');
   ```
   This route must be registered after any broader catch-all routes to avoid conflicts. Place it immediately after the `index()` route or in a custom routes group.

### Tests to Add

Add a test method to `tests/Feature/Api/TagTest.php` to verify the endpoint returns the correct count for a valid tag:

**Method name**: `it_returns_the_article_count_for_a_tag`

**Test setup**:
- Create a tag with a known name (e.g., 'php')
- Create 3 articles and assign the tag to each
- Make a GET request to `/api/tags/php/count`
- Assert the response status is 200
- Assert the response body contains `{"count": 3}`

### Command to Verify This Slice Works

Run the test for this slice:
```bash
vendor/bin/phpunit tests/Feature/Api/TagTest.php::TagTest::it_returns_the_article_count_for_a_tag
```

If the test passes, the count action is working correctly.

---

## Slice 3: Feature Test for Count Endpoint

Add comprehensive feature tests covering success and error cases.

### Files to Change

1. **tests/Feature/Api/TagTest.php** - Add two test methods

### Implementation Steps

1. Open `tests/Feature/Api/TagTest.php`
2. Add the `test_count_returns_article_count_for_valid_tag()` method:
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
   This test verifies the endpoint returns the correct count for a valid tag.

3. Add the `test_count_returns_404_for_nonexistent_tag()` method:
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
   This test verifies the endpoint returns 404 when the tag does not exist.

### Tests to Add

Two new test methods are added to `tests/Feature/Api/TagTest.php`:
- `test_count_returns_article_count_for_valid_tag` - Success case
- `test_count_returns_404_for_nonexistent_tag` - Error case (implicit model binding 404)

### Command to Verify This Slice Works

Run all tests for this endpoint:
```bash
vendor/bin/phpunit tests/Feature/Api/TagTest.php
```

If all tests pass (both new and existing), the full feature is complete and working correctly.

---

## Integration Notes

- Slices must be implemented in order: Slice 1 enables model binding, Slice 2 uses that binding, Slice 3 tests both.
- After each slice, run the verification command to confirm it works independently.
- Once all slices are implemented, run the full test suite to ensure no regressions.
