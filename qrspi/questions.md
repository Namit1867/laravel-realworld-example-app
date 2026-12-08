# Questions: Add reading time field to articles API

## 1. Where is the article body data persisted?
Reference: `/workspace/repo/database/migrations/2017_04_25_201852_create_articles_table.php`
- The `body` field is stored as a `text` column in the `articles` table
- Does the database enforce any constraints on the body field (max length, encoding)?
- Are there existing articles in production we need to handle migration for?

## 2. How should the reading time calculation work?
Reference: Goal statement "based on the article body word count"
- What is the target reading speed (words per minute)? Common standard is ~200 words/minute, but should this be configurable?
- Should the reading time be rounded (e.g., to nearest minute, or return decimals)?
- What is the minimum reading time (e.g., should a 50-word article show as "1 min" or "0 min")?
- Should HTML tags or markdown in the body be stripped before counting words, or is the body always plain text?

## 3. Where in the data flow should reading time be calculated?
Reference: `/workspace/repo/app/RealWorld/Transformers/ArticleTransformer.php`
- Should reading time be calculated in the Transformer (at response time) or stored as a database column?
  - Transformer approach: calculated on-the-fly for every request
  - Database approach: stored and updated when article is modified
  - Which affects performance and caching strategy?
- If stored in the database, is a new migration needed to add a `reading_time` column to the `articles` table?

## 4. What is the data type and format for the response field?
Reference: `/workspace/repo/tests/Feature/Api/ArticleReadTest.php` (shows current response structure)
- Should the field be named `readingTime` (camelCase like other fields) or another name?
- Should it be an integer (minutes) or object with more details (e.g., `{ minutes: 5, seconds: 30 }`)?
- Should it be included in all article endpoints: listing (`index`), single article (`show`), creation (`store`), and updates (`update`)?

## 5. How does the Article model currently expose data to the Transformer?
Reference: `/workspace/repo/app/Article.php` (uses `getTagListAttribute()` for derived field)
- Should reading time be an accessor (computed attribute using `Eloquent`) on the Article model?
- Are there other computed attributes patterns to follow in the codebase?

## 6. What about performance and caching implications?
Reference: `/workspace/repo/app/Http/Controllers/Api/ArticleController.php` - `index()` uses pagination
- If reading time is calculated in the Transformer on every request, what's the query volume impact for paginated endpoints?
- Should reading time be cached, and if so, for how long?
- Does the application use any caching layer (Laravel's cache, Redis, etc.)?

## 7. Are there test expectations and coverage needs?
Reference: Multiple test files in `/workspace/repo/tests/Feature/Api/`
- What tests need to be updated or added to verify reading time calculation?
- Should test coverage include edge cases (empty body, very long body, special characters)?
- Are there test factories for articles that need adjustment?

## Sources

**Helix documents read:**
- Article listing (doc 3417): confirms `index` action lists articles
- API layer overview (doc 3419): confirms article listing returns newest first

**Knowledge graph answered:**
- File structure and classes: found Article model, ArticleTransformer, ArticleController
- Database schema: articles table structure

**Files consulted:**
- `/workspace/repo/app/Article.php` - Article model and attributes
- `/workspace/repo/app/RealWorld/Transformers/ArticleTransformer.php` - current response transformation
- `/workspace/repo/app/Http/Controllers/Api/ArticleController.php` - endpoints and data flow
- `/workspace/repo/app/Http/Controllers/Api/ApiController.php` - response handling
- `/workspace/repo/database/migrations/2017_04_25_201852_create_articles_table.php` - database schema
- `/workspace/repo/routes/api.php` - API endpoint routing
- `/workspace/repo/tests/Feature/Api/ArticleReadTest.php` - current API response format
