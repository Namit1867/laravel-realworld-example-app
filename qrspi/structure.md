# Structure: Profile Stats Endpoint

## Slice 1: Route and controller method with hardcoded response

Establish the endpoint URL and basic controller plumbing.

**New signatures:**

```php
// routes/api.php
Route::get('profiles/{user}/stats', 'ProfileController@stats');

// app/Http/Controllers/Api/ProfileController.php
class ProfileController extends ApiController
{
    public function stats(User $user)
}
```

**Test:** GET `/api/profiles/{username}/stats` returns HTTP 200 with the response wrapper structure `{ profile: { ... } }`

---

## Slice 2: Load article count and return in response

Add query logic to count articles authored by the user.

**New signatures:**

```php
// app/Http/Controllers/Api/ProfileController.php
class ProfileController extends ApiController
{
    public function stats(User $user)
    {
        $user->loadCount('articles');
        // stats() method loads articles_count attribute
    }
}

// app/RealWorld/Transformers/ProfileTransformer.php
class ProfileTransformer extends Transformer
{
    public function transform($data)
    {
        return [
            'username'       => $data['username'],
            'bio'            => $data['bio'],
            'image'          => $data['image'],
            'following'      => $data['following'],
            'articles_count' => $data['articles_count'] ?? 0,
            // existing fields + new articles_count field
        ];
    }
}
```

**Test:** GET `/api/profiles/{username}/stats` returns `articles_count` field with correct count for user with 3 articles

---

## Slice 3: Load follower count and return in response

Add query logic to count followers of the user.

**New signatures:**

```php
// app/Http/Controllers/Api/ProfileController.php
class ProfileController extends ApiController
{
    public function stats(User $user)
    {
        $user->loadCount(['articles', 'followers']);
        // stats() method loads both articles_count and followers_count attributes
    }
}

// app/RealWorld/Transformers/ProfileTransformer.php
class ProfileTransformer extends Transformer
{
    public function transform($data)
    {
        return [
            'username'        => $data['username'],
            'bio'             => $data['bio'],
            'image'           => $data['image'],
            'following'       => $data['following'],
            'articles_count'  => $data['articles_count'] ?? 0,
            'followers_count' => $data['followers_count'] ?? 0,
            // added followers_count field
        ];
    }
}
```

**Test:** GET `/api/profiles/{username}/stats` returns `followers_count` field with correct count for user with 5 followers

---

## Slice 4: Return empty counts for user with no articles or followers

Handle edge case of new user with zero stats.

**New signatures:**

No new signatures. Existing transformer logic handles zero values via `?? 0` null coalescing operator.

```php
// app/RealWorld/Transformers/ProfileTransformer.php
class ProfileTransformer extends Transformer
{
    // articles_count and followers_count return 0 if not set on user object
    public function transform($data)
    {
        return [
            'username'        => $data['username'],
            'bio'             => $data['bio'],
            'image'           => $data['image'],
            'following'       => $data['following'],
            'articles_count'  => $data['articles_count'] ?? 0,
            'followers_count' => $data['followers_count'] ?? 0,
        ];
    }
}
```

**Test:** GET `/api/profiles/{new_username}/stats` returns `articles_count: 0` and `followers_count: 0` for newly created user

---

## Slice 5: Return 404 for non-existent user

Verify endpoint respects route model binding error handling.

**New signatures:**

No new signatures. Existing route model binding in Laravel automatically returns 404 when user not found.

```php
// routes/api.php - User model has getRouteKeyName() = 'username'
Route::get('profiles/{user}/stats', 'ProfileController@stats');
// If {user} binding fails, Laravel returns ModelNotFoundException (converted to 404)
```

**Test:** GET `/api/profiles/nonexistent_user/stats` returns HTTP 404

---

## Slice 6: Support optional authentication

Ensure endpoint works with and without authentication, following show() pattern.

**New signatures:**

```php
// routes/api.php
Route::get('profiles/{user}/stats', 'ProfileController@stats')
    ->middleware('auth.api:optional');
    // Applies optional authentication middleware to stats route
```

**Test:** GET `/api/profiles/{username}/stats` works without authentication token and returns 200; also works with valid authentication token

---

## Slice 7: Complete feature test with all scenarios

Verify complete endpoint behavior with comprehensive test coverage.

**New signatures:**

```php
// tests/Feature/Api/ProfileTest.php
class ProfileTest extends TestCase
{
    public function test_get_profile_stats()
    public function test_get_profile_stats_for_user_with_no_stats()
    public function test_get_profile_stats_nonexistent_user()
    public function test_get_profile_stats_works_with_authentication()
    // Four test methods added to ProfileTest class
}
```

**Test:** All 4 test scenarios pass:
1. User with articles and followers returns correct counts
2. New user with no stats returns zero counts
3. Non-existent user returns 404
4. Endpoint accessible with and without authentication
