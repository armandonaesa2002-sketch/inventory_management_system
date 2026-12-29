<?php

namespace App\Observers;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use App\Support\ActivityLogContext;

class ActivityObserver
{
    private array $excludedFields = [
        'password',
        'remember_token',
        'api_token',
        'access_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'created_at',
        'updated_at',
    ];

    public function __construct(
        private ActivityLogContext $activityContext
    ) {}

    public function created(Model $model): void
    {
        if ($model instanceof \App\Models\UserPermission) {
            return;
        }
        $this->log(
            $model,
            'created',
            [],
            $model->getAttributes()
        );
    }

    public function updated(Model $model): void
    {
        $changes = $model->getChanges();

        $ignoredFields = array_merge(
            $this->excludedFields,
            ['updated_at']
        );

        foreach ($ignoredFields as $field) {
            unset($changes[$field]);
        }

        if (empty($changes)) {
            return;
        }

        $oldValues = [];

        foreach (array_keys($changes) as $key) {
            $oldValues[$key] = $model->getOriginal($key);
        }

        $this->log(
            $model,
            'updated',
            $oldValues,
            $changes
        );
    }

    public function deleted(Model $model): void
    {
        if ($model instanceof \App\Models\UserPermission) {
            return;
        }
        $this->log(
            $model,
            'deleted',
            $model->getAttributes(),
            []
        );
    }

    private function log(
        Model $model,
        string $action,
        array $oldValues,
        array $newValues
    ): void {
        $excluded = array_flip($this->excludedFields);

        $oldValues = array_diff_key($oldValues, $excluded);
        $newValues = array_diff_key($newValues, $excluded);

        ActivityLog::create([
            'user_id' => Auth::id(),
            'activity_group_id' => $this->activityContext->current(),
            'action' => $action,
            'module' => class_basename($model),
            'description' => ucfirst($action) . ' ' .
                class_basename($model),

            'subject_type' => get_class($model),
            'subject_id' => $model->getKey(),
            'subject_name' => $this->resolveSubjectName($model),

            'old_values' => $oldValues,
            'new_values' => $newValues,

            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
    }

    public function logPermissionSync(
        Model $user,
        array $changes,
        array $oldPermissions,
        array $newPermissions
    ): void {
        // Newly assigned permissions
        foreach ($changes['attached'] ?? [] as $permissionId) {
            $this->logPermissionChange(
                $user,
                'assigned',
                $permissionId,
                null,
                $newPermissions[$permissionId] ?? 'Unknown Permission'
            );
        }

        // Removed permissions
        foreach ($changes['detached'] ?? [] as $permissionId) {
            $this->logPermissionChange(
                $user,
                'removed',
                $permissionId,
                $oldPermissions[$permissionId] ?? 'Unknown Permission',
                null
            );
        }
    }

    private function logPermissionChange(
        Model $user,
        string $action,
        int $permissionId,
        ?string $oldPermission,
        ?string $newPermission
    ): void {
        ActivityLog::create([
            'user_id' => Auth::id(),
            'activity_group_id' => $this->activityContext->current(),
            'action' => $action,
            'module' => 'UserPermission',
            'description' => ucfirst($action) . ' permission: ' .
                ($newPermission ?? $oldPermission),

            'subject_type' => get_class($user),
            'subject_id' => $user->getKey(),
            'subject_name' => $user instanceof \App\Models\User
                            ? $user->name
                            : null,

            'old_values' => $oldPermission ? [
                'permission_id' => $permissionId,
                'permission_name' => $oldPermission,
            ] : [],

            'new_values' => $newPermission ? [
                'permission_id' => $permissionId,
                'permission_name' => $newPermission,
            ] : [],

            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
    }

    // SUBJECT NAME LABEL 
    private function resolveSubjectName(Model $model): string
    {
        $resolvers = [
            'User' => fn ($m) => $m->name,

            'Asset' => fn ($m) => $m->asset_tag,

            'Assignment' => fn ($m) =>
                $m->asset?->asset_tag,

            'Department' => fn ($m) => $m->name,

            'DeviceType' => fn ($m) => $m->name,

            'InkStock' => fn ($m) =>
                trim($m->brand . ' ' . $m->type . ': ' . $m->color),
        ];

        $resolver = $resolvers[class_basename($model)] ?? null;

        $name = $resolver ? $resolver($model) : null;

        return filled($name)
            ? (string) $name
            : class_basename($model) . ' #' . $model->getKey();
    }
}
