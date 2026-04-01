<?php

namespace Multek\Review\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Multek\Review\Models\Review;

class ReviewRejected
{
    use Dispatchable, SerializesModels;

    public function __construct(public Review $review) {}
}
