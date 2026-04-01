<?php

namespace Multek\Review\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Multek\Review\Concerns\CachesReviewSummary;
use Multek\Review\DTOs\ReviewSummary;
use Multek\Review\Enums\ReviewStatus;
use Multek\Review\Exceptions\InvalidRatingException;

trait HasReviews
{
    use CachesReviewSummary;

    public function reviews(): MorphMany
    {
        $model = config('review.review_model', \Multek\Review\Models\Review::class);

        return $this->morphMany($model, 'reviewable');
    }

    public function approvedReviews(): MorphMany
    {
        return $this->reviews()->where('status', ReviewStatus::Approved);
    }

    public function pendingReviews(): MorphMany
    {
        return $this->reviews()->where('status', ReviewStatus::Pending);
    }

    public function addReview(array $data, ?Model $author = null): \Multek\Review\Models\Review
    {
        if (isset($data['rating'])) {
            $this->validateRating((float) $data['rating']);
        }

        if ($author) {
            $data['author_type'] = $author->getMorphClass();
            $data['author_id'] = $author->getKey();
        }

        /** @var \Multek\Review\Models\Review */
        return $this->reviews()->create($data);
    }

    public function getReviewSummaryAttribute(): ReviewSummary
    {
        return $this->reviewSummary();
    }

    // Scopes

    public function scopeOrderByAverageRating(Builder $query, string $direction = 'desc'): Builder
    {
        $model = config('review.review_model', \Multek\Review\Models\Review::class);
        $reviewTable = (new $model)->getTable();

        return $query->withAvg(
            ['reviews as reviews_avg_rating' => fn (Builder $q) => $q->where("{$reviewTable}.status", ReviewStatus::Approved->value)],
            'rating'
        )->orderBy('reviews_avg_rating', $direction);
    }

    public function scopeOrderByReviewCount(Builder $query, string $direction = 'desc'): Builder
    {
        $model = config('review.review_model', \Multek\Review\Models\Review::class);
        $reviewTable = (new $model)->getTable();

        return $query->withCount(
            ['reviews as reviews_count' => fn (Builder $q) => $q->where("{$reviewTable}.status", ReviewStatus::Approved->value)]
        )->orderBy('reviews_count', $direction);
    }

    public function scopeHasMinimumRating(Builder $query, float $min): Builder
    {
        $model = config('review.review_model', \Multek\Review\Models\Review::class);
        $reviewTable = (new $model)->getTable();
        $parentTable = $this->getTable();
        $morphClass = (new static)->getMorphClass();

        return $query->whereRaw(
            "CAST((SELECT AVG({$reviewTable}.rating) FROM {$reviewTable} WHERE {$reviewTable}.reviewable_id = {$parentTable}.id AND {$reviewTable}.reviewable_type = ? AND {$reviewTable}.status = ? AND {$reviewTable}.deleted_at IS NULL) AS REAL) >= ?",
            [$morphClass, ReviewStatus::Approved->value, $min]
        );
    }

    public function scopeHasMinimumReviews(Builder $query, int $min): Builder
    {
        $model = config('review.review_model', \Multek\Review\Models\Review::class);
        $reviewTable = (new $model)->getTable();
        $parentTable = $this->getTable();
        $morphClass = (new static)->getMorphClass();

        return $query->whereRaw(
            "(SELECT COUNT(*) FROM {$reviewTable} WHERE {$reviewTable}.reviewable_id = {$parentTable}.id AND {$reviewTable}.reviewable_type = ? AND {$reviewTable}.status = ? AND {$reviewTable}.deleted_at IS NULL) >= ?",
            [$morphClass, ReviewStatus::Approved->value, $min]
        );
    }

    public function scopeWithReviewSummary(Builder $query): Builder
    {
        $model = config('review.review_model', \Multek\Review\Models\Review::class);
        $reviewTable = (new $model)->getTable();
        $statusFilter = fn (Builder $q) => $q->where("{$reviewTable}.status", ReviewStatus::Approved->value);

        return $query
            ->withCount(['reviews as approved_reviews_count' => $statusFilter])
            ->withAvg(['reviews as approved_reviews_avg_rating' => $statusFilter], 'rating');
    }

    public function validateRating(float $rating): void
    {
        $min = (float) config('review.min_rating', 1);
        $max = (float) config('review.max_rating', 5);

        if ($rating < $min || $rating > $max) {
            throw InvalidRatingException::outOfRange($rating, $min, $max);
        }

        if (! config('review.allow_decimals', false) && floor($rating) !== $rating) {
            throw InvalidRatingException::decimalsNotAllowed($rating);
        }
    }
}
