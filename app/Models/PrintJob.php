<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PrintJob extends Model
{
    /** @use HasFactory<\Database\Factories\PrintJobFactory> */
    use HasFactory;

    protected $fillable = [
        'shop_id',
        'job_uuid',
        'doc_no',
        'user_id',
        'printer',
        'error_message',
        'status',
        'submitted_at',
        'completed_at',
        'total_cost',
        'total_pages',
        'total_copies',
        'is_color',
        'is_double_sided',
        'is_portrait',
        'otp',
        'otp_expires_at',
        'removed_at',
    ];

    public function shop()
    {
        return $this->belongsTo(Shop::class, 'shop_id');
    }

    public function attachments()
    {
        return $this->hasMany(Attachment::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_color' => 'boolean',
            'is_double_sided' => 'boolean',
            'is_portrait' => 'boolean',
            'total_cost' => 'decimal:2',
            'total_pages' => 'integer',
            'total_copies' => 'integer',
            'submitted_at' => 'datetime',
            'completed_at' => 'datetime',
            'otp_expires_at' => 'datetime',
            'removed_at' => 'datetime',
        ];
    }
}
