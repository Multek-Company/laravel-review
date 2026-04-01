<?php

namespace Multek\Review\Traits;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Multek\Review\Models\Review;

trait CanReview
{
    public function reviews(): MorphMany
    {
        $model = config('review.review_model', Review::class);

        return $this->morphMany($model, 'author');
    }

    public function review(Model $reviewable, array $data): Review
    {
        /** @var Model&HasReviews $reviewable */
        return $reviewable->addReview($data, $this);
    }

    public function hasReviewed(Model $reviewable): bool
    {
        return $this->reviews()
            ->where('reviewable_type', $reviewable->getMorphClass())
            ->where('reviewable_id', $reviewable->getKey())
            ->exists();
    }

    public function getReviewFor(Model $reviewable): ?Review
    {
        /** @var ?Review */
        return $this->reviews()
            ->where('reviewable_type', $reviewable->getMorphClass())
            ->where('reviewable_id', $reviewable->getKey())
            ->first();
    }
}
