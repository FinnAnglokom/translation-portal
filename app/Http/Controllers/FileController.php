<?php

namespace App\Http\Controllers;

use App\Enums\FileKind;
use App\Enums\JobStatus;
use App\Models\JobFile;
use App\Support\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class FileController extends Controller
{
    public function download(Request $request, JobFile $file): Response
    {
        $job = $file->job;
        $user = $request->user();

        Gate::authorize('view', $job);
        abort_if($file->purged_at !== null, 410, 'This file has been deleted under the retention policy.');

        if ($user->isLinguist()) {
            abort_unless(
                $file->kind === FileKind::Reviewed
                || in_array($job->status, [JobStatus::InReview, JobStatus::Reviewed], true),
                403,
                'Accept the job before downloading its files.',
            );
        }

        ActivityLogger::log('file_downloaded', "Downloaded {$file->original_name} (version {$file->version})", $job, $user);

        $disk = Storage::disk($file->disk);

        if ($disk->providesTemporaryUrls() && config("filesystems.disks.{$file->disk}.driver") === 's3') {
            return redirect()->away($disk->temporaryUrl($file->path, now()->addMinutes(10), [
                'ResponseContentDisposition' => 'attachment; filename="'.addslashes($file->original_name).'"',
            ]));
        }

        return $disk->download($file->path, $file->original_name);
    }
}
