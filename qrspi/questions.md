# Technical Questions: Profile Stats Endpoint

## Sources
- **Helix documents**: API layer overview, Article listing, Article deletion
- **Code graph**: Identified ProfileController, User and Article models, Followable trait, database schema
- **Repository files**: routes/api.php, app/Http/Controllers/Api/ProfileController.php, app/User.php, app/Article.php, app/RealWorld/Follow/Followable.php, database migrations, existing tests

## Questions

1. **Article count relationship** (app/User.php, app/Article.php): How does the User model currently retrieve the count of articles authored by a user? Is there a built-in relationship method (`articles()`) that we can call with `count()`, or do we need to query the articles table with a WHERE clause on `user_id`?

2. **Follower count relationship** (app/User.php, app/RealWorld/Follow/Followable.php): The Followable trait defines a `followers()` relationship that returns a BelongsToMany relationship. Should we call `count()` on this relationship to get the follower count, or is there a separate method/attribute already providing this?

3. **Response format** (app/RealWorld/Transformers/ProfileTransformer.php): Should the stats endpoint return the article count and follower count as additional fields within the existing profile response (with ProfileTransformer modified), or as a completely separate response structure?

4. **Route placement and naming** (routes/api.php): Should the new stats endpoint follow the existing naming convention (e.g., `GET /api/profiles/{username}/stats`) or should it integrate into the existing `GET /api/profiles/{username}` route by adding a query parameter?

5. **Authentication requirement** (app/Http/Controllers/Api/ProfileController.php): The existing profile show endpoint allows both authenticated and unauthenticated access. Should the stats endpoint have the same authentication behavior (optional), or should it always be publicly accessible or always require authentication?

6. **Response type consideration** (app/Http/Controllers/Api/ProfileController.php): Should the stats endpoint return a full transformer-wrapped response (like the existing endpoints), or should it return raw JSON with just the counts and minimal profile data?

7. **Test structure** (tests/Feature/Api/ProfileTest.php, tests/TestCase.php): Should the feature test for the stats endpoint be added to the existing ProfileTest.php file, or created as a separate test file? What scenarios should be tested (valid user, non-existent user, different authentication states)?

8. **Performance consideration** (app/Article.php, app/RealWorld/Follow/Followable.php): The article count requires counting rows in the articles table filtered by user_id, and follower count requires counting rows in the follows table. Are there any existing database query optimization patterns (eager loading, caching, raw queries) used in this codebase that we should follow?
