<?php

namespace App\Http\Controllers;

use App\Models\ServicePackage;

class ServicePackageController extends Controller
{
    public function index()
    {
        return view('packages.index', ['packages' => ServicePackage::where('tier', 'package')->orderBy('name')->paginate(12)]);
    }

    public function show(ServicePackage $package)
    {
        abort_unless($package->tier === 'package', 404);

        return view('packages.show', ['package' => $package]);
    }
}
