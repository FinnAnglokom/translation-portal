<?php

namespace App\Policies;

use App\Enums\JobStatus;
use App\Models\TranslationJob;
use App\Models\User;

class TranslationJobPolicy
{
    public function view(User $user, TranslationJob $job): bool
    {
        return $user->managesJobs() || $job->linguist_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->managesJobs();
    }

    public function manage(User $user, TranslationJob $job): bool
    {
        return $user->managesJobs() && $job->status !== JobStatus::Closed;
    }

    public function respond(User $user, TranslationJob $job): bool
    {
        return $job->linguist_id === $user->id && $job->status === JobStatus::Assigned;
    }

    public function submitReview(User $user, TranslationJob $job): bool
    {
        return $job->linguist_id === $user->id && $job->status === JobStatus::InReview;
    }
}
