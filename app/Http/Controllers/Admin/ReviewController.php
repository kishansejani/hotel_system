<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Review;

class ReviewController extends Controller
{
    public function index()
    {
        return view('admin.reviews', [
            'reviews' => Review::with('diningTable')->latest()->paginate(30),
            'avg' => round((float) Review::avg('rating'), 1),
            'count' => Review::count(),
            'distribution' => Review::selectRaw('rating, count(*) as c')->groupBy('rating')->pluck('c', 'rating'),
        ]);
    }
}
