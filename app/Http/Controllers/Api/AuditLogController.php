<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{

    public function index(Request $request)
    {

        $query = AuditLog::query()->latest();

    
        if ($request->filled('entity_type')) {
            $query->where('entity_type', $request->entity_type);
        }

   
        if ($request->filled('action')) {
            $query->where('action', $request->action);
        }

    
        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('user_name',   'like', "%{$s}%")
                  ->orWhere('entity_name', 'like', "%{$s}%");
            });
        }

        $perPage = min((int) ($request->per_page ?? 50), 200);

        return response()->json($query->paginate($perPage));
    }
}
