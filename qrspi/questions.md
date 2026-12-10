# Technical Questions for GET /api/tags/{tag}/count Endpoint

## Sources
- Helix documents: API layer overview, Article listing
- Helix knowledge graph: Repository structure, file dependencies (answered)
- File analysis: Tag.php, Article.php, TagController.php, routes/api.php, database migrations, existing tests

---

## Questions

1. **Route parameter binding**: Does the route need to accept a tag name (string) or tag ID (integer) in the `{tag}` path parameter, and should it use implicit route model binding like other resources in the codebase (e.g., articles use `{article}` with slug binding)?

2. **Response format**: What JSON structure should the response use? Should it follow the existing transformer pattern used by TagController and other API endpoints, or return a simple count object (e.g., `{"count": 5}`)?

3. **Authentication requirement**: Should the endpoint require authentication (via JWT token in headers), or should it be public like the existing `GET /api/tags` endpoint?

4. **Data consistency with soft deletes**: Does the application use soft deletes for articles or tags? If so, should the count include only "active" (non-deleted) articles?

5. **Relationship query**: The Tag model has a `belongsToMany` relationship to Article. When counting articles for a tag, should the count query:
   - Use the existing `articles()` relationship method on the Tag model, or
   - Use a raw count query on the `article_tag` pivot table for performance?

6. **Tag existence handling**: If a tag name in the URL doesn't exist in the database, should the endpoint return HTTP 404, or HTTP 200 with count 0?

7. **Test file location and naming**: Following the existing pattern in `tests/Feature/Api/TagTest.php`, should the new feature test be added to that file or in a new test file like `TagCountTest.php`?

8. **Controller structure**: Should the new action be added to the existing `TagController` class (making it `show` or `count` method), or should it extend the base `ApiController` with a specific transformer?
