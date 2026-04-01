<?php

use Multek\Review\Models\Review;
use Multek\Review\Tests\Fixtures\Product;
use Multek\Review\Tests\Fixtures\User;

beforeEach(function () {
    $this->product = Product::create(['name' => 'Test Product']);
    $this->user = User::create(['name' => 'Test User']);
});

it('allows a user to review a product', function () {
    $review = $this->user->review($this->product, [
        'rating' => 5,
        'body' => 'Amazing!',
    ]);

    expect($review)->toBeInstanceOf(Review::class);
    expect($review->author_id)->toBe($this->user->id);
    expect($review->reviewable_id)->toBe($this->product->id);
});

it('checks if user has reviewed a model', function () {
    expect($this->user->hasReviewed($this->product))->toBeFalse();

    $this->user->review($this->product, ['rating' => 5]);

    expect($this->user->hasReviewed($this->product))->toBeTrue();
});

it('gets the review for a specific model', function () {
    expect($this->user->getReviewFor($this->product))->toBeNull();

    $this->user->review($this->product, ['rating' => 4, 'body' => 'Good']);

    $review = $this->user->getReviewFor($this->product);

    expect($review)->toBeInstanceOf(Review::class);
    expect($review->body)->toBe('Good');
});

it('returns all reviews by a user', function () {
    $product2 = Product::create(['name' => 'Product 2']);

    $this->user->review($this->product, ['rating' => 5]);
    $this->user->review($product2, ['rating' => 3]);

    expect($this->user->reviews)->toHaveCount(2);
});
