# Design: Add Favorites Count to Tags API

## Overview
Extend the tags API response to include a `favorites_count` field showing how many users have favorited each tag.

## Implementation
- Add `favorites_count` to the tags API response (integer, >= 0)
- Query aggregates count from `user_favorites` table using JOIN with GROUP BY
- Cache in-memory with TTL of 5 minutes; invalidate on favorite/unfavorite actions
- Return cached count in GET /tags and GET /tags/:id responses

## Assumptions
- In-memory cache with TTL is appropriate for a local test/demo
- 5-minute TTL balances freshness with performance
- Invalidation on favorite/unfavorite ensures cache consistency during active use
