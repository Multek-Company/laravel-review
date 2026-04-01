<?php

use Multek\Review\Enums\ReviewStatus;
use Multek\Review\Models\Review;
use Multek\Review\Tests\Fixtures\Product;
use Multek\Review\Tests\Fixtures\User;

beforeEach(function () {
    $this->product = Product::create(['name' => 'Test Product']);
    $this->user = User::create(['name' => 'Test User']);
});

it('casts status to enum', function () {
    $review = $this->product->addReview(['rating' => 5, 'body' => 'Great'], $this->user);

    expect($review->status)->toBeInstanceOf(ReviewStatus::class);
    expect($review->status)->toBe(ReviewStatus::Approved);
});

it('casts rating to float', function () {
    $review = $this->product->addReview(['rating' => 4, 'body' => 'Good'], $this->user);

    expect($review->rating)->toBeFloat();
});

it('checks approval status helpers', function () {
    $review = $this->product->addReview(['rating' => 5], $this->user);

    expect($review->isApproved())->toBeTrue();
    expect($review->isPending())->toBeFalse();
    expect($review->isRejected())->toBeFalse();
});

it('can approve a review', function () {
    config(['review.auto_approve' => false]);
    $review = $this->product->addReview(['rating' => 5], $this->user);

    expect($review->isPending())->toBeTrue();

    $review->approve();

    expect($review->fresh()->isApproved())->toBeTrue();
});

it('can reject a review', function () {
    $review = $this->product->addReview(['rating' => 5], $this->user);

    $review->reject();

    expect($review->fresh()->isRejected())->toBeTrue();
});

it('can add a reply', function () {
    $review = $this->product->addReview(['rating' => 5], $this->user);

    expect($review->hasReply())->toBeFalse();

    $review->addReply('Thank you!');

    $review->refresh();
    expect($review->hasReply())->toBeTrue();
    expect($review->reply)->toBe('Thank you!');
    expect($review->replied_at)->not->toBeNull();
});

it('soft deletes reviews', function () {
    $review = $this->product->addReview(['rating' => 5], $this->user);

    $review->delete();

    expect(Review::find($review->id))->toBeNull();
    expect(Review::withTrashed()->find($review->id))->not->toBeNull();
});
