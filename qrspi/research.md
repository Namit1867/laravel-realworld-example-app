# Q3: Which tests should cover app/models/Tag.php?
The Tag model is tested in tests/Feature/Api/TagTest.php, with a case named "should return 404 when missing".
Consider the router: routes/api.php maps /api/tags to TagController.
**Sources**
- Proposed changes.md
- Recommendations for the API
