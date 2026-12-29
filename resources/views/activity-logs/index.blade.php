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

            @forelse($activityLogs as $group)
            @php
                $log = $group->first();
                $groupCount = $group->count();
            @endphp
                <article class="activity-item">
                    <div class="activity-item-top">
                        <div class="activity-item-main">
                            <div class="activity-icon">
                                {{ $log->action === 'created' ? '+' : ($log->action === 'deleted' ? '−' : '↻') }}
                            </div>

                            <div>
                                <h4>
                                    {{ $log->module }}

                                    @if($groupCount > 1)
                                        <small>({{ $groupCount }} activities)</small>
                                    @endif
                                </h4>

                                <p>
                                    {{ $log->description }}

                                    @if($groupCount > 1)
                                        and {{ $groupCount - 1 }} related activities
                                    @endif
                                </p>
                            </div>
                        </div>

                        <span class="activity-badge activity-badge-{{ $log->action }}">
                            {{ ucfirst($log->action) }}

                            @if($groupCount > 1)
                                +{{ $groupCount - 1 }}
                            @endif
                        </span>
                    </div>

                    <div class="activity-item-meta">
                        <span>Performed By: {{ $log->user?->name ?? 'System / Deleted User' }}</span>
                        <time>{{ $log->created_at->format('M d · h:i A') }}</time>
                    </div>

                    

                    
                    <details class="activity-details">
                        <summary>
                            View {{ $groupCount }} Activities
                            <span aria-hidden="true">→</span>
                        </summary>

                        <div class="activity-detail-content">

                            {{-- Individual activities --}}
                            @foreach($group as $item)
                                @php
                                    $oldValues = $item->old_values ?? [];
                                    $newValues = $item->new_values ?? [];

                                    if (is_string($oldValues)) {
                                        $oldValues = json_decode($oldValues, true) ?? [];
                                    }

                                    if (is_string($newValues)) {
                                        $newValues = json_decode($newValues, true) ?? [];
                                    }

                                    $oldValues = is_array($oldValues) ? $oldValues : [];
                                    $newValues = is_array($newValues) ? $newValues : [];

                                    $resolveValues = function ($values) use ($item, $fieldMappings, $relatedRecords) {

                                        if (is_string($values)) {
                                            $values = json_decode($values, true) ?? [];
                                        }

                                        if (!is_array($values)) {
                                            return [];
                                        }

                                        foreach ($values as $key => $value) {

                                            if ($value === null || $value === '') {
                                                continue;
                                            }

                                            $mapping = $fieldMappings[$item->module][$key] ?? null;

                                            if (!$mapping) {
                                                continue;
                                            }

                                            $model = $mapping['model'];
                                            $field = $mapping['field'];

                                            // Kunin sa preloaded records, walang bagong SQL query.
                                            $related = $relatedRecords[$model][$value] ?? null;

                                            // Special handling para sa InkTransaction
                                            if ($item->module === 'InkTransaction' && $key === 'ink_stock_id') {

                                                $values[$key] = $related
                                                    ? $related->brand . ' ' . $related->type . ': ' . $related->color
                                                    : "ID: {$value} (Deleted)";

                                                continue;
                                            }

                                            $values[$key] = $related
                                                ? $related->{$field}
                                                : "ID: {$value} (Deleted)";
                                        }

                                        return $values;
                                    };

                                    $oldValues = $resolveValues($oldValues);
                                    $newValues = $resolveValues($newValues);
                                @endphp

                                {{-- Each activity has its own expandable details --}}
                                <details class="activity-record">
                                    <summary>
                                        <div class="activity-record-summary">
                                            <div>
                                                <strong>{{ $item->description}} 
                                                    @if($item->subject_name)
                                                        ({{ $item->subject_name }})
                                                    @endif</strong>
                                                <small>
                                                    {{ $item->created_at?->format('M d, Y h:i A') }}
                                                </small>
                                            </div>

                                            <span class="activity-badge activity-badge-{{ $item->action }}">
                                                {{ ucfirst($item->action) }}
                                            </span>
                                        </div>
                                    </summary>

                                    <div class="activity-record-content">

                                        {{-- Two-column layout --}}
                                        <div class="activity-values-grid">
                                            <section class="activity-detail-section">
                                                <h5>Old Values</h5>
                                                @include('activity-logs.partials.value-list', [
                                                    'values' => $oldValues
                                                ])
                                            </section>

                                            <section class="activity-detail-section">
                                                <h5>New Values</h5>
                                                @include('activity-logs.partials.value-list', [
                                                    'values' => $newValues
                                                ])
                                            </section>
                                        </div>
                                    </div>
                                </details>
                            @endforeach

                            {{-- General activity information --}}
                            <section class="activity-detail-section activity-information">
                                <h5>Activity Information</h5>

                                <dl class="activity-info-list">
                                    <div>
                                        <dt>IP Address</dt>
                                        <dd>{{ $log->ip_address ?: 'N/A' }}</dd>
                                    </div>

                                    <div>
                                        <dt>User Agent</dt>
                                        <dd class="activity-user-agent">
                                            {{ $log->user_agent ?: 'N/A' }}
                                        </dd>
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
