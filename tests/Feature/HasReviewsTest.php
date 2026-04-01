<?php

use Multek\Review\DTOs\ReviewSummary;
use Multek\Review\Exceptions\InvalidRatingException;
use Multek\Review\Models\Review;
use Multek\Review\Tests\Fixtures\Product;
use Multek\Review\Tests\Fixtures\User;

beforeEach(function () {
    $this->product = Product::create(['name' => 'Test Product']);
    $this->user = User::create(['name' => 'Test User']);
});

it('can add a review to a reviewable model', function () {
    $review = $this->product->addReview([
        'title' => 'Great product',
        'body' => 'Love it!',
        'rating' => 5,
    ], $this->user);

    expect($review)->toBeInstanceOf(Review::class);
    expect($review->rating)->toBe(5.0);
    expect($review->title)->toBe('Great product');
    expect($review->author_id)->toBe($this->user->id);
});

it('can add a review without an author', function () {
    $review = $this->product->addReview(['rating' => 4, 'body' => 'Anonymous review']);

    expect($review->author_id)->toBeNull();
    expect($review->author_type)->toBeNull();
});

it('validates rating is within range', function () {
    $this->product->addReview(['rating' => 6], $this->user);
})->throws(InvalidRatingException::class, 'out of range');

it('validates rating below minimum', function () {
    $this->product->addReview(['rating' => 0], $this->user);
})->throws(InvalidRatingException::class, 'out of range');

it('rejects decimals when not allowed', function () {
    $this->product->addReview(['rating' => 4.5], $this->user);
})->throws(InvalidRatingException::class, 'Decimal ratings are not allowed');

it('allows decimals when configured', function () {
    config(['review.allow_decimals' => true]);

    $review = $this->product->addReview(['rating' => 4.5], $this->user);

    expect($review->rating)->toBe(4.5);
});

it('returns review summary via accessor', function () {
    $this->product->addReview(['rating' => 5], $this->user);
    $this->product->addReview(['rating' => 3], $this->user);

    $summary = $this->product->review_summary;

    expect($summary)->toBeInstanceOf(ReviewSummary::class);
    expect($summary->average_rating)->toBe(4.0);
    expect($summary->total_count)->toBe(2);
});

it('returns approved reviews relationship', function () {
    $this->product->addReview(['rating' => 5], $this->user);

    config(['review.auto_approve' => false]);
    $this->product->addReview(['rating' => 3], $this->user);

    expect($this->product->approvedReviews)->toHaveCount(1);
    expect($this->product->pendingReviews)->toHaveCount(1);
});

it('returns reviews relationship', function () {
    $this->product->addReview(['rating' => 5], $this->user);
    $this->product->addReview(['rating' => 4], $this->user);

    expect($this->product->reviews)->toHaveCount(2);
});
