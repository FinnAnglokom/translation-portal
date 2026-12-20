<?php

namespace App\Enums;

enum JobStatus: string
{
    case Unassigned = 'unassigned';
    case Assigned = 'assigned';
    case InReview = 'in_review';
    case Reviewed = 'reviewed';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Unassigned => 'Needs a linguist',
            self::Assigned => 'Waiting for linguist',
            self::InReview => 'In review',
            self::Reviewed => 'Reviewed file in',
            self::Closed => 'Closed',
        };
    }

    /**
     * Statuses in which a job is still in progress.
     *
     * @return list<self>
     */
    public static function open(): array
    {
        return [self::Unassigned, self::Assigned, self::InReview, self::Reviewed];
    }
}
