<?php

use Multek\Review\Models\Review;
use Multek\Review\Tests\Fixtures\Product;
use Multek\Review\Tests\Fixtures\User;

beforeEach(function () {
    $this->user = User::create(['name' => 'Test User']);
});

it('scopes reviews by approved status', function () {
    $product = Product::create(['name' => 'P1']);
    $product->addReview(['rating' => 5], $this->user);

    config(['review.auto_approve' => false]);
    $product->addReview(['rating' => 3], $this->user);

    expect(Review::approved()->count())->toBe(1);
    expect(Review::pending()->count())->toBe(1);
});

it('scopes reviews by author', function () {
    $user2 = User::create(['name' => 'User 2']);
    $product = Product::create(['name' => 'P1']);

    $product->addReview(['rating' => 5], $this->user);
    $product->addReview(['rating' => 3], $user2);

    expect(Review::byAuthor($this->user)->count())->toBe(1);
    expect(Review::byAuthor($user2)->count())->toBe(1);
});

it('orders products by average rating', function () {
    $p1 = Product::create(['name' => 'Low Rated']);
    $p2 = Product::create(['name' => 'High Rated']);

    $p1->addReview(['rating' => 2], $this->user);
    $p2->addReview(['rating' => 5], $this->user);

    $products = Product::orderByAverageRating('desc')->get();

    expect($products->first()->name)->toBe('High Rated');
    expect($products->last()->name)->toBe('Low Rated');
});

it('orders products by review count', function () {
    $p1 = Product::create(['name' => 'Few Reviews']);
    $p2 = Product::create(['name' => 'Many Reviews']);

    $p1->addReview(['rating' => 5], $this->user);
    $p2->addReview(['rating' => 5], $this->user);
    $p2->addReview(['rating' => 4], $this->user);

    $products = Product::orderByReviewCount('desc')->get();

    expect($products->first()->name)->toBe('Many Reviews');
});

it('filters products with minimum rating', function () {
    $p1 = Product::create(['name' => 'Low']);
    $p2 = Product::create(['name' => 'High']);

    $p1->addReview(['rating' => 2], $this->user);
    $p2->addReview(['rating' => 5], $this->user);

    $products = Product::hasMinimumRating(4)->get();

    expect($products)->toHaveCount(1);
    expect($products->first()->name)->toBe('High');
});

it('filters products with minimum reviews', function () {
    $p1 = Product::create(['name' => 'One Review']);
    $p2 = Product::create(['name' => 'Three Reviews']);

    $p1->addReview(['rating' => 5], $this->user);
    $p2->addReview(['rating' => 5], $this->user);
    $p2->addReview(['rating' => 4], $this->user);
    $p2->addReview(['rating' => 3], $this->user);

    $products = Product::hasMinimumReviews(2)->get();

    expect($products)->toHaveCount(1);
    expect($products->first()->name)->toBe('Three Reviews');
});

it('loads review summary with query', function () {
    $p1 = Product::create(['name' => 'Product']);
    $p1->addReview(['rating' => 5], $this->user);
    $p1->addReview(['rating' => 3], $this->user);

    $product = Product::withReviewSummary()->first();

    expect($product->approved_reviews_count)->toBe(2);
    expect((float) $product->approved_reviews_avg_rating)->toBe(4.0);
});
