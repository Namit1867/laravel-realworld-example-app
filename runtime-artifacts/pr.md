Add GET /api/profiles/{username}/stats endpoint returning article and follower counts

## Design

The endpoint follows existing RealWorld API patterns:

1. **Response format**: Extended ProfileTransformer to include `articles_count` and `followers_count` fields alongside existing profile data, maintaining the `{ profile: { ... } }` wrapper structure.
2. **Route placement**: Created sub-action route `GET /api/profiles/{user}/stats` following the existing RESTful convention for profile sub-resources.
3. **Authentication**: Applied `auth.api:optional` middleware to allow both authenticated and unauthenticated access, matching the `show()` endpoint's public data strategy.
4. **Query performance**: Used Eloquent's `loadCount()` method in the controller to efficiently load counts via COUNT queries without loading full relations.
5. **Controller method**: Added new `stats()` method to ProfileController for clear separation of concerns from the `show()` method.
6. **Test organization**: Added all feature tests to the existing ProfileTest.php file to keep profile-related tests together.

## Implementation

The endpoint was implemented in 6 vertical slices, each delivering end-to-end working functionality:

**Slice 1: Route and Controller**
- Added route binding and controller method returning base profile response
- Test: `test_stats_endpoint_returns_200_with_profile_wrapper()` verifies HTTP 200 and response structure

**Slice 2: Article Count**
- Controller loads article count via `loadCount('articles')`
- Transformer extended with `articles_count` field (with null coalescing for zero values)
- Test: `test_stats_returns_correct_article_count()` verifies accurate count for user with 3 articles

**Slice 3: Follower Count**
- Controller loads follower count via `loadCount(['articles', 'followers'])`
- Transformer extended with `followers_count` field
- Test: `test_stats_returns_correct_follower_count()` verifies accurate count for user with 5 followers

**Slice 4: Zero Counts**
- Verified null coalescing operators handle new users with no stats
- Test: `test_stats_returns_zero_counts_for_new_user()` asserts both counts are 0

**Slice 5: 404 Handling**
- Verified existing route model binding returns 404 for non-existent usernames
- Test: `test_stats_returns_404_for_nonexistent_user()` asserts HTTP 404

**Slice 6: Optional Authentication**
- Added `auth.api:optional` middleware to route
- Test: `test_stats_works_with_and_without_authentication()` verifies both authenticated and unauthenticated access

## Files Changed

1. **routes/api.php**: Added stats route with optional auth middleware
2. **app/Http/Controllers/Api/ProfileController.php**: Added `stats()` method with count loading
3. **app/RealWorld/Transformers/ProfileTransformer.php**: Added `articles_count` and `followers_count` fields
4. **tests/Feature/Api/ProfileTest.php**: Added 6 feature tests covering all scenarios

## For Review

**Primary focus**: Review the ProfileTransformer changes to ensure the new count fields are correctly positioned and the null coalescing operators properly handle missing counts.

**Secondary focus**: Verify the middleware configuration on the route matches the existing optional auth pattern used by the `show()` endpoint.

**Test coverage**: All 6 feature tests pass independently and verify the complete endpoint behavior: correct counts, zero counts for new users, 404 for non-existent users, and authentication flexibility.

No breaking changes to existing endpoints—the extended ProfileTransformer maintains backward compatibility by conditionally including count fields.

## Assumptions

- The endpoint should follow the same response structure as existing profile endpoints (wrapped in `{ profile: { ... } }`)
- Counts should be loaded using Eloquent's `loadCount()` method for efficiency
- Route model binding is configured with 'username' as the route key (verified in User model)
- The optional authentication middleware pattern matches existing practices
- Tests should follow existing patterns in ProfileTest.php with DatabaseMigrations trait
- Each slice builds incrementally on the previous one and is independently testable
- No breaking changes to existing endpoints are desired
