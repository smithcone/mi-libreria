<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class BookAcquisition extends Model
{
    public const TYPE_PHYSICAL_LOAN = 'physical_loan';
    public const TYPE_DIGITAL_DOWNLOAD = 'digital_download';

    protected $fillable = [
        'public_id',
        'user_id',
        'book_id',
        'operation_type',
        'book_loan_id',
        'user_download_id',
        'issued_at',
        'revoked_at',
    ];

    protected $casts = [
        'issued_at' => 'datetime',
        'revoked_at' => 'datetime',
    ];

    /**
     * Generar automáticamente un UUID cada vez que
     * se crea una adquisición.
     */
    protected static function booted(): void
    {
        static::creating(function (BookAcquisition $acquisition) {
            if (!$acquisition->public_id) {
                $acquisition->public_id = (string) Str::uuid();
            }

            if (!$acquisition->issued_at) {
                $acquisition->issued_at = now();
            }
        });
    }

    /**
     * Laravel utilizará public_id en las URLs
     * en lugar del ID consecutivo interno.
     */
    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    public function bookLoan(): BelongsTo
    {
        return $this->belongsTo(BookLoan::class);
    }

    public function userDownload(): BelongsTo
    {
        return $this->belongsTo(UserDownload::class);
    }
}
