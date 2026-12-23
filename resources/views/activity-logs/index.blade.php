@extends('layouts.app')

@section('content')
<div class="container">
    <div class="activity-page">

        <div class="activity-heading top-bar">
            <div>
                <h1>Activity Logs</h1>
                <p>Track and monitor system activities.</p>
            </div>
            <a href="{{ route('inventory.settings') }}" class="btn btn-outline">
                Back to Settings
            </a>
        </div>

        {{-- Summary cards --}}
        <div class="activity-stats">
            <div class="activity-stat">
                <span>Total Activities</span>
                <strong>{{ $totalActivities ?? $activityLogs->total() }}</strong>
            </div>

            <div class="activity-stat">
                <span>Today's Logs</span>
                <strong>{{ $todayLogs ?? '—' }}</strong>
            </div>

            <details class="activity-stat online-stat">
            <summary class="online-stat-summary">
                <span>Users Active</span>
                <strong>{{ $onlineUsersCount ?? 0 }}</strong>
            </summary>

            <div class="online-stat-list">
                @forelse($onlineUsers ?? [] as $user)
                    <div class="online-stat-user">
                        <span class="online-user-dot"></span>
                        <span>{{ $user->name }}</span>
                    </div>
                @empty
                    <p class="online-stat-empty">No Active User</p>
                @endforelse
            </div>
        </details>

        </div>

        {{-- Search and filters --}}
        <form method="GET"
              action="{{ route('activity-logs.index') }}"
              class="activity-filter-panel">

            <h3>Search &amp; Filters</h3>

            <input
                type="text"
                name="search"
                class="activity-input"
                placeholder="Search user, module, description..."
                value="{{ request('search') }}"
            >

            <div class="activity-filter-row">
                <select name="module" class="activity-input">
                    <option value="">All Modules</option>
                    @foreach($modules as $module)
                        <option value="{{ $module }}"
                            @selected(request('module') == $module)>
                            {{ $module }}
                        </option>
                    @endforeach
                </select>

                <select name="action" class="activity-input">
                    <option value="">All Actions</option>
                    @foreach(['created', 'updated', 'deleted'] as $action)
                        <option value="{{ $action }}"
                            @selected(request('action') == $action)>
                            {{ ucfirst($action) }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="activity-filter-actions">
                <button type="submit" class="activity-button">
                    Search
                </button>

                <a href="{{ route('activity-logs.index') }}"
                   class="activity-button activity-button-light">
                    Clear
                </a>
            </div>
        </form>

        {{-- Recent activities --}}
        <section class="activity-list">
            <div class="activity-list-heading">Recent Activities</div>

            @forelse($activityLogs as $log)
                <article class="activity-item">
                    <div class="activity-item-top">
                        <div class="activity-item-main">
                            <div class="activity-icon">
                                {{ $log->action === 'created' ? '+' : ($log->action === 'deleted' ? '−' : '↻') }}
                            </div>

                            <div>
                                <h4>{{ ucfirst($log->action) }} {{ $log->module }}</h4>
                                <p>{{ $log->description }}</p>
                            </div>
                        </div>

                        <span class="activity-badge activity-badge-{{ $log->action }}">
                            {{ ucfirst($log->action) }}
                        </span>
                    </div>

                    <div class="activity-item-meta">
                        <span>{{ $log->user?->name ?? 'System / Deleted User' }}</span>
                        <time>{{ $log->created_at->format('M d · h:i A') }}</time>
                    </div>

                    @php
                        $oldValues = $log->old_values ?? [];
                        $newValues = $log->new_values ?? [];

                        // Kung naka-store bilang JSON string, i-convert muna sa array.
                        if (is_string($oldValues)) {
                            $oldValues = json_decode($oldValues, true) ?? [];
                        }

                        if (is_string($newValues)) {
                            $newValues = json_decode($newValues, true) ?? [];
                        }

                        $oldValues = is_array($oldValues) ? $oldValues : [];
                        $newValues = is_array($newValues) ? $newValues : [];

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

                        $resolveValues = function ($values) use ($log, $fieldMappings) {
                            foreach ($values as $key => $value) {

                                // Special handling for InkTransaction
                                if ($log->module === 'InkTransaction' && $key === 'ink_stock_id') {
                                    $stock = \App\Models\InkStock::find($value);

                                    $values[$key] = $stock
                                        ? $stock->brand . ' ' . $stock->type . ': ' . $stock->color
                                        : "ID: {$value} (Deleted)";

                                    continue;
                                }

                                $mapping = $fieldMappings[$log->module][$key] ?? null;

                                if (!$mapping || empty($value)) {
                                    continue;
                                }

                                $related = $mapping['model']::find($value);

                                $values[$key] = $related
                                    ? $related->{$mapping['field']}
                                    : "ID: {$value} (Deleted)";
                            }

                            return $values;
                        };

                        $oldValues = $resolveValues($oldValues);
                        $newValues = $resolveValues($newValues);
                    @endphp

                    <details class="activity-details">
                        <summary>View Details <span aria-hidden="true">→</span></summary>

                        <div class="activity-detail-content">
                            <section class="activity-detail-section">
                                <h5>Old Values</h5>
                                @include('activity-logs.partials.value-list', ['values' => $oldValues])
                            </section>

                            <section class="activity-detail-section">
                                <h5>New Values</h5>
                                @include('activity-logs.partials.value-list', ['values' => $newValues])
                            </section>

                            <section class="activity-detail-section">
                                <h5>Activity Information</h5>

                                <dl class="activity-info-list">
                                    <div>
                                        <dt>User</dt>
                                        <dd>{{ $log->user?->name ?? 'System / Deleted User' }}</dd>
                                    </div>
                                    <div>
                                        <dt>Module</dt>
                                        <dd>{{ $log->module ?? 'N/A' }}</dd>
                                    </div>
                                    <div>
                                        <dt>Action</dt>
                                        <dd>{{ ucfirst($log->action ?? 'N/A') }}</dd>
                                    </div>
                                    <div>
                                        <dt>Date &amp; Time</dt>
                                        <dd>{{ $log->created_at?->format('M d, Y h:i A') ?? 'N/A' }}</dd>
                                    </div>
                                    <div>
                                        <dt>IP Address</dt>
                                        <dd>{{ $log->ip_address ?: 'N/A' }}</dd>
                                    </div>
                                    <div>
                                        <dt>User Agent</dt>
                                        <dd class="activity-user-agent">{{ $log->user_agent ?: 'N/A' }}</dd>
                                    </div>
                                </dl>
                            </section>
                        </div>
                    </details>

                </article>
            @empty
                <div class="activity-empty">
                    No activity logs found.
                </div>
            @endforelse
        <div class="pagination-wrapper">
            {{ $activityLogs->links() }}
        </div>
        </section>

    </div>
</div>
@endsection
