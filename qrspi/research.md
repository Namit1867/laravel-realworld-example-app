# Research: Add reading time field to articles API

## 1. Where is the article body data persisted?

The `body` field is persisted as a `text` column in the `articles` table, defined in the database migration:

> ```php
> $table->text('body');
> ```

This is in `/workspace/repo/database/migrations/2017_04_25_201852_create_articles_table.php` (lines 22). The migration creates the `articles` table with the following schema:
- `id` (increments, auto-increment)
- `user_id` (unsignedInteger, with foreign key to users table)
- `slug` (string, unique)
- `title` (string)
- `description` (string)
- `body` (text)
- `timestamps()` (created_at, updated_at)

No explicit constraints are defined on the `body` field such as max length or specific encoding. The database will use the default TEXT column characteristics for the platform, which typically allows up to 65,535 bytes in MySQL. The migration does not include any seeding data or migration checks for existing articles.

**Sources:**
- `/workspace/repo/database/migrations/2017_04_25_201852_create_articles_table.php`
- Helix knowledge graph query for Article class and migration files

## 2. How should the reading time calculation work?

This is a design question not answered by existing code. The goal statement only specifies "based on the article body word count" with no details on:

- Target reading speed (words per minute): No configuration or constant exists in the codebase for this value
- Rounding strategy: No rounding logic found in existing derived fields
- Minimum reading time: No minimum time enforcement pattern exists
- Text processing: Article bodies are stored as plain text in the factory, suggesting no HTML/markdown processing is currently done

The factory generates test data with plain text bodies:
> ```php
> 'body' => $faker->paragraphs($faker->numberBetween(1, 3), true),
> ```

This generates 1-3 paragraphs of plain text without markup.

**Sources:**
- `/workspace/repo/database/factories/ModelFactory.php` (lines 25-35) - Article factory definition
- No existing reading time calculation code found in the codebase

## 3. Where in the data flow should reading time be calculated?

The article data flows through three layers:

1. **Database/Model Layer**: The Article model (`/workspace/repo/app/Article.php`) loads data from the database and defines computed attributes. It includes a getter:
   > ```php
   > public function getTagListAttribute()
   > {
   >     return $this->tags->pluck('name')->toArray();
   > }
   > ```
   This computes `tagList` on-the-fly by accessing related tags.

2. **Transformer Layer**: The ArticleTransformer (`/workspace/repo/app/RealWorld/Transformers/ArticleTransformer.php`) transforms the Article model into JSON format. It maps model attributes to response fields:
   > ```php
   > public function transform($data)
   > {
   >     return [
   >         'slug'              => $data['slug'],
   >         'title'             => $data['title'],
   >         'description'       => $data['description'],
   >         'body'              => $data['body'],
   >         'tagList'           => $data['tagList'],
   >         // ... other fields
   >     ];
   > }
   > ```

3. **Controller Layer**: The ArticleController uses `respondWithTransformer()` or `respondWithPagination()` methods from ApiController to format and return JSON responses.

The data flow for the index (paginated) endpoint:
> ```php
> public function index(ArticleFilter $filter)
> {
>     $articles = new Paginate(Article::loadRelations()->filter($filter));
>     return $this->respondWithPagination($articles);
> }
> ```

The Paginate class (`/workspace/repo/app/RealWorld/Paginate/Paginate.php`) fetches articles with pagination:
> ```php
> $this->total = $builder->count();
> $this->data = $builder->latest()->skip($offset)->take($limit)->get();
> ```

The ApiController's respondWithPagination method applies the transformer to each article in the paginated collection:
> ```php
> protected function respondWithPagination($paginated, $statusCode = 200, $headers = [])
> {
>     $this->checkTransformer();
>     $data = $this->transformer->paginate($paginated);
>     return $this->respond($data, $statusCode, $headers);
> }
> ```

The Transformer's paginate method applies the transform function to each item in the collection.

**Current endpoints and their flow:**
- `GET /api/articles` - index: uses paginated flow with transformer
- `GET /api/articles/{article}` - show: uses `respondWithTransformer()` with single article
- `POST /api/articles` - store: uses `respondWithTransformer()` with newly created article
- `PUT /api/articles/{article}` - update: uses `respondWithTransformer()` with updated article

**Sources:**
- `/workspace/repo/app/Article.php` (lines 37-40) - getTagListAttribute pattern
- `/workspace/repo/app/RealWorld/Transformers/ArticleTransformer.php` (lines 9-28) - transformer
- `/workspace/repo/app/Http/Controllers/Api/ArticleController.php` (lines 35-40, 48-96) - controller endpoints
- `/workspace/repo/app/Http/Controllers/Api/ApiController.php` (lines 40-70) - response methods
- `/workspace/repo/app/RealWorld/Paginate/Paginate.php` (lines 30-39) - pagination logic

## 4. What is the data type and format for the response field?

**Current response format** (from ArticleReadTest):
The API returns article objects in JSON format with the following fields:
> ```json
> {
>   "slug": "...",
>   "title": "...",
>   "description": "...",
>   "body": "...",
>   "tagList": [...],
>   "createdAt": "...",
>   "updatedAt": "...",
>   "favorited": false,
>   "favoritesCount": 0,
>   "author": {
>     "username": "...",
>     "bio": "...",
>     "image": "...",
>     "following": false
>   }
> }
> ```

The test shows articles are returned in both collection and single-item responses:
> ```php
> 'article' => [  // Single article
>     'slug' => $article->slug,
>     'title' => $article->title,
>     // ...
> ]
> ```
> ```php
> 'articles' => [  // Collection of articles
>     [/* article 1 */],
>     [/* article 2 */]
> ],
> 'articlesCount' => 2
> ```

**Field naming conventions:**
All response fields use camelCase: `createdAt`, `updatedAt`, `favoritesCount`, `tagList`. The transformer explicitly maps database fields to camelCase:
> ```php
> 'createdAt'         => $data['created_at']->toAtomString(),
> 'updatedAt'         => $data['updated_at']->toAtomString(),
> 'favoritesCount'    => $data['favoritesCount'],
> ```

Boolean fields are returned as `true`/`false` (e.g., `favorited`, `following`).
Integer fields are returned as integers (e.g., `favoritesCount`).

**Sources:**
- `/workspace/repo/tests/Feature/Api/ArticleReadTest.php` (lines 25-57, 61-91) - response format verification
- `/workspace/repo/app/RealWorld/Transformers/ArticleTransformer.php` (lines 9-28) - field mapping

## 5. How does the Article model currently expose data to the Transformer?

The Article model uses Eloquent accessors to compute derived fields. The pattern is:

**Current accessor pattern:**
> ```php
> public function getTagListAttribute()
> {
>     return $this->tags->pluck('name')->toArray();
> }
> ```

This accessor is defined in `/workspace/repo/app/Article.php` (lines 37-40). When accessing `$article->tagList`, Eloquent automatically calls this method to compute the value from the related tags relationship:
> ```php
> public function tags()
> {
>     return $this->belongsToMany(Tag::class);
> }
> ```

The Article model specifies which relationships to eager load on every query:
> ```php
> protected $with = [
>     'tags'
> ];
> ```

The model also defines a scope `loadRelations()` that eager-loads necessary relationships for API responses:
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

The transformer receives the Article model instance with all computed attributes already resolved. It accesses them as array keys:
> ```php
> public function transform($data)
> {
>     return [
>         'tagList' => $data['tagList'],
>         // ... other fields
>     ];
> }
> ```

The transformer also accesses related model data through the passed data:
> ```php
> 'author' => [
>     'username'  => $data['user']['username'],
>     'bio'       => $data['user']['bio'],
>     'image'     => $data['user']['image'],
>     'following' => $data['user']['following'],
> ]
> ```

**Sources:**
- `/workspace/repo/app/Article.php` (lines 10-87) - model definition with accessors and relationships
- `/workspace/repo/app/RealWorld/Transformers/ArticleTransformer.php` (lines 9-28) - transformer usage of model data

## 6. What about performance and caching implications?

**Current pagination behavior:**
The index endpoint uses pagination with a default limit of 20 articles per page:
> ```php
> public function __construct(Builder $builder, $limit = 20, $offset = 0)
> {
>     $limit = request()->get('limit', $limit);
>     $offset = request()->get('offset', $offset);
>     $this->total = $builder->count();
>     $this->data = $builder->latest()->skip($offset)->take($limit)->get();
> }
> ```

For each paginated request, the builder counts all articles, then fetches only the requested page. The ArticleController's index action calls:
> ```php
> $articles = new Paginate(Article::loadRelations()->filter($filter));
> return $this->respondWithPagination($articles);
> ```

This means:
- One count query to get total
- One SELECT query with skip/limit to fetch articles
- Eager loading of relationships (user, tags, followers, favorited) via `.with()`
- Each article's tagList is computed by the accessor if not already eager-loaded
- Each article's author relationship data is accessed in the transformer

**Current caching configuration:**
The application has Laravel's cache system configured. From `/workspace/repo/config/cache.php`:
> ```php
> 'default' => env('CACHE_DRIVER', 'file'),
> ```

Supported drivers include: apc, array, database, file, memcached, redis. The default is `file` driver.

**Current caching usage:**
No explicit caching is used in the ArticleController, ArticleTransformer, or Article model. All queries execute on every request.

**Query impact of calculating reading time:**
If reading time is calculated on every request (in the transformer):
- For index (paginated): ~20 articles × 1 word count operation per request
- For show (single): 1 article × 1 word count operation per request
- For store/update: 1 article × 1 word count operation per request

Word counting in PHP can be done with `str_word_count()` which is O(n) where n is body length. For 1000-word articles, this is negligible per article, but adds up at scale on paginated endpoints.

If stored in database (additional column `reading_time`):
- One-time calculation on article create/update
- Retrieval has minimal cost (integer column)
- Storage cost: one INT column (4 bytes per article)
- Migration required to add column to existing articles table

**Sources:**
- `/workspace/repo/app/Http/Controllers/Api/ArticleController.php` (lines 35-40) - index endpoint
- `/workspace/repo/app/RealWorld/Paginate/Paginate.php` (lines 30-39) - pagination with count
- `/workspace/repo/config/cache.php` - cache configuration
- `/workspace/repo/app/Article.php` (lines 48-57) - eager loading pattern

## 7. Are there test expectations and coverage needs?

**Current test structure:**
The application has feature tests in `/workspace/repo/tests/Feature/Api/` for article operations:

- `ArticleReadTest.php` - Tests for GET /api/articles and GET /api/articles/{slug}
- `ArticleCreateTest.php` - Tests for POST /api/articles
- `ArticleUpdateTest.php` - Tests for PUT /api/articles/{slug}
- `ArticleDeleteTest.php` - Tests for DELETE /api/articles/{slug}
- `ArticleFavoriteTest.php` - Tests for POST/DELETE /api/articles/{slug}/favorite
- `ArticleFilterTest.php` - Tests for filtering articles
- `ArticlePaginateTest.php` - Tests for pagination parameters

**Current test patterns:**
Tests use `DatabaseMigrations` trait to reset the database before each test:
> ```php
> class ArticleReadTest extends TestCase
> {
>     use DatabaseMigrations;
>     
>     /** @test */
>     public function it_returns_an_empty_array_of_articles_when_no_articles_exist()
> ```

The base TestCase creates two users and stores them in `$this->loggedInUser` and `$this->user`:
> ```php
> public function setUp()
> {
>     parent::setUp();
>     $users = factory(\App\User::class)->times(2)->create();
>     $this->loggedInUser = $users[0];
>     $this->user = $users[1];
> }
> ```

Tests verify JSON response structure using `assertJson()`:
> ```php
> $response->assertStatus(200)
>     ->assertJson([
>         'articles' => [
>             [
>                 'slug' => $articles[1]->slug,
>                 'title' => $articles[1]->title,
>                 // ...
>             ]
>         ],
>         'articlesCount' => 2
>     ]);
> ```

**Test data generation:**
Articles are created using the factory from ModelFactory.php:
> ```php
> $articles = $this->user->articles()->saveMany(factory(\App\Article::class)->times(2)->make());
> ```

The Article factory generates:
> ```php
> 'body' => $faker->paragraphs($faker->numberBetween(1, 3), true),
> ```

This creates 1-3 paragraphs of randomly generated text.

**Existing test endpoints verify:**
- Empty article list returns empty array with count 0
- Multiple articles return with correct order (newest first from `.latest()`)
- Single article fetch by slug
- Article creation with and without tags
- Validation errors on invalid input
- Authorization checks (logged-in vs anonymous)
- Favorited status and following status based on current user

**Sources:**
- `/workspace/repo/tests/Feature/Api/ArticleReadTest.php` - test structure and assertions
- `/workspace/repo/tests/Feature/Api/ArticleCreateTest.php` (lines 15-42) - creation response format
- `/workspace/repo/tests/Feature/Api/ArticleUpdateTest.php` (lines 13-36) - update response format
- `/workspace/repo/tests/TestCase.php` (lines 1-31) - base test setup
- `/workspace/repo/database/factories/ModelFactory.php` (lines 25-35) - article factory

## Sources

**Helix documents read:**
- Article listing (doc 3417): Confirms index action lists articles
- API layer overview (doc 3419): Confirms article listing returns newest first
- Article deletion (doc 3418): Confirms destroy action deletes articles

**Helix knowledge graph queries:**
1. Languages and file counts: found PHP (113 files, 7277 LOC) is primary language
2. Article-related classes: Found Article model, ArticleController, ArticleTransformer, and 11 test classes
3. Migration files: Found create_articles_table migration

**Files read:**
- `/workspace/repo/database/migrations/2017_04_25_201852_create_articles_table.php` - Database schema
- `/workspace/repo/app/Article.php` - Article model with accessors and relationships
- `/workspace/repo/app/RealWorld/Transformers/ArticleTransformer.php` - Response transformer
- `/workspace/repo/app/Http/Controllers/Api/ArticleController.php` - API endpoints
- `/workspace/repo/app/Http/Controllers/Api/ApiController.php` - Response methods
- `/workspace/repo/app/RealWorld/Paginate/Paginate.php` - Pagination logic
- `/workspace/repo/app/RealWorld/Filters/ArticleFilter.php` - Filtering implementation
- `/workspace/repo/routes/api.php` - API route definitions
- `/workspace/repo/tests/Feature/Api/ArticleReadTest.php` - Response format tests
- `/workspace/repo/tests/Feature/Api/ArticleCreateTest.php` - Creation tests
- `/workspace/repo/tests/Feature/Api/ArticleUpdateTest.php` - Update tests
- `/workspace/repo/tests/TestCase.php` - Base test setup
- `/workspace/repo/database/factories/ModelFactory.php` - Test data factories
- `/workspace/repo/config/cache.php` - Cache configuration

**Could not find in existing code:**
- Any existing reading time calculation logic or configuration
- Any explicit caching strategy for article data
- Specification for reading speed (words per minute)
- Edge case handling for articles with special characters, HTML, or markdown
- Minimum reading time threshold
