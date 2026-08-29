<?php

namespace App\Observers;

use App\Models\BookAcquisition;
use App\Models\BookLoan;

class BookLoanObserver
{
    public function created(BookLoan $loan): void
    {
        $loan->loadMissing('physicalCopy');

        if (!$loan->physicalCopy) {
            return;
        }

        BookAcquisition::firstOrCreate(
            [
                'book_loan_id' => $loan->id,
            ],
            [
                'user_id' => $loan->user_id,
                'book_id' => $loan->physicalCopy->book_id,
                'operation_type' => BookAcquisition::TYPE_PHYSICAL_LOAN,
                'issued_at' => $loan->created_at ?? now(),
            ]
        );
    }
}