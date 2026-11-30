<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

class Attachment extends Model
{
    /** @use HasFactory<\Database\Factories\AttachmentFactory> */
    use HasFactory;

    protected $fillable = [
        'print_job_id',
        'filename',
        'filepath',
        'filesize',
        'filetype',
        'no_of_copies',
        'is_color_print',
        'printed_pages',
        'specific_pages',
        'total_pages',
        'total_cost',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_color_print' => 'boolean',
            'no_of_copies' => 'integer',
            'total_pages' => 'integer',
            'total_cost' => 'decimal:2',
        ];
    }

    public function printJob()
    {
        return $this->belongsTo(PrintJob::class);
    }

    public function deleteFile()
    {
        Log::info("Attempting to delete file for attachment ID: {$this->id}, filepath: {$this->filepath}");
        if (file_exists($this->filepath)) {
            Log::info("File exists. Deleting file: {$this->filepath}");
            unlink($this->filepath);
        }
    }
}
