<?php

namespace App\Http\Controllers;

use App\Models\BookAcquisition;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class AcquisitionController extends Controller
{
    /**
     * Lista de adquisiciones del usuario autenticado.
     */
    public function index(): Response
    {
        $acquisitions = BookAcquisition::with([
            'book:id,title,isbn,cover_image',
            'bookLoan.physicalCopy:id,book_id,barcode',
        ])
            ->where('user_id', Auth::id())
            ->latest('issued_at')
            ->get()
            ->map(function (BookAcquisition $acquisition) {
                return [
                    'public_id' => $acquisition->public_id,

                    'operation_code' =>
                        'QR-' . strtoupper(substr($acquisition->public_id, 0, 8)),

                    'operation_type' => $acquisition->operation_type,

                    'issued_at' => $acquisition->issued_at?->toISOString(),

                    'revoked' => $acquisition->revoked_at !== null,

                    'book' => [
                        'id' => $acquisition->book->id,
                        'title' => $acquisition->book->title,
                        'isbn' => $acquisition->book->isbn,
                        'cover_url' => $acquisition->book->cover_url,
                    ],

                    'loan' => $acquisition->bookLoan ? [
                        'status' => $acquisition->bookLoan->status,
                        'barcode' =>
                            $acquisition->bookLoan->physicalCopy?->barcode,
                        'loan_date' =>
                            $acquisition->bookLoan->loan_date?->toISOString(),
                        'due_date' =>
                            $acquisition->bookLoan->due_date?->toISOString(),
                    ] : null,

                    /*
                     * Esta será exactamente la URL contenida
                     * dentro del QR.
                     */
                    'verification_url' => route(
                        'acquisitions.verify',
                        $acquisition
                    ),
                ];
            });

        return Inertia::render('Acquisitions/Index', [
            'acquisitions' => $acquisitions,
        ]);
    }

    /**
     * Página pública abierta cuando se escanea el QR.
     */
    public function verify(BookAcquisition $acquisition): Response
    {
        $acquisition->load([
            'user:id,name,last_name,dni',
            'book:id,title,isbn',
            'bookLoan.physicalCopy:id,book_id,barcode',
        ]);

        return Inertia::render('Acquisitions/Verify', [
            'acquisition' => [
                'operation_code' =>
                    'QR-' . strtoupper(substr($acquisition->public_id, 0, 8)),

                'operation_type' => $acquisition->operation_type,

                'issued_at' => $acquisition->issued_at?->toISOString(),

                'revoked' => $acquisition->revoked_at !== null,

                'user' => [
                    'name' => trim(
                        $acquisition->user->name .
                        ' ' .
                        $acquisition->user->last_name
                    ),
                    'dni' => $acquisition->user->dni,
                ],

                'book' => [
                    'title' => $acquisition->book->title,
                    'isbn' => $acquisition->book->isbn,
                ],

                'loan' => $acquisition->bookLoan ? [
                    'status' => $acquisition->bookLoan->status,
                    'barcode' =>
                        $acquisition->bookLoan->physicalCopy?->barcode,
                    'loan_date' =>
                        $acquisition->bookLoan->loan_date?->toISOString(),
                    'due_date' =>
                        $acquisition->bookLoan->due_date?->toISOString(),
                ] : null,
            ],
        ]);
    }
}