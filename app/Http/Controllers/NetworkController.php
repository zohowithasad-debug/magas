<?php

namespace App\Http\Controllers;

use App\Models\NetworkMember;
use Illuminate\Http\Request;

class NetworkController extends Controller
{
    public function index(Request $request)
    {
        $type = $request->query('tab') === 'partners' ? 'partner' : 'client';
        $role = array_key_exists($request->query('role'), config('content.network.roles')) ? $request->query('role') : null;

        return view('network.index', [
            'type' => $type,
            'members' => NetworkMember::where('type', $type)
                ->when($request->query('q'), fn ($q, $term) => $q->where('name', 'like', "%$term%"))
                ->orderBy('sort')->orderBy('name')->paginate(18)->withQueryString(),
            'counts' => NetworkMember::selectRaw('type, count(*) as total')->groupBy('type')->pluck('total', 'type'),
            'role' => $role,
            'roleName' => $role ? config("content.network.roles.$role") : null,
            'content' => config('content'),
        ]);
    }
}
