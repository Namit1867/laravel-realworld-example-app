# Research: GET /api/tags/{tag}/count Endpoint

## 1. Route parameter binding

The codebase uses implicit route model binding extensively. The `Article` model binds to the `slug` column via its `getRouteKeyName()` method:

> ```php
> public function getRouteKeyName()
> {
>     return 'slug';
> }
> ```

The `User` model binds to the `username` column:

> ```php
> public function getRouteKeyName()
> {
>     return 'username';
> }
> ```

The `Tag` model does not override `getRouteKeyName()`, so it defaults to binding by `id`. Route parameters like `{article}` and `{user}` automatically resolve through these bindings. The tag route in `routes/api.php` currently only defines:

> ```php
> Route::get('tags', 'TagController@index');
> ```

A new `{tag}` parameter would need to be added. By convention, the codebase binds resources by their natural key: Article uses `slug`, User uses `username`. For Tag, the natural key is `name` (marked unique in the migration). To use implicit route binding by tag name, the `Tag` model would need a `getRouteKeyName()` method returning `'name'`.

Sources: `app/Article.php` lines 94-96, `app/User.php` lines 91-93, `database/migrations/2017_04_25_201944_create_tags_table.php` line 21, `routes/api.php` lines 42, Helix knowledge graph query on models.

## 2. Response format

The codebase uses a consistent transformer pattern for all API responses. The `Transformer` base class in `app/RealWorld/Transformers/Transformer.php` defines three methods:

> ```php
> public function collection(Collection $data)
> {
>     return [
>         str_plural($this->resourceName) => $data->map([$this, 'transform'])
>     ];
> }
> 
> public function item($data)
> {
>     return [
>         $this->resourceName => $this->transform($data)
>     ];
> }
> 
> public function paginate(Paginate $paginated)
> {
>     $resourceName = str_plural($this->resourceName);
>     $countName = str_plural($this->resourceName) . 'Count';
>     // ...
> }
> ```

The `TagTransformer` extends this and sets `protected $resourceName = 'tag'`. When TagController's index method calls `$this->respondWithTransformer($tags)` with a Collection, the response wraps the data as `{"tags": [...]}`. Single items are wrapped as `{"tag": ...}`. The paginate method returns `{"articles": [...], "articlesCount": 123}` format.

For a count endpoint, existing patterns show ProfileController has a `show()` method that returns a single profile item, and ArticleController has a `show()` method that returns a single article item. Neither has a dedicated `count` response format. The ApiController provides a `respond()` method that accepts raw data and status code, returning JSON directly.

Sources: `app/RealWorld/Transformers/Transformer.php` lines 23-62, `app/RealWorld/Transformers/TagTransformer.php` lines 7-12, `app/Http/Controllers/Api/ApiController.php` lines 27-30, `app/Http/Controllers/Api/ArticleController.php` lines 78-81, `tests/Feature/Api/TagTest.php` lines 18-22.

## 3. Authentication requirement

The `ArticleController` applies middleware like this:

> ```php
> $this->middleware('auth.api')->except(['index', 'show']);
> $this->middleware('auth.api:optional')->only(['index', 'show']);
> ```

This means `index` and `show` actions require an optional JWT token—the request succeeds whether or not the token is present. The `ProfileController` follows the same pattern:

> ```php
> $this->middleware('auth.api')->except('show');
> $this->middleware('auth.api:optional')->only('show');
> ```

The middleware `AuthenticateWithJWT` checks the `optional` parameter: if set, it allows missing tokens; otherwise it rejects them. The `TagController` currently has no middleware configured:

> ```php
> public function __construct(TagTransformer $transformer)
> {
>     $this->transformer = $transformer;
> }
> ```

The existing `GET /api/tags` index action is public (no auth required). The endpoint returns all tag names without any authentication check. For consistency with other read-only resource endpoints like `GET /api/articles` and `GET /api/profiles/{user}`, a tag count endpoint would likely be public or use optional auth.

Sources: `app/Http/Controllers/Api/ArticleController.php` lines 25-26, `app/Http/Controllers/Api/ProfileController.php` lines 19-20, `app/Http/Controllers/Api/TagController.php` lines 15-18, `app/Http/Middleware/AuthenticateWithJWT.php` lines 32-50.

## 4. Data consistency with soft deletes

The `articles` migration defines the table with `$table->timestamps()` only:

> ```php
> Schema::create('articles', function (Blueprint $table) {
>     $table->increments('id');
>     $table->unsignedInteger('user_id');
>     $table->string('slug');
>     $table->string('title');
>     $table->string('description');
>     $table->text('body');
>     $table->timestamps();
> ```

There is no `$table->softDeletes()` column, which would add a `deleted_at` timestamp. The `Article` model does not use the `SoftDeletes` trait. The `tags` migration similarly has only `$table->timestamps()` and no soft delete column:

> ```php
> Schema::create('tags', function (Blueprint $table) {
>     $table->increments('id');
>     $table->string('name');
>     $table->timestamps();
> ```

The `Article` model's `delete()` method (called in `ArticleController::destroy()`) performs a hard delete by default in Eloquent. No soft delete logic is used in the codebase. When counting articles for a tag, all articles currently in the database are counted—no deleted articles exist.

Sources: `database/migrations/2017_04_25_201852_create_articles_table.php` lines 16-31, `database/migrations/2017_04_25_201944_create_tags_table.php` lines 16-22, `app/Http/Controllers/Api/ArticleController.php` lines 106-111.

## 5. Relationship query

The `Tag` model defines:

> ```php
> public function articles()
> {
>     return $this->belongsToMany(Article::class)->latest();
> }
> ```

The relationship is a `belongsToMany` using the `article_tag` pivot table (defined in the migration). The relationship is already eloquent. The migration creates the pivot table:

> ```php
> Schema::create('article_tag', function (Blueprint $table) {
>     $table->unsignedInteger('article_id');
>     $table->unsignedInteger('tag_id');
>     $table->primary(['article_id', 'tag_id']);
>     $table->foreign('article_id')->references('id')->on('articles')->onDelete('cascade');
>     $table->foreign('tag_id')->references('id')->on('tags')->onDelete('cascade');
> });
> ```

To count articles for a tag, two patterns are available:

1. Use the relationship: `$tag->articles()->count()` - Eloquent will execute a COUNT query on the joined table.
2. Use a raw query: Direct count on the `article_tag` table with a WHERE clause on `tag_id`.

The existing `Tag::all()->pluck('name')` in TagController::index() uses the model directly. The codebase does not show examples of raw pivot table queries; it consistently uses Eloquent relationships. The `articles()` relationship on Tag already chains `.latest()`, meaning it orders by the article's created timestamp.

Sources: `app/Tag.php` lines 23-26, `database/migrations/2017_04_25_201944_create_tags_table.php` lines 24-39, `app/Http/Controllers/Api/TagController.php` lines 25-29.

## 6. Tag existence handling

The routes use implicit model binding, which Laravel automatically resolves. When a route parameter cannot be resolved, Laravel throws a `ModelNotFoundException`, which results in an HTTP 404 response. In `ProfileTest.php`:

> ```php
> /** @test */
> public function it_returns_a_not_found_error_on_invalid_profile()
> {
>     $response = $this->getJson('/api/profiles/somerandomusername');
>     $response->assertStatus(404);
> }
> ```

Similarly, in `ArticleReadTest.php`:

> ```php
> $response = $this->getJson('/api/articles/randominvalidslug');
> $response->assertStatus(404);
> ```

Both show that accessing a resource with an invalid key/name results in a 404. The pattern is consistent: when a resource does not exist, the endpoint returns HTTP 404, not HTTP 200 with a default value. If implicit model binding is used for `{tag}`, an invalid tag name automatically returns 404.

Sources: `tests/Feature/Api/ProfileTest.php` lines 29-34, `tests/Feature/Api/ArticleReadTest.php` lines 88-90.

## 7. Test file location and naming

The existing test file is `tests/Feature/Api/TagTest.php` with 40 lines, containing two test methods. The test suite includes separate test classes for related operations: `ArticleReadTest.php`, `ArticleCreateTest.php`, `ArticleUpdateTest.php`, `ArticleDeleteTest.php`, `ArticleFavoriteTest.php`, `ArticleFilterTest.php`, `ArticlePaginateTest.php` are all separate files. However, for the Tag resource, all tag tests are in one file. ProfileTest.php contains tests for profile show, follow, and unfollow operations in a single file.

The existing test organization shows two patterns in the codebase: TagTest.php and ProfileTest.php contain multiple test methods for a single resource in one file. ArticleReadTest.php, ArticleCreateTest.php, ArticleUpdateTest.php, ArticleDeleteTest.php, ArticleFavoriteTest.php, ArticleFilterTest.php, and ArticlePaginateTest.php split Article operations across separate files. The existing `TagTest.php` currently has 2 test methods.

Sources: `tests/Feature/Api/TagTest.php` lines 1-40, file count from glob results, `tests/Feature/Api/ArticleReadTest.php`, `tests/Feature/Api/ArticleCreateTest.php`, `tests/Feature/Api/ProfileTest.php`.

## 8. Controller structure

The `TagController` currently has only one public method `index()`:

> ```php
> class TagController extends ApiController
> {
>     public function __construct(TagTransformer $transformer)
>     {
>         $this->transformer = $transformer;
>     }
>
>     public function index()
>     {
>         $tags = Tag::all()->pluck('name');
>         return $this->respondWithTransformer($tags);
>     }
> }
> ```

It extends `ApiController`, which provides methods like `respond()`, `respondWithTransformer()`, `respondError()`, and `respondNotFound()`. The controller injects a `TagTransformer` in the constructor and assigns it to `$this->transformer`.

The `ArticleController` has multiple methods: `index()`, `store()`, `show()`, `update()`, `destroy()`. The `ProfileController` has `show()`, `follow()`, `unFollow()`. Each method in the codebase is typically a separate action following RESTful conventions or action-based routing.

For a new endpoint like `GET /api/tags/{tag}/count`, the options are:
1. Add a `count()` method to `TagController` and register a custom route.
2. Add a `show()` method to `TagController` and register a resource route that includes both show and count (but `show` typically returns the full resource, not a count).
3. Use a custom route that calls a dedicated method.

The existing pattern shows custom routes for non-standard operations: `GET /api/articles/feed`, `POST /api/articles/{article}/favorite`, `DELETE /api/articles/{article}/favorite`, `POST /api/profiles/{user}/follow`, `DELETE /api/profiles/{user}/follow`. These are all defined as custom routes in `routes/api.php` and call specific methods on the controller.

Sources: `app/Http/Controllers/Api/TagController.php`, `app/Http/Controllers/Api/ArticleController.php`, `app/Http/Controllers/Api/ProfileController.php`, `routes/api.php` lines 26-28, 42-44.

---

## Sources

### Helix Documents
- **API layer overview** - Provided general context about how requests reach the backend; did not answer specific questions.
- **Article listing** - Brief note on listing articles; did not provide implementation details needed.
- **Article deletion** - Mentioned the destroy action; did not cover other patterns.

### Helix Knowledge Graph Queries
- Query: `MATCH (f:File)-[:CONTAINS]->(c:Class) WHERE c.name IN ['TagController', 'ArticleController', 'ApiController'] RETURN f.path, c.name` - Identified controller file locations.
- Query: `MATCH (f:File)-[:CONTAINS]->(c:Class) WHERE c.name IN ['Tag', 'Article'] RETURN f.path, c.name` - Identified model file locations.
- Query: `MATCH (f:File) WHERE f.path CONTAINS 'routes' RETURN f.path, f.name, f.language, f.lines` - Found routes files.
- Query: `MATCH (f:File) WHERE f.path CONTAINS 'tests' AND f.name CONTAINS 'Tag' RETURN f.path, f.name, f.lines` - Identified test files.
- Query: `MATCH (c:Class {name: 'Tag'})-[:HAS_METHOD]->(m:Method) RETURN m.name` - Found Tag model methods.
- Query: `MATCH (c:Class)-[:HAS_METHOD]->(m:Method) WHERE c.name = 'TagController' RETURN m.name` - Found TagController methods.

### Repository Files
- `/workspace/repo/routes/api.php` - Defined current routes, middleware groups, and routing patterns.
- `/workspace/repo/app/Http/Controllers/Api/TagController.php` - TagController implementation, transformer injection, index method.
- `/workspace/repo/app/Http/Controllers/Api/ApiController.php` - Response methods: respond, respondWithTransformer, respondError, respondNotFound.
- `/workspace/repo/app/Http/Controllers/Api/ArticleController.php` - Middleware patterns, show method, RESTful resource actions.
- `/workspace/repo/app/Http/Controllers/Api/ProfileController.php` - Show method, custom action methods (follow, unFollow).
- `/workspace/repo/app/Tag.php` - Tag model, belongsToMany articles relationship, no getRouteKeyName override.
- `/workspace/repo/app/Article.php` - Article model, getRouteKeyName returning 'slug', soft delete check.
- `/workspace/repo/app/User.php` - User model, getRouteKeyName returning 'username'.
- `/workspace/repo/app/RealWorld/Transformers/TagTransformer.php` - TagTransformer class, resourceName property.
- `/workspace/repo/app/RealWorld/Transformers/Transformer.php` - Base Transformer class, collection, item, paginate methods.
- `/workspace/repo/app/Http/Middleware/AuthenticateWithJWT.php` - JWT middleware, optional parameter handling.
- `/workspace/repo/database/migrations/2017_04_25_201852_create_articles_table.php` - Articles table schema, no soft deletes.
- `/workspace/repo/database/migrations/2017_04_25_201944_create_tags_table.php` - Tags and article_tag pivot table schemas.
- `/workspace/repo/tests/Feature/Api/TagTest.php` - Existing tag tests, transformer response format.
- `/workspace/repo/tests/Feature/Api/ArticleReadTest.php` - Article show and read test patterns, 404 handling.
- `/workspace/repo/tests/Feature/Api/ProfileTest.php` - Profile show test patterns, implicit model binding, 404 handling.

### What could not be found
- No code examples of raw pivot table count queries; only Eloquent relationship usage.
- No existing examples of a `count` endpoint returning a simple numeric structure.
- No examples of custom transformers for count operations; only full data transformers.
