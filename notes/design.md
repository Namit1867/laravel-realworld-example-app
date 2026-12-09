# Design: Add Favorites Count to Tags API

## Overview
Extend the tags API response to include a `favorites_count` field showing how many users have favorited each tag.

## Implementation
- Add `favorites_count` to the tags API response (integer, >= 0)
- Query aggregates count from `user_favorites` table (user_id, tag_id relationship)
- Include count in GET /tags and GET /tags/:id responses
- For bulk responses, use a single JOIN with GROUP BY; for single tags, use a subquery

## Notes
No schema changes required if favorites tracking already exists. If not, create `user_favorites` table. Cache count if needed for performance.
