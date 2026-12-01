<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class SavedController extends Controller
{
    public function index(Request $request)
    {
        return view('dashboard.saved.index', [
            'ads' => $request->user()->favorites()->published()->with(['country', 'state', 'city', 'category', 'industry'])
                ->orderByPivot('created_at', 'desc')->paginate(12),
        ]);
    }
}
