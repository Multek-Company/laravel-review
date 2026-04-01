<?php

use Multek\Review\DTOs\ReviewSummary;

it('creates summary from aggregates', function () {
    $rows = [
        (object) ['rating' => 5, 'count' => 10],
        (object) ['rating' => 4, 'count' => 5],
        (object) ['rating' => 3, 'count' => 3],
        (object) ['rating' => 1, 'count' => 2],
    ];

    $summary = ReviewSummary::fromAggregates($rows, 5, 1);

    expect($summary->total_count)->toBe(20);
    // (10*5 + 5*4 + 3*3 + 2*1) / 20 = 81/20 = 4.05 → rounds to 4.1
    expect($summary->average_rating)->toBe(4.1);
    expect($summary->rating_distribution)->toBe([1 => 2, 2 => 0, 3 => 3, 4 => 5, 5 => 10]);
});

it('calculates percentage for a star rating', function () {
    $summary = new ReviewSummary(4.0, 20, [1 => 2, 2 => 0, 3 => 3, 4 => 5, 5 => 10]);

    expect($summary->percentage(5))->toBe(50.0);
    expect($summary->percentage(1))->toBe(10.0);
    expect($summary->percentage(2))->toBe(0.0);
});

it('returns zero percentage for empty summary', function () {
    $summary = ReviewSummary::empty();

    expect($summary->percentage(5))->toBe(0.0);
    expect($summary->total_count)->toBe(0);
    expect($summary->average_rating)->toBe(0.0);
});

it('serializes to and from array', function () {
    $original = new ReviewSummary(4.2, 15, [1 => 1, 2 => 2, 3 => 3, 4 => 4, 5 => 5]);

    $array = $original->toArray();
    $restored = ReviewSummary::fromArray($array);

    expect($restored->average_rating)->toBe($original->average_rating);
    expect($restored->total_count)->toBe($original->total_count);
    expect($restored->rating_distribution)->toBe($original->rating_distribution);
});

it('handles empty aggregates', function () {
    $summary = ReviewSummary::fromAggregates([], 5, 1);

    expect($summary->total_count)->toBe(0);
    expect($summary->average_rating)->toBe(0.0);
    expect($summary->rating_distribution)->toBe([1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0]);
});
