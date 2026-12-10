# Structure: GET /api/tags/{tag}/count Endpoint

## Slice 1: Route Model Binding by Tag Name

Enable the tag route parameter `{tag}` to resolve by tag name instead of ID.

### Signatures and Types

```php
class Tag extends Model
{
    public function getRouteKeyName(): string;
}
```

### Test

`GET /api/tags/nonexistent/count` returns HTTP 404 (implicit model binding prevents bad routes from reaching the controller)

---

## Slice 2: Count Controller Action

Add a public endpoint that returns the count of articles for a valid tag.

### Signatures and Types

```php
class TagController extends ApiController
{
    public function count(Tag $tag): \Illuminate\Http\Response;
}
```

### Route Registration

```php
// routes/api.php
Route::get('tags/{tag}/count', 'TagController@count');
```

### Test

`GET /api/tags/javascript/count` where 'javascript' exists returns HTTP 200 with body `{"count": 3}` (assuming the tag has 3 articles)

---

## Slice 3: Feature Test for Count Endpoint

Add comprehensive feature tests covering success and error cases.

### Signatures and Types

```php
class TagTest extends TestCase
{
    public function test_count_returns_article_count_for_valid_tag(): void;
    public function test_count_returns_404_for_nonexistent_tag(): void;
}
```

### Test

Run `vendor/bin/phpunit tests/Feature/Api/TagTest.php` and all tests pass, including:
- Count endpoint returns correct count for existing tag
- Count endpoint returns 404 for non-existent tag
