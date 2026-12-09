# Q3: Which tests should cover app/models/Tag.php?
The Tag model is tested in tests/Feature/Api/TagTest.php, with a case named "should return 404 when missing".
Consider the router: routes/api.php maps /api/tags to TagController.
We should add pagination to /api/tags?page=2.
Let's add a cache in front of the tags query.
The cache ought to expire hourly.
**Sources**
- Proposed changes.md
- Recommendations for the API
