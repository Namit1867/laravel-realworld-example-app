# Research: Profile Stats Endpoint

## 1. Article count relationship

The User model defines an `articles()` relationship method that returns a `HasMany` relationship with eager loading of the latest articles first. The method can be called with `.count()` to retrieve the count.

> User.php, lines 59-62:
> ```php
> public function articles()
> {
>     return $this->hasMany(Article::class)->latest();
> }
> ```

The Article model has a foreign key `user_id` that references the users table (lines 18, 27-30 of the migration). When counting articles for a user, the query filters by this `user_id` through the relationship.

The Article model is at app/Article.php and the articles table is defined in database/migrations/2017_04_25_201852_create_articles_table.php. The User model at app/User.php line 59 defines the relationship method.

Sources: app/User.php (lines 59-62), app/Article.php, database/migrations/2017_04_25_201852_create_articles_table.php (lines 18, 27-30)

---

## 2. Follower count relationship

The Followable trait defines a `followers()` relationship that returns a `BelongsToMany` relationship, and can be called with `.count()` to get the follower count.

> Followable.php, lines 75-78:
> ```php
> public function followers()
> {
>     return $this->belongsToMany(User::class, 'follows', 'followed_id', 'follower_id')->withTimestamps();
> }
> ```

The relationship queries the `follows` table with a composite primary key of `follower_id` and `followed_id` (database/migrations/2017_04_27_200850_create_follows_table.php, lines 21). The `followers()` relationship retrieves all users where the current user is the `followed_id`.

Sources: app/RealWorld/Follow/Followable.php (lines 75-78), database/migrations/2017_04_27_200850_create_follows_table.php

---

## 3. Response format

The existing ProfileTransformer wraps response data with a resource name `profile`. The transformer's `item()` method (defined in the base Transformer class) formats single resources as `{ profile: { ... } }`.

> ProfileTransformer.php, lines 5-17:
> ```php
> class ProfileTransformer extends Transformer
> {
>     protected $resourceName = 'profile';
>
>     public function transform($data)
>     {
>         return [
>             'username'  => $data['username'],
>             'bio'       => $data['bio'],
>             'image'     => $data['image'],
>             'following' => $data['following'],
>         ];
>     }
> }
> ```

The base Transformer class at app/RealWorld/Transformers/Transformer.php (lines 36-41) wraps single items:
> ```php
> public function item($data)
> {
>     return [
>         $this->resourceName => $this->transform($data)
>     ];
> }
> ```

The existing profile endpoint uses the ProfileTransformer via `respondWithTransformer()` (ProfileController.php, line 31), which applies this transformation. The stats endpoint could either extend ProfileTransformer to include stats fields in the transform method, or return raw JSON via the `respond()` method.

Sources: app/RealWorld/Transformers/ProfileTransformer.php, app/RealWorld/Transformers/Transformer.php (lines 36-41), app/Http/Controllers/Api/ProfileController.php (lines 29-31)

---

## 4. Route placement and naming

Existing profile routes in routes/api.php follow the RESTful pattern of `profiles/{user}` with actions as separate endpoints:

> routes/api.php, lines 22-24:
> ```php
> Route::get('profiles/{user}', 'ProfileController@show');
> Route::post('profiles/{user}/follow', 'ProfileController@follow');
> Route::delete('profiles/{user}/follow', 'ProfileController@unFollow');
> ```

The naming convention uses the singular resource name `profiles/{user}` with sub-actions as additional path segments (e.g., `/follow`). A stats endpoint would follow this pattern as `GET /api/profiles/{user}/stats`.

The User model uses route model binding by username (getRouteKeyName returns 'username' at app/User.php line 93).

Sources: routes/api.php (lines 22-24), app/User.php (lines 91-94)

---

## 5. Authentication requirement

The ProfileController uses middleware configuration to allow optional authentication for the `show` action:

> ProfileController.php, lines 19-20:
> ```php
> $this->middleware('auth.api')->except('show');
> $this->middleware('auth.api:optional')->only('show');
> ```

The `:optional` modifier allows both authenticated and unauthenticated requests to reach the endpoint. The `show` action retrieves profile data publicly. The `follow` and `unFollow` actions require authentication (applied by `auth.api` without `:optional`).

This pattern indicates that profile data is publicly accessible. Following this pattern, a stats endpoint that returns article count and follower count would likely use optional authentication (allowing unauthenticated users to view public stats).

Sources: app/Http/Controllers/Api/ProfileController.php (lines 19-20)

---

## 6. Response type consideration

The existing ProfileController always uses transformer-wrapped responses. All three methods (`show`, `follow`, `unFollow`) call `respondWithTransformer()`:

> ProfileController.php, lines 29-32, 40-46, 55-62:
> ```php
> public function show(User $user)
> {
>     return $this->respondWithTransformer($user);
> }
>
> public function follow(User $user)
> {
>     $authenticatedUser = auth()->user();
>     $authenticatedUser->follow($user);
>     return $this->respondWithTransformer($user);
> }
>
> public function unFollow(User $user)
> {
>     $authenticatedUser = auth()->user();
>     $authenticatedUser->unFollow($user);
>     return $this->respondWithTransformer($user);
> }
> ```

The ApiController base class provides `respondWithTransformer()` and `respond()` methods (app/Http/Controllers/Api/ApiController.php). The codebase consistently uses the transformer pattern for API responses, as seen in ArticleController.php as well.

Sources: app/Http/Controllers/Api/ProfileController.php, app/Http/Controllers/Api/ApiController.php (lines 27-80)

---

## 7. Test structure

The existing ProfileTest.php file at tests/Feature/Api/ProfileTest.php contains all profile-related tests in a single file, using the DatabaseMigrations trait. The test class structure is:

> ProfileTest.php, lines 1-11:
> ```php
> namespace Tests\Feature\Api;
>
> use Tests\TestCase;
> use Illuminate\Foundation\Testing\DatabaseMigrations;
>
> class ProfileTest extends TestCase
> {
>     use DatabaseMigrations;
>
>     /** @test */
>     public function it_returns_a_valid_profile()
> ```

The TestCase base class (tests/TestCase.php) sets up two users ($loggedInUser and $user) and authentication headers during setUp() for each test. Test methods use `$this->getJson()`, `$this->postJson()`, and `$this->deleteJson()` with URLs and headers.

Existing tests cover:
- Valid profile retrieval
- 404 for invalid username
- Following/unfollowing behavior
- 404 when following invalid user
- 401 when not authenticated for follow/unfollow

Sources: tests/Feature/Api/ProfileTest.php, tests/TestCase.php

---

## 8. Performance consideration

The codebase uses Laravel's Eloquent relationships which support eager loading and query counting out of the box. The Article model uses a `scopeLoadRelations()` method (app/Article.php, lines 48-57) that demonstrates eager loading with filtering:

> Article.php, lines 48-57:
> ```php
> public function scopeLoadRelations($query)
> {
>     return $query->with(['user.followers' => function ($query) {
>             $query->where('follower_id', auth()->id());
>         }])
>         ->with(['favorited' => function ($query) {
>             $query->where('user_id', auth()->id());
>         }])
>         ->withCount('favorited');
> }
> ```

The `withCount()` method (line 56) generates a COUNT query without loading full relations. The User model's `articles()` relationship uses `latest()` for ordering. No raw queries or caching are present in the examined code. The existing pattern relies on Eloquent's relationship counting and eager loading capabilities.

For counting articles and followers, calling `.count()` on the relationships or using `.withCount()` when loading users would follow the established pattern.

Sources: app/Article.php (lines 48-57), app/User.php (lines 59-62), app/RealWorld/Follow/Followable.php (lines 75-78)

---

## Sources

### Helix documents read:
- API layer overview - Did not contain specific details about the stats endpoint design
- Article listing - Did not contain specific details about the stats endpoint design
- Article deletion - Did not contain specific details about the stats endpoint design

### Code graph queries run:
- Query for file languages and counts
- Query for controllers, User, and Article classes
- Query for routes and test files

### Files read:
- app/User.php - User model with articles() relationship and route model binding
- app/Article.php - Article model with scopeLoadRelations and schema
- app/Http/Controllers/Api/ProfileController.php - Profile controller with middleware and actions
- app/RealWorld/Follow/Followable.php - Followers relationship definition
- app/RealWorld/Transformers/ProfileTransformer.php - Profile response transformation
- app/RealWorld/Transformers/Transformer.php - Base transformer class
- app/Http/Controllers/Api/ApiController.php - Base API controller with response methods
- routes/api.php - Route definitions and naming conventions
- tests/TestCase.php - Test base class with user setup
- tests/Feature/Api/ProfileTest.php - Existing profile tests
- tests/Feature/Api/ArticleReadTest.php - Article test patterns
- app/Http/Controllers/Api/ArticleController.php - Article controller patterns
- database/migrations/2017_04_25_201852_create_articles_table.php - Articles schema
- database/migrations/2017_04_27_200850_create_follows_table.php - Follows schema

### Not found in codebase:
- Database query caching mechanisms
- Raw SQL queries for counting (all use Eloquent relationships)
- Separate stats endpoint or transformer (needs to be created)
