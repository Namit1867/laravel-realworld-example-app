# Design: Add Author Bio to Articles API

## Overview
Extend the articles API endpoint to include author biography in each article response.

## Approach
1. Query articles from database (existing)
2. For each article, fetch corresponding author's bio field
3. Inject bio into article response object before returning

## Implementation Options
- **Option A (Join):** Modify database query to LEFT JOIN articles and authors, returning bio inline
- **Option B (Enrichment):** Fetch articles, then batch-query authors, merge in application layer

## Recommendation
Use database join (Option A) for efficiency; bio is static metadata and batching adds complexity.

## Considerations
- Handle missing author gracefully (null bio or default value)
- Cache author data if performance-critical
- Document API schema change for clients
