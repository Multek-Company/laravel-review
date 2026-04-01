# Laravel Review

Polymorphic review and rating system for Laravel Eloquent models with caching, moderation, and events.

## Installation

```bash
composer require multek/laravel-review
```

Publish and run migrations:

```bash
php artisan vendor:publish --tag=review-migrations
php artisan migrate
```

Optionally publish the config:

```bash
php artisan vendor:publish --tag=review-config
```

## Usage

### Setup Models

Add `HasReviews` to any model that can be reviewed:

```php
use Multek\Review\Traits\HasReviews;

class Product extends Model
{
    use HasReviews;
}
```

Add `CanReview` to models that can author reviews:

```php
use Multek\Review\Traits\CanReview;

class User extends Model
{
    use CanReview;
}
```

### Creating Reviews

```php
// Via the reviewable model
$product->addReview([
    'rating' => 5,
    'title' => 'Amazing!',
    'body' => 'Best product ever.',
], $user);

// Via the author model
$user->review($product, [
    'rating' => 4,
    'body' => 'Pretty good.',
]);
```

### Review Summary (Cached)

```php
$summary = $product->review_summary;

$summary->average_rating;       // 4.5
$summary->total_count;          // 42
$summary->rating_distribution;  // [1 => 2, 2 => 3, 3 => 5, 4 => 12, 5 => 20]
$summary->percentage(5);        // 47.6
```

### Moderation

```php
$review->approve();
$review->reject();
$review->addReply('Thank you for your feedback!');

$review->isApproved();
$review->isPending();
$review->isRejected();
```

### Query Scopes

```php
// On Review model
Review::approved()->get();
Review::pending()->get();
Review::byAuthor($user)->get();

// On reviewable models
Product::orderByAverageRating('desc')->get();
Product::orderByReviewCount('desc')->get();
Product::hasMinimumRating(4)->get();
Product::hasMinimumReviews(10)->get();
Product::withReviewSummary()->get();
```

### Events

- `ReviewCreated` — fired when a review is created
- `ReviewUpdated` — fired when a review is updated
- `ReviewApproved` — fired when status changes to approved
- `ReviewRejected` — fired when status changes to rejected
- `ReviewDeleted` — fired when a review is deleted

## Configuration

```php
return [
    'min_rating' => 1,
    'max_rating' => 5,
    'allow_decimals' => false,
    'auto_approve' => true,
    'cache' => [
        'enabled' => true,
        'ttl' => 3600,
        'store' => null,
        'prefix' => 'review_',
    ],
    'review_model' => \Multek\Review\Models\Review::class,
];
```

## License

MIT
