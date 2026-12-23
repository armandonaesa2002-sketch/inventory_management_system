<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\User;

class ActivityLogController extends Controller
{
    public function index(Request $request)
    {
        $query = ActivityLog::with('user')
            ->latest();

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('description', 'like', "%{$search}%")
                    ->orWhere('module', 'like', "%{$search}%")
                    ->orWhere('action', 'like', "%{$search}%");
            });
        }

        if ($request->filled('module')) {
            $query->where('module', $request->module);
        }

        if ($request->filled('action')) {
            $query->where('action', $request->action);
        }

        $activityLogs = $query->paginate(5)->withQueryString();

        $modules = ActivityLog::select('module')
            ->distinct()
            ->orderBy('module')
            ->pluck('module');

         // Today's total activity logs
        $todayLogs = ActivityLog::whereDate(
            'created_at',
            today()
        )->count();

        // Currently Online Users (last 5 minutes)
        $onlineUserIds = DB::table('sessions')
            ->whereNotNull('user_id')
            ->where('last_activity', '>=', now()->subMinutes(5)->timestamp)
            ->distinct()
            ->pluck('user_id');

        $onlineUsersCount = $onlineUserIds->count();

        $onlineUsers = User::whereIn('id', $onlineUserIds)->get();


        return view('activity-logs.index', compact(
            'activityLogs',
            'modules',
            'todayLogs',
            'onlineUsers',
            'onlineUsersCount'
        ));
    }
}