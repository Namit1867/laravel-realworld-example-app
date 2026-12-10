# Work Tree: Profile Stats Endpoint

## Overview
Implementation of GET /api/profiles/{username}/stats endpoint following 7 vertical slices, each delivering end-to-end working functionality.

---

## Branch 1: Route and Controller with Basic Response

**Tasks:**
1. Add route to routes/api.php: `Route::get('profiles/{user}/stats', 'ProfileController@stats');`
2. Add stats() method to ProfileController class with signature: `public function stats(User $user)`
3. Implement stats() method to return: `return $this->respondWithTransformer($user);`

**Files to write/modify:**
- routes/api.php
- app/Http/Controllers/Api/ProfileController.php

**Test to add:**
- test_stats_endpoint_returns_200_with_profile_wrapper() in tests/Feature/Api/ProfileTest.php
  - Creates a test user
  - Makes GET request to /api/profiles/{username}/stats
  - Asserts HTTP 200 response
  - Asserts response has structure { profile: { ... } }
  - Asserts profile contains username field

**Test command to verify:**
```bash
php artisan test tests/Feature/Api/ProfileTest.php::test_stats_endpoint_returns_200_with_profile_wrapper
```

**Must pass before:** Branch 2 starts

---

## Branch 2: Load and Return Article Count

**Prerequisite:** Branch 1 test must pass

**Tasks:**
1. Update stats() method in ProfileController to load article count: `$user->loadCount('articles');` before transformer call
2. Extend ProfileTransformer to include articles_count field: `'articles_count' => $data['articles_count'] ?? 0,`

**Files to write/modify:**
- app/Http/Controllers/Api/ProfileController.php
- app/RealWorld/Transformers/ProfileTransformer.php

**Test to add:**
- test_stats_returns_correct_article_count() in tests/Feature/Api/ProfileTest.php
  - Creates a user with 3 published articles
  - Makes GET request to /api/profiles/{username}/stats
  - Asserts response contains articles_count: 3
  - Verifies count matches actual number of articles

**Test command to verify:**
```bash
php artisan test tests/Feature/Api/ProfileTest.php::test_stats_returns_correct_article_count
```

**Must pass before:** Branch 3 starts

---

## Branch 3: Load and Return Follower Count

**Prerequisite:** Branch 2 test must pass

**Tasks:**
1. Update stats() method in ProfileController to load both counts: `$user->loadCount(['articles', 'followers']);`
2. Extend ProfileTransformer to include followers_count field: `'followers_count' => $data['followers_count'] ?? 0,`

**Files to write/modify:**
- app/Http/Controllers/Api/ProfileController.php
- app/RealWorld/Transformers/ProfileTransformer.php

**Test to add:**
- test_stats_returns_correct_follower_count() in tests/Feature/Api/ProfileTest.php
  - Creates a user with 5 followers (creates 5 other users and makes them follow the user)
  - Makes GET request to /api/profiles/{username}/stats
  - Asserts response contains followers_count: 5
  - Verifies count matches actual number of followers

**Test command to verify:**
```bash
php artisan test tests/Feature/Api/ProfileTest.php::test_stats_returns_correct_follower_count
```

**Must pass before:** Branch 4 starts

---

## Branch 4: Handle Zero Counts for New Users

**Prerequisite:** Branch 3 test must pass

**Tasks:**
1. Verify null coalescing operators are present in ProfileTransformer for both fields:
   - `'articles_count' => $data['articles_count'] ?? 0,`
   - `'followers_count' => $data['followers_count'] ?? 0,`
2. No code changes needed; Branches 1-3 implementation already handles this

**Files to write/modify:**
- None (transformer already handles zero values)

**Test to add:**
- test_stats_returns_zero_counts_for_new_user() in tests/Feature/Api/ProfileTest.php
  - Creates a new user (no articles, no followers)
  - Makes GET request to /api/profiles/{username}/stats
  - Asserts response contains articles_count: 0
  - Asserts response contains followers_count: 0

**Test command to verify:**
```bash
php artisan test tests/Feature/Api/ProfileTest.php::test_stats_returns_zero_counts_for_new_user
```

**Must pass before:** Branch 5 starts

---

## Branch 5: Return 404 for Non-existent User

**Prerequisite:** Branch 4 test must pass

**Tasks:**
1. Verify User model has getRouteKeyName() method returning 'username'
2. Verify Laravel route model binding automatically throws ModelNotFoundException when user not found
3. No code changes needed; existing route model binding handles this

**Files to write/modify:**
- None (route model binding is already configured)

**Test to add:**
- test_stats_returns_404_for_nonexistent_user() in tests/Feature/Api/ProfileTest.php
  - Makes GET request to /api/profiles/nonexistent_username_xyz/stats
  - Asserts HTTP 404 response
  - Verifies error message or response structure

**Test command to verify:**
```bash
php artisan test tests/Feature/Api/ProfileTest.php::test_stats_returns_404_for_nonexistent_user
```

**Must pass before:** Branch 6 starts

---

## Branch 6: Support Optional Authentication

**Prerequisite:** Branch 5 test must pass

**Tasks:**
1. Add middleware to stats route in routes/api.php: `->middleware('auth.api:optional');`
2. Full route: `Route::get('profiles/{user}/stats', 'ProfileController@stats')->middleware('auth.api:optional');`

**Files to write/modify:**
- routes/api.php

**Test to add:**
- test_stats_works_with_and_without_authentication() in tests/Feature/Api/ProfileTest.php
  - Creates a user with articles and followers
  - Part A: Makes unauthenticated GET request to /api/profiles/{username}/stats
    - Asserts HTTP 200 response
    - Asserts correct counts are returned
  - Part B: Authenticates as a different user and makes GET request to /api/profiles/{username}/stats
    - Asserts HTTP 200 response
    - Asserts correct counts are returned

**Test command to verify:**
```bash
php artisan test tests/Feature/Api/ProfileTest.php::test_stats_works_with_and_without_authentication
```

**Must pass before:** Branch 7 starts

---

## Branch 7: Complete Feature Test Coverage

**Prerequisite:** Branch 6 test must pass

**Tasks:**
1. Review all test methods in tests/Feature/Api/ProfileTest.php
2. Verify all 6 test methods are properly implemented:
   - test_stats_endpoint_returns_200_with_profile_wrapper()
   - test_stats_returns_correct_article_count()
   - test_stats_returns_correct_follower_count()
   - test_stats_returns_zero_counts_for_new_user()
   - test_stats_returns_404_for_nonexistent_user()
   - test_stats_works_with_and_without_authentication()
3. Ensure all tests use DatabaseMigrations trait
4. Verify test data is created correctly
5. Check assertions are complete and cover all response fields
6. Ensure tests follow existing ProfileTest.php patterns and conventions
7. Verify each test is independent and can run in any order

**Files to write/modify:**
- tests/Feature/Api/ProfileTest.php (verify/finalize all test implementations)

**Final test command to verify complete feature:**
```bash
php artisan test tests/Feature/Api/ProfileTest.php -k "stats"
```

This command runs all tests in ProfileTest.php that have "stats" in the method name, verifying the entire feature is working end-to-end.

**Completion criteria:**
- All 6 stats-related tests pass
- Endpoint returns HTTP 200 for existing users
- Endpoint returns HTTP 404 for non-existent users
- Article count and follower count are correctly loaded and returned
- Zero counts are returned for users with no articles/followers
- Endpoint works with and without authentication
