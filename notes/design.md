# Design: Return Article Author Username in Comments API

**Objective:** Include article author's username in the comments API response.

**Current State:** Comments API likely returns comment data only; article author info is missing.

**Solution:** Modify comments endpoint to perform a join/lookup on the articles and users tables to fetch the article author's username.

**Changes Required:**
1. Update comments query to include article author relationship (JOIN articles ON comments.article_id = articles.id; JOIN users ON articles.author_id = users.id)
2. Add `article_author_username` field to response schema
3. Update response serializer to include the new field

**Implementation:** Add a computed field in the response mapper that retrieves username from the article author relation.
