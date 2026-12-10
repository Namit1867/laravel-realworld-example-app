# Structure: GET /api/tags/{tag}/count Endpoint

## Slice 1: Route Model Binding by Tag Name

Enable the tag route parameter `{tag}` to resolve by tag name instead of ID.

```php
class Tag extends Model
{
    public function getRouteKeyName(): string;
}
```

Test: `it_returns_404_when_counting_nonexistent_tag`

---

## Slice 2: Count Controller Action

Add a public endpoint that returns the count of articles for a valid tag.

```php
class TagController extends ApiController
{
    public function count(Tag $tag): \Illuminate\Http\JsonResponse;
}
```

```php
// routes/api.php
Route::get('tags/{tag}/count', 'TagController@count');
```

Test: `it_returns_the_article_count_for_a_tag`

---

## Slice 3: Feature Test for Count Endpoint

Add comprehensive feature tests covering success and error cases.

```php
class TagTest extends TestCase
{
    /** @test */
    public function test_count_returns_article_count_for_valid_tag(): void;
    
    /** @test */
    public function test_count_returns_404_for_nonexistent_tag(): void;
}
```

Test: `test_count_returns_article_count_for_valid_tag`
