<?php

namespace App\Observers;

use App\Models\BookAcquisition;
use App\Models\UserDownload;

class UserDownloadObserver
{
    public function created(UserDownload $download): void
    {
        BookAcquisition::firstOrCreate(
            [
                'user_download_id' => $download->id,
            ],
            [
                'user_id' => $download->user_id,
                'book_id' => $download->book_id,
                'operation_type' => BookAcquisition::TYPE_DIGITAL_DOWNLOAD,
                'issued_at' => $download->downloaded_at ?? now(),
            ]
        );
    }
}