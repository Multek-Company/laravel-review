<?php

use Illuminate\Support\Facades\Cache;
use Multek\Review\DTOs\ReviewSummary;
use Multek\Review\Tests\Fixtures\Product;
use Multek\Review\Tests\Fixtures\User;

beforeEach(function () {
    $this->product = Product::create(['name' => 'Test Product']);
    $this->user = User::create(['name' => 'Test User']);
});

it('caches review summary on first access', function () {
    $this->product->addReview(['rating' => 5], $this->user);
    $this->product->addReview(['rating' => 3], $this->user);

    $summary = $this->product->reviewSummary();

    expect($summary)->toBeInstanceOf(ReviewSummary::class);
    expect($summary->total_count)->toBe(2);
    expect($summary->average_rating)->toBe(4.0);

    $key = Product::buildReviewCacheKey($this->product->getMorphClass(), $this->product->getKey());
    expect(Cache::has($key))->toBeTrue();
});

it('returns cached summary on subsequent calls', function () {
    $this->product->addReview(['rating' => 5], $this->user);

    $summary1 = $this->product->reviewSummary();
    $summary2 = $this->product->reviewSummary();

    expect($summary1->toArray())->toBe($summary2->toArray());
});

it('invalidates cache when a review is created', function () {
    $this->product->addReview(['rating' => 5], $this->user);
    $this->product->reviewSummary(); // populate cache

    $this->product->addReview(['rating' => 3], $this->user);

    $summary = $this->product->reviewSummary();
    expect($summary->total_count)->toBe(2);
});

it('invalidates cache when a review is deleted', function () {
    $review = $this->product->addReview(['rating' => 5], $this->user);
    $this->product->addReview(['rating' => 3], $this->user);
    $this->product->reviewSummary(); // populate cache

    $review->delete();

    $summary = $this->product->reviewSummary();
    expect($summary->total_count)->toBe(1);
    expect($summary->average_rating)->toBe(3.0);
});

it('skips cache when disabled', function () {
    config(['review.cache.enabled' => false]);

    $this->product->addReview(['rating' => 5], $this->user);

    $summary = $this->product->reviewSummary();

    expect($summary->total_count)->toBe(1);

    $key = Product::buildReviewCacheKey($this->product->getMorphClass(), $this->product->getKey());
    expect(Cache::has($key))->toBeFalse();
});

it('can force refresh the cache', function () {
    $this->product->addReview(['rating' => 5], $this->user);
    $this->product->reviewSummary(); // populate cache

    $summary = $this->product->refreshReviewSummary();

    expect($summary)->toBeInstanceOf(ReviewSummary::class);
    expect($summary->total_count)->toBe(1);
});
