<?php

namespace App\Support;

use App\Enums\FileKind;
use App\Models\JobFile;
use App\Models\TranslationJob;
use App\Models\UploadSession;
use App\Models\User;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Turns finished chunked uploads into job files on the configured disk.
 */
class JobFileStore
{
    /**
     * Join the chunks of an upload into one local file and return its path.
     */
    public function assemble(UploadSession $upload): string
    {
        $target = $upload->assembledPath();

        if ($upload->completed_at !== null && is_file($target)) {
            return $target;
        }

        $directory = storage_path('app/'.$upload->chunkDirectory());

        for ($index = 0; $index < $upload->total_chunks; $index++) {
            if (! is_file($directory.'/'.$index)) {
                throw ValidationException::withMessages([
                    'uploads' => "The upload of {$upload->original_name} is incomplete. Please try again.",
                ]);
            }
        }

        $output = fopen($target, 'wb');

        if ($output === false) {
            throw new RuntimeException('Could not open the upload for writing.');
        }

        for ($index = 0; $index < $upload->total_chunks; $index++) {
            $input = fopen($directory.'/'.$index, 'rb');
            stream_copy_to_stream($input, $output);
            fclose($input);
        }

        fclose($output);

        if (filesize($target) !== (int) $upload->size) {
            File::delete($target);

            throw ValidationException::withMessages([
                'uploads' => "The upload of {$upload->original_name} arrived damaged. Please try again.",
            ]);
        }

        $upload->forceFill(['completed_at' => now()])->save();

        return $target;
    }

    public function store(UploadSession $upload, TranslationJob $job, FileKind $kind, User $user, ?string $note = null): JobFile
    {
        $local = $this->assemble($upload);
        $disk = config('portal.files_disk');
        $extension = strtolower(pathinfo($upload->original_name, PATHINFO_EXTENSION));
        $path = sprintf('jobs/%d/%s/%s.%s', $job->id, $kind->value, Str::uuid(), $extension);

        $stream = fopen($local, 'rb');
        Storage::disk($disk)->writeStream($path, $stream);
        if (is_resource($stream)) {
            fclose($stream);
        }

        $file = $job->files()->create([
            'job_order_id' => $job->orderForFileName($upload->original_name)?->id,
            'kind' => $kind,
            'version' => $job->nextVersion($kind),
            'original_name' => $upload->original_name,
            'disk' => $disk,
            'path' => $path,
            'size' => $upload->size,
            'stats' => in_array($extension, ['ppf', 'tpf'], true) ? TransitPackageReader::statistics($local) : null,
            'note' => $note,
            'uploaded_by' => $user->id,
        ]);

        $this->discard($upload);

        ActivityLogger::log('file_uploaded', "Uploaded {$kind->label()} {$file->original_name} (version {$file->version})", $job, $user);

        return $file;
    }

    /**
     * Find the given uploads, checking they belong to the user.
     *
     * @param  list<string>  $ids
     * @return list<UploadSession>
     */
    public function uploadsFor(User $user, array $ids): array
    {
        $uploads = UploadSession::whereIn('id', $ids)->where('user_id', $user->id)->get();

        if ($uploads->count() !== count(array_unique($ids))) {
            throw ValidationException::withMessages(['uploads' => 'One of the files could not be found. Please upload it again.']);
        }

        return $uploads->all();
    }

    public function discard(UploadSession $upload): void
    {
        File::deleteDirectory(storage_path('app/'.$upload->chunkDirectory()));
        $upload->delete();
    }

    public function delete(JobFile $file): void
    {
        Storage::disk($file->disk)->delete($file->path);
        $file->forceFill(['purged_at' => now()])->save();
    }
}
