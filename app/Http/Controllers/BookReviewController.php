<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\BookReview;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class BookReviewController extends Controller
{
    public function store(Request $request, Book $book)
    {
        $user = Auth::user();

        if (!$user) {
            abort(401, 'Debes iniciar sesión para publicar una reseña.');
        }

        if (!$user->hasAcquiredBook($book)) {
            return back()->withErrors([
                'rating' => 'Solo los usuarios que han adquirido o pedido este libro pueden dejar una reseña.'
            ]);
        }

        $request->validate([
            'rating' => 'required|integer|between:1,5',
            'comment' => 'nullable|string|max:1000',
        ]);

        $existing = BookReview::where('book_id', $book->id)
            ->where('user_id', $user->id)
            ->first();

        if ($existing) {
            return back()->withErrors(['rating' => 'Ya dejaste una reseña para este libro.']);
        }

        BookReview::create([
            'book_id' => $book->id,
            'user_id' => $user->id,
            'rating' => $request->rating,
            'comment' => $request->comment,
        ]);

        return back()->with('success', '¡Tu reseña de lector verificado ha sido publicada correctamente!');
    }

    public function update(Request $request, Book $book, BookReview $review)
    {
        if ($review->user_id !== Auth::id()) {
            abort(403);
        }

        $request->validate([
            'rating' => 'required|integer|between:1,5',
            'comment' => 'nullable|string|max:1000',
        ]);

        $review->update([
            'rating' => $request->rating,
            'comment' => $request->comment,
        ]);

        return back()->with('success', 'Reseña actualizada.');
    }

    public function destroy(Book $book, BookReview $review)
    {
        $user = Auth::user();

        if (!$user) {
            abort(401);
        }

        $canDelete = $review->user_id === $user->id 
            || (method_exists($user, 'hasRole') && $user->hasRole('admin')) 
            || $user->user_type === 'admin';

        if (!$canDelete) {
            abort(403, 'No tienes permiso para eliminar esta reseña.');
        }

        $review->delete();

        return back()->with('success', 'Reseña eliminada.');
    }
}