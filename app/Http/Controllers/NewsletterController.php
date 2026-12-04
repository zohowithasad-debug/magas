<?php

namespace App\Http\Controllers;

use App\Models\Subscriber;
use Illuminate\Http\Request;

class NewsletterController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validateWithBag('newsletter', ['email' => 'required|email|max:190']);
        Subscriber::firstOrCreate(['email' => strtolower($data['email'])]);

        // Same message whether new or existing, so the form can't be used to check who is subscribed.
        return back()->with('newsletter', 'Thanks. You are subscribed.');
    }
}
