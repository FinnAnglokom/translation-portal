<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:100']]);

        $entries = ActivityLog::query()
            ->with(['user', 'job'])
            ->when($filters['q'] ?? null, fn ($query, $search) => $query->where(fn ($inner) => $inner
                ->where('description', 'like', "%{$search}%")
                ->orWhereHas('user', fn ($users) => $users->where('name', 'like', "%{$search}%"))))
            ->latest('created_at')
            ->paginate(100)
            ->withQueryString();

        return view('activity.index', ['entries' => $entries, 'filters' => $filters]);
    }
}
