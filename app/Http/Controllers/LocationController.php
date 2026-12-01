<?php

namespace App\Http\Controllers;

use App\Models\Country;

class LocationController extends Controller
{
    /** States of a country, for the "Service location" dropdown. Public, read-only. */
    public function states(Country $country)
    {
        return $country->states()->orderBy('name')->get(['name', 'slug']);
    }
}
