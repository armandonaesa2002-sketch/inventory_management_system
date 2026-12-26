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
        // Apply the existing filters
        $applyFilters = function ($query) use ($request) {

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

            return $query;
        };

        // Grouped activities
        $groupQuery = $applyFilters(
            ActivityLog::query()
                ->selectRaw('
                    activity_group_id as group_id,
                    MAX(created_at) as sort_date,
                    MIN(id) as representative_id
                ')
                ->whereNotNull('activity_group_id')
        )->groupBy('activity_group_id');

        // Individual activities (old logs without group ID)
        $individualQuery = $applyFilters(
            ActivityLog::query()
                ->selectRaw('
                    NULL as group_id,
                    created_at as sort_date,
                    id as representative_id
                ')
                ->whereNull('activity_group_id')
        );

        // Combine grouped and individual activities
        $combinedQuery = $groupQuery->unionAll($individualQuery);

        // Paginate activity groups, not individual records
        $activityLogs = DB::query()
            ->fromSub($combinedQuery, 'activity_groups')
            ->orderByDesc('sort_date')
            ->orderByDesc('representative_id')
            ->paginate(5)
            ->withQueryString();

        // Get IDs from the current page
        $pageGroups = $activityLogs->getCollection();

        $groupIds = $pageGroups
            ->whereNotNull('group_id')
            ->pluck('group_id')
            ->all();

        $individualIds = $pageGroups
            ->whereNull('group_id')
            ->pluck('representative_id')
            ->all();

        // Retrieve all logs belonging to the current page groups
        $logs = ActivityLog::with('user')
            ->where(function ($query) use ($groupIds, $individualIds) {

                if (!empty($groupIds)) {
                    $query->whereIn('activity_group_id', $groupIds);
                }

                if (!empty($individualIds)) {
                    if (!empty($groupIds)) {
                        $query->orWhereIn('id', $individualIds);
                    } else {
                        $query->whereIn('id', $individualIds);
                    }
                }
            })
            ->orderByDesc('created_at')
            ->get();

        // Organize logs by group ID
        $logsByGroup = $logs->groupBy(function ($log) {
            return $log->activity_group_id
                ? 'group_' . $log->activity_group_id
                : 'log_' . $log->id;
        });

        // Arrange groups in pagination order
        $displayGroups = $pageGroups->map(function ($item) use ($logsByGroup) {

            $key = $item->group_id
                ? 'group_' . $item->group_id
                : 'log_' . $item->representative_id;

            return $logsByGroup->get($key, collect());
        });

        $activityLogs->setCollection($displayGroups);

        // Collect related IDs from activity logs
        $relatedIds = [];

        $fieldMappings = [
            'Asset' => [
                'device_type_id' => [
                    'model' => \App\Models\DeviceType::class,
                    'field' => 'name',
                ],
            ],
            'AssetImportBatch' => [
                'imported_by' => [
                    'model' => \App\Models\User::class,
                    'field' => 'name',
                ],
            ],
            'Assignment' => [
                'asset_id' => [
                    'model' => \App\Models\Asset::class,
                    'field' => 'asset_tag',
                ],
                'department_id' => [
                    'model' => \App\Models\Department::class,
                    'field' => 'name',
                ],
                'preparedby_id' => [
                    'model' => \App\Models\PreparedBy::class,
                    'field' => 'name',
                ],
            ],
            'InkTransaction' => [
                'ink_stock_id' => [
                    'model' => \App\Models\InkStock::class,
                    'field' => 'brand',
                ],
            ],
            'UserPermission' => [
                'user_id' => [
                    'model' => \App\Models\User::class,
                    'field' => 'name',
                ],
                'permission_id' => [
                    'model' => \App\Models\Permission::class,
                    'field' => 'label',
                ],
            ],
        ];

        foreach ($logs as $log) {
            foreach ([
                $log->old_values ?? [],
                $log->new_values ?? [],
            ] as $values) {

                if (is_string($values)) {
                    $values = json_decode($values, true) ?? [];
                }

                if (!is_array($values)) {
                    continue;
                }

                foreach ($values as $key => $value) {
                    $mapping = $fieldMappings[$log->module][$key] ?? null;

                    if ($log->module === 'InkTransaction' && $key === 'ink_stock_id') {
                        $model = \App\Models\InkStock::class;
                    } elseif ($mapping) {
                        $model = $mapping['model'];
                    } else {
                        continue;
                    }

                    if ($value !== null && $value !== '') {
                        $relatedIds[$model][] = $value;
                    }
                }
            }
        }

        // Fetch related records in batches
        $relatedRecords = [];

        foreach ($relatedIds as $model => $ids) {
            $relatedRecords[$model] = $model::whereIn(
                'id',
                array_unique($ids)
            )->get()->keyBy('id');
        }

        // Available modules
        $modules = ActivityLog::select('module')
            ->distinct()
            ->orderBy('module')
            ->pluck('module');

        // Today's total activity log records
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
            'onlineUsersCount',
            'fieldMappings',
            'relatedRecords'
        ));
    }

}