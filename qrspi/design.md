# Design: Profile Stats Endpoint

## Current State

The Laravel RealWorld API provides a `GET /api/profiles/{username}` endpoint that returns a user's profile (username, bio, image, following status). The endpoint allows optional authentication, making profile data publicly accessible.

The User model has two relationships that enable counting:
- `articles()`: HasMany relationship to retrieve and count authored articles
- `followers()`: BelongsToMany relationship via the follows table (via Followable trait)

All API responses use the transformer pattern: ProfileTransformer wraps responses with a resource name (`{ profile: { ... } }`). The API layer consistently uses `respondWithTransformer()` for endpoint responses.

Existing routes follow RESTful conventions with sub-actions as path segments (e.g., `/profiles/{user}/follow`).

## Desired End State

A new `GET /api/profiles/{username}/stats` endpoint that returns:
- The number of articles written by the user
- The number of followers the user has

The response follows the existing transformer pattern and optional authentication model. A feature test covers the endpoint's behavior.

## Design Decisions

### 1. Response Format: Extend ProfileTransformer
**Decision**: Add `articles_count` and `followers_count` fields to ProfileTransformer's transform method.

**Reasoning**: 
- Maintains consistency with the existing transformer-based response pattern
- Leverages the established `{ profile: { ... } }` structure
- Keeps profile data in one transformer, simplifying maintenance
- Alternative (separate JSON response) would break API consistency

**Implementation**: Modify ProfileTransformer to accept and return count fields alongside existing profile fields.

### 2. Route Placement: Sub-action Path
**Decision**: Create route `GET /api/profiles/{user}/stats` as a named route.

**Reasoning**:
- Follows existing naming convention for profile sub-actions (e.g., `/follow`, `/unFollow`)
- Uses route model binding by username (consistent with `{user}` parameter binding)
- Semantically clear: stats are sub-resources of a profile
- Avoids query parameter pollution

### 3. Authentication: Optional
**Decision**: Apply `auth.api:optional` middleware to allow both authenticated and unauthenticated access.

**Reasoning**:
- Profile stats (article count, follower count) are public information
- Matches the `show()` endpoint's authentication strategy
- Users should be able to view any profile's stats without signing in
- Alternative (always require auth) would create an inconsistency with the profile endpoint

### 4. Controller Method: New `stats()` Method
**Decision**: Add a `stats()` method to ProfileController.

**Reasoning**:
- Keeps profile-related logic in one controller
- Clear separation of concerns: show() returns profile, stats() returns counts
- Avoids bloating show() with extra logic
- Matches Laravel conventions for sub-actions

**Implementation**: 
```php
public function stats(User $user)
{
    return $this->respondWithTransformer($user);
}
```
The transformer determines what data to return based on the action or a flag in the request.

### 5. Query Performance: Use withCount()
**Decision**: Load counts via Eloquent's `withCount()` method before transforming.

**Reasoning**:
- Follows established pattern in codebase (Article model uses withCount)
- Generates efficient COUNT queries without loading full relations
- Avoids N+1 problems
- Leverages Laravel's native optimization capabilities

**Implementation**: Controller uses `$user->loadCount(['articles', 'followers'])` or passes counts to transformer.

### 6. Test Coverage: Add to Existing ProfileTest.php
**Decision**: Add test methods to the existing ProfileTest.php file.

**Reasoning**:
- Keeps profile-related tests in one file
- Leverages existing test infrastructure (DatabaseMigrations trait, TestCase setup)
- Aligns with existing test organization pattern

**Test scenarios**:
- Returns correct article and follower counts for a user with articles and followers
- Returns zero counts for a new user with no articles or followers
- Returns 404 for non-existent username
- Works with and without authentication (optional auth behavior)

## Existing Patterns Followed

1. **Transformer-based responses**: All responses via `respondWithTransformer()` method from ApiController base class
2. **Route model binding**: User model's `getRouteKeyName()` returns 'username' for automatic binding
3. **Optional authentication**: Middleware configuration `auth.api:optional` for public data
4. **Eloquent relationships**: Uses `count()` and `withCount()` for efficient querying
5. **RESTful sub-actions**: Profile sub-actions use path segments (e.g., `/follow`)

## Risks

**Risk 1: Lazy Relationship Loading**
- **Issue**: If controller calls `count()` without preloading, stats endpoint triggers N queries
- **Mitigation**: Always use `withCount()` or `loadCount()` to preload counts in controller before passing to transformer

**Risk 2: Inconsistent Response Structure**
- **Issue**: ProfileTransformer returns different fields depending on endpoint (show vs stats)
- **Mitigation**: Either always include counts in ProfileTransformer, or use separate response method for stats
- **Choice**: Include counts conditionally based on action or always include with zero values

**Risk 3: Cache Invalidation**
- **Issue**: Counts may become stale if caching is added later
- **Mitigation**: For now, counts are computed on each request; design supports caching if needed later via transformer logic

**Risk 4: Breaking Change**
- **Issue**: Adding fields to ProfileTransformer changes show() endpoint response
- **Mitigation**: Only add counts to response in stats() context; create separate stats transformer if needed

## Implementation Notes

The endpoint can be implemented with minimal changes:
1. Add route in routes/api.php
2. Add stats() method to ProfileController
3. Ensure counts are loaded before transformer call
4. Add 4 test methods to ProfileTest.php

No changes to models or database required—existing relationships handle all functionality.
