<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['user_id', 'original_name', 'size', 'total_chunks'])]
class UploadSession extends Model
{
    use HasUuids;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['completed_at' => 'datetime'];
    }

    public function chunkDirectory(): string
    {
        return 'chunks/'.$this->id;
    }

    public function assembledPath(): string
    {
        return storage_path('app/'.$this->chunkDirectory().'/assembled');
    }
}
