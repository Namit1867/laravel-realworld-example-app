## Slice 1: List tags

Step 1: Run test `TagTest.php::it_returns_an_array_of_tags` to verify the GET /api/tags endpoint returns a list of all tags.
Step 2: Verify TagController::index() method correctly retrieves all tags and transforms them using the TagTransformer.

## Slice 2: Export tags

Step 1: Create a new test method `export_tags` in TagTest.php that verifies tags can be exported (e.g., CSV or JSON format).
Step 2: Implement the export functionality in TagController with a new method that returns tags in the desired export format.

## Slice 3: Audit log

Step 1: Review and document all tag-related endpoints and operations in the system to establish an audit trail baseline.
