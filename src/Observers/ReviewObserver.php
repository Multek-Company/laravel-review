<?php

namespace Multek\Review\Observers;

use Illuminate\Support\Facades\Cache;
use Multek\Review\Enums\ReviewStatus;
use Multek\Review\Events\ReviewApproved;
use Multek\Review\Events\ReviewCreated;
use Multek\Review\Events\ReviewDeleted;
use Multek\Review\Events\ReviewRejected;
use Multek\Review\Events\ReviewUpdated;
use Multek\Review\Models\Review;

class ReviewObserver
{
    public function creating(Review $review): void
    {
        if (! $review->isDirty('status')) {
            $review->status = config('review.auto_approve', true)
                ? ReviewStatus::Approved
                : ReviewStatus::Pending;
        }
    }

    public function created(Review $review): void
    {
        ReviewCreated::dispatch($review);
        $this->invalidateCache($review);
    }

    public function updated(Review $review): void
    {
        ReviewUpdated::dispatch($review);

        if ($review->wasChanged('status')) {
            if ($review->status === ReviewStatus::Approved) {
                ReviewApproved::dispatch($review);
            } elseif ($review->status === ReviewStatus::Rejected) {
                ReviewRejected::dispatch($review);
            }
        }

        if ($review->wasChanged(['rating', 'status'])) {
            $this->invalidateCache($review);
        }
    }

    public function deleted(Review $review): void
    {
        ReviewDeleted::dispatch($review);
        $this->invalidateCache($review);
    }

    protected function invalidateCache(Review $review): void
    {
        if (! config('review.cache.enabled', true)) {
            return;
        }

        $reviewable = $review->reviewable;

        if ($reviewable && method_exists($reviewable, 'buildReviewCacheKey')) {
            $key = $reviewable::buildReviewCacheKey(
                $review->reviewable_type,
                $review->reviewable_id,
            );

            Cache::store(config('review.cache.store'))->forget($key);
        }
    }
}
