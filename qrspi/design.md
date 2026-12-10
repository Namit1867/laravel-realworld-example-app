# Design: GET /api/tags/{tag}/count Endpoint

## Current State

The Laravel RealWorld API provides:
- `GET /api/tags`: Returns all tag names (public, no auth required)
- `Tag` model with `belongsToMany` relationship to `Article`
- Route model binding pattern: `Article` binds to `slug`, `User` binds to `username`, `Tag` defaults to `id`
- Transformer-based response formatting for all API endpoints
- TagController with only an `index()` method
- TagTest.php with 2 existing test methods
- Implicit model binding returns HTTP 404 for non-existent resources
- No soft deletes in the application

## Desired End State

Add a public endpoint:
- `GET /api/tags/{tag}/count`
- Accepts a tag name in the URL path
- Returns a JSON response with the count of articles using that tag
- Returns HTTP 404 if the tag does not exist
- Includes feature tests covering success and error cases

## Design Decisions

### 1. Route Parameter: Tag Name (not ID)
**Decision**: Use tag name as the route parameter and implement `getRouteKeyName()` on Tag model.

**Reason**: The codebase binds resources by their natural key (Article uses `slug`, User uses `username`). Tag's natural key is `name` (marked unique in migration). This provides a user-friendly API (`/api/tags/javascript/count` instead of `/api/tags/5/count`) and aligns with existing patterns. Implicit model binding will automatically return 404 for non-existent tags.

### 2. Response Format: Simple Count Structure
**Decision**: Return `{"count": 5}` instead of wrapping in a transformer.

**Reason**: This is a counting endpoint, not a resource endpoint. The existing transformer pattern wraps full resource data (e.g., `{"tag": {...}}`). A count is metadata, not a resource. Using `ApiController::respond()` with a simple array keeps the response lightweight and semantically appropriate. This differs from the full TagTransformer pattern but aligns with the principle that transformers are for resource representation.

### 3. Authentication: Public (No Auth Required)
**Decision**: No authentication requirement; endpoint is public like `GET /api/tags`.

**Reason**: This is a read-only, non-sensitive endpoint. The existing `GET /api/tags` list is public. Count information does not expose private data. Following the principle of least restriction for read-only endpoints, public access is appropriate.

### 4. Query Method: Use articles() Relationship
**Decision**: Count using `$tag->articles()->count()` via the existing Eloquent relationship.

**Reason**: The codebase consistently uses Eloquent relationships instead of raw queries. The relationship is defined on the Tag model, is easy to test, and benefits from Eloquent's query building. Performance is acceptable for typical tag datasets (Eloquent generates an efficient COUNT query on the pivot table).

### 5. Controller Method: Add count() Method
**Decision**: Add a `count()` method to `TagController` and register a custom route.

**Reason**: The codebase uses custom routes for non-standard operations (e.g., `POST /api/articles/{article}/favorite`, `POST /api/profiles/{user}/follow`). This pattern keeps non-RESTful actions explicit and separate from the standard resource methods. A dedicated method is more testable and clearer in intent than overloading `show()`.

### 6. Test Organization: Add to Existing TagTest.php
**Decision**: Add count test methods to the existing `tests/Feature/Api/TagTest.php`.

**Reason**: The Tag resource has a single test file (like ProfileTest.php). The file already tests `index()` with 2 methods; adding count tests keeps related tag operations together. This is consistent with the simpler resource pattern used in the codebase (ProfileTest.php contains show, follow, and unFollow in one file).

## Existing Patterns the Change Follows

- **Route model binding**: Implements `getRouteKeyName()` to match Article and User patterns
- **Custom routing**: Uses custom route registration like Article's `feed`, favorite, and Profile's `follow` endpoints
- **ApiController extension**: TagController extends ApiController and uses `respond()` method
- **Response format**: Uses `respond()` for non-transformed data; similar to error responses (`respondNotFound()`)
- **Model binding validation**: Implicit model binding automatically returns 404 for non-existent resources
- **Public read-only endpoints**: Follows the pattern of `GET /api/tags` and `GET /api/articles`
- **Feature test organization**: Adds tests to existing resource test file, like ProfileTest.php

## Risks

1. **Tag name uniqueness assumption**: The design assumes tag names are unique and queryable. The migration marks `name` as unique, but no existing code binds by name. If a migration changes this, the route binding breaks.

2. **Relationship chain ordering**: The `articles()` relationship chains `.latest()`. Counting still works, but the ordering is semantically odd for a count. Future maintainers may misunderstand why `.latest()` is there.

3. **API versioning**: No versioning system exists. If the response format must change, all clients must update. The simple count structure is less flexible than a transformer-based approach.

4. **Soft delete future-proofing**: The design counts all articles. If soft deletes are added later, existing counts will be inconsistent with the new behavior. A comment in the code should document this assumption.

5. **Performance on large datasets**: For tags with thousands of articles, `->count()` is still O(1) but adding pagination or additional metadata would require rethinking the response format.

## Implementation Checklist

- [ ] Add `getRouteKeyName()` method to Tag model returning `'name'`
- [ ] Add `count($tag)` method to TagController
- [ ] Register custom route in routes/api.php: `Route::get('tags/{tag}/count', 'TagController@count')`
- [ ] Add test for successful count response (e.g., tag with 3 articles)
- [ ] Add test for tag not found (expects 404)
- [ ] Run feature tests: `vendor/bin/phpunit tests/Feature/Api/TagTest.php`
- [ ] Verify response format is `{"count": N}` and status is 200
