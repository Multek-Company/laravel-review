<?php

namespace Multek\Review\DTOs;

class ReviewSummary
{
    public function __construct(
        public readonly float $average_rating,
        public readonly int $total_count,
        public readonly array $rating_distribution,
    ) {}

    public static function fromAggregates(array $rows, int $max, int $min): self
    {
        $distribution = array_fill($min, ($max - $min) + 1, 0);
        $totalCount = 0;
        $totalSum = 0;

        foreach ($rows as $row) {
            $star = (int) $row->rating;
            if ($star >= $min && $star <= $max) {
                $distribution[$star] = (int) $row->count;
                $totalCount += (int) $row->count;
                $totalSum += $star * (int) $row->count;
            }
        }

        $average = $totalCount > 0 ? round($totalSum / $totalCount, 1) : 0.0;

        return new self($average, $totalCount, $distribution);
    }

    public function percentage(int $rating): float
    {
        if ($this->total_count === 0) {
            return 0.0;
        }

        $count = $this->rating_distribution[$rating] ?? 0;

        return round(($count / $this->total_count) * 100, 1);
    }

    public static function empty(): self
    {
        $min = (int) config('review.min_rating', 1);
        $max = (int) config('review.max_rating', 5);

        return new self(0.0, 0, array_fill($min, ($max - $min) + 1, 0));
    }

    public function toArray(): array
    {
        return [
            'average_rating' => $this->average_rating,
            'total_count' => $this->total_count,
            'rating_distribution' => $this->rating_distribution,
        ];
    }

    public static function fromArray(array $data): self
    {
        return new self(
            (float) $data['average_rating'],
            (int) $data['total_count'],
            $data['rating_distribution'],
        );
    }
}
