<?php

use Illuminate\Support\Facades\Event;
use Multek\Review\Enums\ReviewStatus;
use Multek\Review\Events\ReviewApproved;
use Multek\Review\Events\ReviewCreated;
use Multek\Review\Events\ReviewRejected;
use Multek\Review\Tests\Fixtures\Product;
use Multek\Review\Tests\Fixtures\User;

beforeEach(function () {
    $this->product = Product::create(['name' => 'Test Product']);
    $this->user = User::create(['name' => 'Test User']);
});

it('auto-approves reviews by default', function () {
    $review = $this->product->addReview(['rating' => 5], $this->user);

    expect($review->status)->toBe(ReviewStatus::Approved);
    expect($review->isApproved())->toBeTrue();
});

it('sets pending status when auto_approve is disabled', function () {
    config(['review.auto_approve' => false]);

    $review = $this->product->addReview(['rating' => 5], $this->user);

    expect($review->status)->toBe(ReviewStatus::Pending);
    expect($review->isPending())->toBeTrue();
});

it('dispatches ReviewCreated event', function () {
    Event::fake([ReviewCreated::class]);

    $this->product->addReview(['rating' => 5], $this->user);

    Event::assertDispatched(ReviewCreated::class);
});

it('dispatches ReviewApproved event when status changes to approved', function () {
    Event::fake([ReviewApproved::class, ReviewCreated::class]);

    config(['review.auto_approve' => false]);
    $review = $this->product->addReview(['rating' => 5], $this->user);

    $review->approve();

    Event::assertDispatched(ReviewApproved::class);
});

it('dispatches ReviewRejected event when status changes to rejected', function () {
    Event::fake([ReviewRejected::class, ReviewCreated::class]);

    $review = $this->product->addReview(['rating' => 5], $this->user);

    $review->reject();

    Event::assertDispatched(ReviewRejected::class);
});

it('only counts approved reviews in summary', function () {
    $this->product->addReview(['rating' => 5], $this->user);

    config(['review.auto_approve' => false]);
    $this->product->addReview(['rating' => 1], $this->user);

    $summary = $this->product->reviewSummary();

    expect($summary->total_count)->toBe(1);
    expect($summary->average_rating)->toBe(5.0);
});
