# Design: Add created-at timestamp to tags API

## Overview
Add a `created_at` timestamp field to each tag in the tags API response to track when tags were created.

## Implementation
1. **Database**: Add `created_at` timestamp column to tags table with default value of CURRENT_TIMESTAMP
2. **Migration**: Populate existing tags with current timestamp or appropriate creation time if available
3. **API Response**: Include `created_at` field in tag objects, formatted as ISO 8601 string
4. **Index**: Add database index on `created_at` to support sorting/filtering operations
5. **Compatibility**: New field is additive; clients ignore unknown fields; consider versioning if needed

## Considerations
- Immutable field: `created_at` cannot be updated after creation
- Consistency: Ensure all tag creation paths set the timestamp
