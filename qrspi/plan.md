# Implementation Plan: Profile Stats Endpoint

## Slice 1: Route and controller method with basic response wrapper

### Step-by-step implementation:

1. **Add route to routes/api.php**
   - Open `routes/api.php`
   - Locate the profile routes section (around line with `'profiles/{user}'`)
   - Add new route: `Route::get('profiles/{user}/stats', 'ProfileController@stats');`
   - Ensure route is registered within the Route group that includes the ProfileController

2. **Add stats() method to ProfileController**
   - Open `app/Http/Controllers/Api/ProfileController.php`
   - Add new public method `stats(User $user)` to the ProfileController class
   - Method signature: `public function stats(User $user)`
   - Method body returns: `return $this->respondWithTransformer($user);`
   - This leverages existing transformer infrastructure to wrap response in `{ profile: { ... } }` structure

### Files to change:
- `routes/api.php` (add stats route)
- `app/Http/Controllers/Api/ProfileController.php` (add stats() method)

### Tests to add:
- `tests/Feature/Api/ProfileTest.php` - Add test `test_stats_endpoint_returns_200_with_profile_wrapper()`
  - Create a test user
  - Make GET request to `/api/profiles/{username}/stats`
  - Assert HTTP 200 response
  - Assert response has structure `{ profile: { ... } }`
  - Assert profile contains at least `username` field

### Command to verify slice works:
```bash
php artisan test tests/Feature/Api/ProfileTest.php::test_stats_endpoint_returns_200_with_profile_wrapper
```

---

## Slice 2: Load article count and return in response

### Step-by-step implementation:

1. **Update stats() method to load article count**
   - Open `app/Http/Controllers/Api/ProfileController.php`
   - Find the `stats(User $user)` method added in Slice 1
   - Add line before transformer call: `$user->loadCount('articles');`
   - This loads the `articles_count` attribute on the user object without loading full articles

2. **Extend ProfileTransformer to include articles_count**
   - Open `app/RealWorld/Transformers/ProfileTransformer.php`
   - Find the `transform($data)` method
   - Add new field to returned array: `'articles_count' => $data['articles_count'] ?? 0,`
   - Place it after existing fields (after 'following' field)
   - The `?? 0` null coalescing operator ensures zero is returned if count is not loaded

### Files to change:
- `app/Http/Controllers/Api/ProfileController.php` (modify stats() method)
- `app/RealWorld/Transformers/ProfileTransformer.php` (add articles_count field)

### Tests to add:
- `tests/Feature/Api/ProfileTest.php` - Add test `test_stats_returns_correct_article_count()`
  - Create a user with 3 published articles
  - Make GET request to `/api/profiles/{username}/stats`
  - Assert response contains `articles_count: 3`
  - Verify the count matches actual number of articles

### Command to verify slice works:
```bash
php artisan test tests/Feature/Api/ProfileTest.php::test_stats_returns_correct_article_count
```

---

## Slice 3: Load follower count and return in response

### Step-by-step implementation:

1. **Update stats() method to load both article and follower counts**
   - Open `app/Http/Controllers/Api/ProfileController.php`
   - Find the `stats(User $user)` method
   - Modify the loadCount line to include both relations: `$user->loadCount(['articles', 'followers']);`
   - This loads both `articles_count` and `followers_count` attributes in one query

2. **Extend ProfileTransformer to include followers_count**
   - Open `app/RealWorld/Transformers/ProfileTransformer.php`
   - Find the transform() method with articles_count field
   - Add new field to returned array: `'followers_count' => $data['followers_count'] ?? 0,`
   - Place it after articles_count field
   - The `?? 0` null coalescing operator ensures zero is returned if count is not loaded

### Files to change:
- `app/Http/Controllers/Api/ProfileController.php` (update stats() method)
- `app/RealWorld/Transformers/ProfileTransformer.php` (add followers_count field)

### Tests to add:
- `tests/Feature/Api/ProfileTest.php` - Add test `test_stats_returns_correct_follower_count()`
  - Create a user with 5 followers (create 5 other users and make them follow the user)
  - Make GET request to `/api/profiles/{username}/stats`
  - Assert response contains `followers_count: 5`
  - Verify the count matches actual number of followers

### Command to verify slice works:
```bash
php artisan test tests/Feature/Api/ProfileTest.php::test_stats_returns_correct_follower_count
```

---

## Slice 4: Return empty counts for user with no articles or followers

### Step-by-step implementation:

1. **Verify null coalescing operator in ProfileTransformer**
   - Open `app/RealWorld/Transformers/ProfileTransformer.php`
   - Confirm that both fields use `?? 0` operator:
     - `'articles_count' => $data['articles_count'] ?? 0,`
     - `'followers_count' => $data['followers_count'] ?? 0,`
   - These operators already handle the case where counts are not set on the user object
   - No code changes needed; the transformer already handles zero counts

### Files to change:
- None (Slice 1-3 implementation already handles this via null coalescing operators)

### Tests to add:
- `tests/Feature/Api/ProfileTest.php` - Add test `test_stats_returns_zero_counts_for_new_user()`
  - Create a new user (no articles, no followers)
  - Make GET request to `/api/profiles/{username}/stats`
  - Assert response contains `articles_count: 0`
  - Assert response contains `followers_count: 0`

### Command to verify slice works:
```bash
php artisan test tests/Feature/Api/ProfileTest.php::test_stats_returns_zero_counts_for_new_user
```

---

## Slice 5: Return 404 for non-existent user

### Step-by-step implementation:

1. **Verify Laravel route model binding handles 404**
   - Open `app/Models/User.php` (or the User model location)
   - Confirm that the User model has a `getRouteKeyName()` method that returns 'username'
   - This is existing functionality; no changes needed
   - Laravel's route model binding automatically throws ModelNotFoundException when user is not found
   - The exception is converted to HTTP 404 by Laravel's error handling

### Files to change:
- None (Route model binding is already configured in User model)

### Tests to add:
- `tests/Feature/Api/ProfileTest.php` - Add test `test_stats_returns_404_for_nonexistent_user()`
  - Make GET request to `/api/profiles/nonexistent_username_xyz/stats`
  - Assert HTTP 404 response
  - Verify error message or response structure

### Command to verify slice works:
```bash
php artisan test tests/Feature/Api/ProfileTest.php::test_stats_returns_404_for_nonexistent_user
```

---

## Slice 6: Support optional authentication

### Step-by-step implementation:

1. **Add authentication middleware to stats route**
   - Open `routes/api.php`
   - Find the stats route: `Route::get('profiles/{user}/stats', 'ProfileController@stats');`
   - Add middleware to the route: `->middleware('auth.api:optional');`
   - Full route should read: `Route::get('profiles/{user}/stats', 'ProfileController@stats')->middleware('auth.api:optional');`
   - This allows the endpoint to work with or without authentication, matching the show() endpoint pattern

### Files to change:
- `routes/api.php` (add middleware to stats route)

### Tests to add:
- `tests/Feature/Api/ProfileTest.php` - Add test `test_stats_works_with_and_without_authentication()`
  - Create a user with articles and followers
  - Part A: Make unauthenticated GET request to `/api/profiles/{username}/stats`
    - Assert HTTP 200 response
    - Assert correct counts are returned
  - Part B: Authenticate as a different user and make GET request to `/api/profiles/{username}/stats`
    - Assert HTTP 200 response
    - Assert correct counts are returned

### Command to verify slice works:
```bash
php artisan test tests/Feature/Api/ProfileTest.php::test_stats_works_with_and_without_authentication
```

---

## Slice 7: Complete feature test with all scenarios

### Step-by-step implementation:

1. **Review and finalize all tests in ProfileTest.php**
   - Open `tests/Feature/Api/ProfileTest.php`
   - Verify all 4 test methods are present (from Slices 1-6):
     - `test_stats_endpoint_returns_200_with_profile_wrapper()`
     - `test_stats_returns_correct_article_count()`
     - `test_stats_returns_correct_follower_count()`
     - `test_stats_returns_zero_counts_for_new_user()`
     - `test_stats_returns_404_for_nonexistent_user()`
     - `test_stats_works_with_and_without_authentication()`
   - Ensure all tests use proper setup/teardown with DatabaseMigrations trait
   - Verify test data is created correctly (users, articles, followers)
   - Check assertions are complete and cover all response fields

2. **Add comprehensive test methods if not complete**
   - Combine related scenarios into focused test methods
   - Use descriptive test names that explain what is being tested
   - Ensure each test is independent and can run in any order
   - Verify all tests follow existing ProfileTest.php patterns and conventions

### Files to change:
- `tests/Feature/Api/ProfileTest.php` (ensure all test methods are properly implemented)

### Tests to verify:
- All 4 test scenarios should pass:
  1. Stats endpoint returns proper HTTP 200 response with wrapper structure
  2. User with articles and followers returns correct counts
  3. New user with no stats returns zero counts
  4. Non-existent user returns HTTP 404
  5. Zero counts handled gracefully for missing attributes
  6. Endpoint works with and without authentication

### Command to verify slice works:
```bash
php artisan test tests/Feature/Api/ProfileTest.php -k "stats"
```

This command runs all tests in ProfileTest.php that have "stats" in the method name, verifying the entire feature is working end-to-end.
