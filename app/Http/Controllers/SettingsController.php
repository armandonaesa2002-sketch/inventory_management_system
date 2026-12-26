<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Models\PreparedBy;
use App\Models\DeviceType;
use App\Models\Department;
use App\Models\User;
use App\Models\AssetImportBatch;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;
use App\Models\Permission;
use App\Observers\ActivityObserver;
use App\Support\ActivityLogContext;

class SettingsController extends Controller
{
    
    public function settings()
    {
        $user = Auth::user();

        $isMainAdmin = $user->is_protected && $user->role === 'admin';

        // Load all permissions only once.
        $permissions = $isMainAdmin
            ? collect()
            : $user->permissions()->pluck('name')->flip();

        // All permission checks below are now in-memory.
        $permissionNames = [
            'view_device_types',
            'view_departments',
            'view_prepared_by',
            'view_import_batches',
            'view_users',
            'manage_device_types',
            'deactivate_device_types',
            'manage_departments',
            'deactivate_departments',
            'manage_prepared_by',
            'deactivate_prepared_by',
            'create_users',
            'edit_users',
            'change_user_status',
            'delete_users',
            'change_own_password',
            'edit_own_profile',
            'revert_import_batches',
            'view_activity_logs'
        ];

        $can = collect($permissionNames)->mapWithKeys(
            fn ($permission) => [
                $permission => $isMainAdmin || $permissions->has($permission)
            ]
        );

        $canViewDeviceTypes = $can['view_device_types'];
        $canViewDepartments = $can['view_departments'];
        $canViewPreparedBy = $can['view_prepared_by'];
        $canViewImportBatches = $can['view_import_batches'];
        $canViewUsers = $can['view_users'];

        $device_types = $canViewDeviceTypes
            ? DeviceType::all()
            : null;

        $departments = $canViewDepartments
            ? Department::all()
            : null;

        $preparedby_options = $canViewPreparedBy
            ? PreparedBy::all()
            : null;

        $asset_import_batch = $canViewImportBatches
            ? AssetImportBatch::with('users')
                ->paginate(10, ['*'], 'page_number')
                ->withQueryString()
                ->fragment('import_alert')
            : null;

        $users = $canViewUsers
            ? User::with('permissions')->orderBy('id', 'asc')->get()
            : collect();

        $data = compact(
            'device_types',
            'departments',
            'preparedby_options',
            'user',
            'users',
            'asset_import_batch',
            'canViewUsers',
            'canViewImportBatches',
            'canViewPreparedBy',
            'canViewDepartments',
            'canViewDeviceTypes',
            'can'
        );

        return view('inventories.settings', compact('data'));
    }

    public function add_device_type(Request $request)
    {
        // dd($request->all());
        $validator = Validator::make($request->all(), [
            'code' => ['required', 'string', 'max:50', 'unique:device_types,code'],
            'name' => ['required', 'string', 'max:100', 'unique:device_types,name'],
            'asset_prefix' => ['required', 'string', 'max:20'],
            'asset_identifier' => ['required', 'boolean'],
            'has_basic' => ['required', 'boolean'],
            'has_hardware' => ['sometimes', 'boolean'],
            'has_purchase' => ['sometimes', 'boolean'],
            'has_license_notes' => ['sometimes', 'boolean'],
        ]);

        if ($validator->fails()) {
            return back()
                ->withErrors($validator, 'devicetype')
                ->withInput()
                ->with('device_type_form_mode', 'add_device_type')->withFragment('assets');
        }
        $validated = $validator->validated();
        DeviceType::create([
            'code' => $validated['code'],
            'name' => $validated['name'],
            'asset_prefix' => $validated['asset_prefix'],
            'has_basic' => true,
            'has_hardware' => $request->boolean('has_hardware'),
            'has_purchase' => $request->boolean('has_purchase'),
            'has_license_notes' => $request->boolean('has_license_notes'),
            'identifier' => $request->boolean('asset_identifier'),
        ]);

        return back()->with('success-devicetype', 'Device type added successfully.')->withFragment('assets');
    }

    public function update(DeviceType $device_type, Request $request)
    {
        $validator = Validator::make($request->all(), [
            'code' => ['required', 'string', 'max:50', Rule::unique('device_types', 'code')->ignore($device_type->id)],
            'name' => ['required', 'string', 'max:100', Rule::unique('device_types', 'name')->ignore($device_type->id)],
            'asset_prefix' => ['required', 'string', 'max:20'],
            'asset_identifier' => ['required', 'boolean'],
            'has_basic' => ['required', 'boolean'],
            'has_hardware' => ['sometimes', 'boolean'],
            'has_purchase' => ['sometimes', 'boolean'],
            'has_license_notes' => ['sometimes', 'boolean'],
        ]);
        if ($validator->fails()) {
            return back()
                ->withErrors($validator, 'devicetype')
                ->withInput()
                ->with('edit_device_type_id', $device_type->id)->withFragment('assets');
        }
        $validated = $validator->validated();
        $changes = [
            'code' => $validated['code'],
            'name' => $validated['name'],
            'asset_prefix' => $validated['asset_prefix'],
            'identifier' => $request->boolean('asset_identifier'),
            'has_basic' => true,
            'has_hardware' => $request->boolean('has_hardware'),
            'has_purchase' => $request->boolean('has_purchase'),
            'has_license_notes' => $request->boolean('has_license_notes'),
        ];

        // Check kung may nabago
        $hasChanges = false;

        foreach ($changes as $column => $value) {
            if ($device_type->{$column} != $value) {
                $hasChanges = true;
                break;
            }
        }

        if (!$hasChanges) {
            return back()->with([
                'device_info' => 'No changes made.',
                'edit_device_type_id' => $device_type->id,
            ])->withFragment('assets');
        }

        $device_type->update($changes);

        return back()->with('success-devicetype', 'Device type updated successfully.')->withFragment('assets');
    }

    //DEACTIVATE AND ACTIVATE DEVICE TYPE
    public function toggle_device_type($id)
    {
        $device_type = DeviceType::findOrFail($id);

        $device_type->update([
            'is_active' => !$device_type->is_active,
        ]);

        $message = $device_type->is_active
            ? 'Device type activated successfully.'
            : 'Device type deactivated successfully.';

        return back()->with('success-devicetype', $message)->withFragment('assets');
    }

    public function add_department(Request $request)
    {
        // dd($request->all());
        $validator = Validator::make($request->all(), [
            'dept_code' => ['required', 'string', 'max:50', 'unique:departments,code'],
            'dept_name' => ['required', 'string', 'max:100', 'unique:departments,name'],
        ]);
        if ($validator->fails()) {
            return back()
                ->withErrors($validator, 'department')
                ->withInput()
                ->with('department_form_mode', 'add')->withFragment('department');
        }

        $validated = $validator->validated();

        Department::create([
            'code' => $validated['dept_code'],
            'name' => $validated['dept_name'],
        ]);

        return back()->with('success-department', 'Department added successfully.')->withFragment('department');
    }

    public function update_department(Department $department, Request $request)
    {
        // dd($request->all());
        $validator = Validator::make($request->all(), [
            'dept_code' => ['required', 'string', 'max:50', Rule::unique('departments', 'code')->ignore($department->id),],
            'dept_name' => ['required', 'string', 'max:100', Rule::unique('departments', 'name')->ignore($department->id),],
        ]);
        // Validation errors, including duplicate code/name
        if ($validator->fails()) {
            return back()
                ->withErrors($validator, 'department')
                ->withInput()
                ->with('edit_department_id', $department->id)->withFragment('department');
        }
        $validated = $validator->validated();

        $changes = [
            'code' => $validated['dept_code'],
            'name' => $validated['dept_name'],
        ];

        // Check kung may nabago
        $hasChanges = false;

        foreach ($changes as $column => $value) {
            if ($department->{$column} != $value) {
                $hasChanges = true;
                break;
            }
        }

        if (!$hasChanges) {
            return back()
                ->with('info', 'No changes made.')
                ->with('edit_department_id', $department->id)->withFragment('department');
        }

        $department->update($changes);

        return back()->with('success-department', 'Department updated successfully.')->withFragment('department');
    }

    //DEACTIVATE AND ACTIVATE DEPARTMENT
    public function toggle_department($id)
    {
        $department = Department::findOrFail($id);

        $department->update([
            'is_active' => !$department->is_active,
        ]);

        $message = $department->is_active
            ? 'Department activated successfully.'
            : 'Department deactivated successfully.';

        return back()->with('success-department', $message)->withFragment('department');
    }

    public function add_preparedby(Request $request)
    {
        // dd($request->all());
        $validator = Validator::make($request->all(), [
            'prep_code' => ['required', 'string', 'max:50', 'unique:prepared_by_options,code'],
            'prep_name' => ['required', 'string', 'max:100', 'unique:prepared_by_options,name'],
        ]);
        if ($validator->fails()) {
            return back()
                ->withErrors($validator, 'preparedby')
                ->withInput()
                ->with('preparedby_form_mode', 'add_preparedby')->withFragment('preparedby');
        }

        $validated = $validator->validated();

        PreparedBy::create([
            'code' => $validated['prep_code'],
            'name' => $validated['prep_name'],
        ]);

        return back()->with('success-preparedby', 'Department added successfully.')->withFragment('preparedby');
    }

    public function update_preparedby(PreparedBy $preparedby, Request $request)
    {
        // dd($request->all());
        $validator = Validator::make($request->all(), [
            'prep_code' => ['required', 'string', 'max:50', Rule::unique('prepared_by_options', 'code')->ignore($preparedby->id),],
            'prep_name' => ['required', 'string', 'max:100', Rule::unique('prepared_by_options', 'name')->ignore($preparedby->id),],
        ]);
        // Validation errors, including duplicate code/name
        if ($validator->fails()) {
            return back()
                ->withErrors($validator, 'preparedby')
                ->withInput()
                ->with('edit_preparedby_id', $preparedby->id)->withFragment('preparedby');
        }
        $validated = $validator->validated();

        $changes = [
            'code' => $validated['prep_code'],
            'name' => $validated['prep_name'],
        ];

        // Check kung may nabago
        $hasChanges = false;

        foreach ($changes as $column => $value) {
            if ($preparedby->{$column} != $value) {
                $hasChanges = true;
                break;
            }
        }

        if (!$hasChanges) {
            return back()
                ->with('info-preparedby', 'No changes made.')
                ->with('edit_preparedby_id', $preparedby->id)->withFragment('preparedby');
        }

        $preparedby->update($changes);

        return back()->with('success-preparedby', 'Name updated successfully.')->withFragment('preparedby');
    }
    //DEACTIVE AND ACTIVATE PREPAREDBY
    public function toggle_preparedby($id)
    {
        $preparedby = PreparedBy::findOrFail($id);

        $preparedby->update([
            'is_active' => !$preparedby->is_active,
        ]);

        $message = $preparedby->is_active
            ? 'Name activated successfully.'
            : 'Name deactivated successfully.';

        return back()->with('success-preparedby', $message)->withFragment('preparedby');
    }

    public function update_info(User $user_id, Request $request)
    {
        // dd($request->all());
        if (Auth::id() !== $user_id->id) {
            abort(403, 'You can only update your own profile.');
        }
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:50', Rule::unique('users', 'name')->ignore($user_id->id),],
            'email' => ['required', 'string', 'email', Rule::unique('users', 'email')->ignore($user_id->id),],
        ]);
        if ($validator->fails()) {
            return back()
                ->withErrors($validator, 'update-error')
                ->withInput()
                ->withFragment('account');
        }
        

        $validated = $validator->validated();

        $changes = [
            'name' => $validated['name'],
            'email' => $validated['email']
        ];
        $hasChanges = false;

        foreach ($changes as $column => $value) {
            if ($user_id->{$column} != $value) {
                $hasChanges = true;
                break;
            }
        }
        if (!$hasChanges) {
            return back()->with('no_change', 'No change made');
        }
        $user_id->update($changes);
        return back()->with('success-update', 'Info Successfully Updated');
    }

    public function change_password(Request $request)
    {
        // dd($request->all());
        $user = Auth::user();

        if (!$user) {
            abort(403);
        }
        $request->validateWithBag('password', [
            'current_password' => ['required', 'current_password'],
            'new_password' => ['required', 'string', 'min:8'],
            'confirm_password' => ['required', 'same:new_password',],
        ]);

        $request->user()->update([
            'password' => Hash::make($request->new_password),
        ]);

        return back()->with('success-password', 'Password changed successfully!');
    }

    private function defaultPermissions($role)
    {
        $permissions = [

            // ADMIN - Full operational access
            'admin' => [
                // Dashboard - Assets
                'view_assets',
                'create_asset',
                'create_multiple_assets',
                'edit_asset',
                'delete_asset',
                'import_assets',
                'export_assets',

                // User Assignment
                'view_assignments',
                'assign_assets',
                'edit_assignments',
                'delete_assignments',
                'return_assets',
                'undo_assignments',
                'complete_repairs',
                'download_liability',

                // Repair History
                'view_repair_history',

                // Ink Stock
                'view_ink_stock',
                'manage_ink_stock',
                'export_ink',
                'view_ink_transactions',
                'manage_ink_transactions',

                // Settings - Configurations
                'view_device_types',
                'manage_device_types',
                'deactivate_device_types',
                'view_departments',
                'manage_departments',
                'deactivate_departments',
                'view_prepared_by',
                'manage_prepared_by',
                'deactivate_prepared_by',

                // Import Batch
                'view_import_batches',
                'revert_import_batches',

                // Account Settings
                'edit_own_profile',
                'change_own_password',

                // User Management
                'view_users',
                'create_users',
                'edit_users',
                'delete_users',
                'change_user_status',
                'assign_user_roles',
                'manage_user_permissions',

                // Activity Log
                'view_activity_logs',
            ],

            // STAFF - Operational access, limited management
            'staff' => [
                // Dashboard - Assets
                'view_assets',
                'create_asset',
                'create_multiple_assets',
                'edit_asset',
                'export_assets',

                // User Assignment
                'view_assignments',
                'assign_assets',
                'edit_assignments',
                'return_assets',
                'complete_repairs',
                'download_liability',

                // Repair History
                'view_repair_history',

                // Ink Stock
                'view_ink_stock',
                'manage_ink_stock',
                'view_ink_transactions',
                'manage_ink_transactions',
                'export_ink',

                // Account Settings
                'edit_own_profile',
                'change_own_password',
            ],

            // GUEST - View only
            'guest' => [
                // Dashboard - Assets
                'view_assets',

                // User Assignment
                'view_assignments',

                // Repair History
                'view_repair_history',

                // Ink Stock
                'view_ink_stock',
                'view_ink_transactions',

                // Account Settings
                'edit_own_profile',
                'change_own_password',
            ],
        ];

        return $permissions[$role] ?? [];
    }

    public function create_account(Request $request, ActivityLogContext $activityContext)
    {
        $validator = Validator::make($request->all(),[
            'username' => 'required|string|max:255|unique:users,name',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:8',
            'role' => ['required', Rule::in(['admin', 'staff', 'guest'])],
        ]);
        if ($validator->fails()) {
            return back()
                ->withErrors($validator, 'user')
                ->withInput()
                ->with('user_form_mode', 'add_user')->withFragment('user_alert');
        }

        $validated = $validator->validated();

        if (
            $validated['role'] === 'admin' &&
            !$this->isMainAdmin()
        ) {
            abort(403, 'Only the Main Admin can create Admin accounts.');
        }

        
            $activityContext->start();

            try {

                DB::transaction(function () use ($validated) {

                    $user = User::create([
                        'name' => $validated['username'],
                        'email' => $validated['email'],
                        'password' => $validated['password'],
                        'role' => $validated['role'],
                        'status' => true,
                        'is_protected' => false,
                    ]);

                    $permissionIds = Permission::whereIn(
                        'name',
                        $this->defaultPermissions($validated['role'])
                    )->pluck('id')->toArray();

                    // Sync permissions
                    $changes = $user->permissions()->sync($permissionIds);

                    // Get newly assigned permission names
                    $newPermissions = Permission::whereIn(
                        'id',
                        $changes['attached']
                    )->pluck('name', 'id')->toArray();

                    // Log permission assignments
                    app(ActivityObserver::class)->logPermissionSync(
                        $user,
                        $changes,
                        [],
                        $newPermissions
                    );
                });

            } finally {
                $activityContext->end();
            }

        return back()->with('user-success', 'User created successfully.')->withFragment('user_alert');
    }
    public function update_account(Request $request, $id, ActivityLogContext $activityContext)
    {
        $user = User::findOrFail($id);

        if (!$this->canManageUser($user)) {
            abort(403, 'You are not allowed to edit this account.');
        }

        // Protect Main Admin
        if ($user->is_protected) {
            return back()->with('info-user', 'This account is protected.')
                ->with('edit_user_id', $user->id);
        }

        $validator = Validator::make($request->all(), [
            'username' => ['required','string','max:255', Rule::unique('users', 'name')->ignore($user->id)],
            'email' => 'required|email|max:255|unique:users,email,' . $user->id,
            'role' => 'required|in:admin,staff,guest',
            'password' => 'nullable|string|min:8',
            'permissions' => 'nullable|array',
            'permissions.*' => 'exists:permissions,name',
        ]);
        if ($validator->fails()) {
            return back()
                ->withErrors($validator, 'user')
                ->withInput()
                ->with('edit_user_id', $user->id)->withFragment('user_alert');
        }
        $validated = $validator->validated();

        // ROLE AUTHORIZATION CHECKS
        $roleChanged = $user->role !== $validated['role'];

        // Only Main Admin can promote Staff/Guest to Admin
        if (
            $roleChanged &&
            $validated['role'] === 'admin' &&
            !$this->isMainAdmin()
        ) {
            abort(403, 'Only the Main Admin can promote users to Admin.');
        }

        // Only Main Admin can demote an Additional Admin
        if (
            $user->role === 'admin' &&
            !$user->is_protected &&
            $validated['role'] !== 'admin' &&
            !$this->isMainAdmin()
        ) {
            abort(403, 'Only the Main Admin can change an Admin role.');
        }

        $permissionNames = $roleChanged
            ? $this->defaultPermissions($validated['role'])
            : ($validated['permissions'] ?? []);

        $permissionIds = Permission::whereIn(
            'name',
            $permissionNames
        )->pluck('id');

        $currentPermissions = $user->permissions()
            ->pluck('permissions.name')
            ->sort()
            ->values()
            ->all();

        $newPermissions = collect($permissionNames)
            ->sort()
            ->values()
            ->all();

        $hasChanges =
            $user->name !== $validated['username'] ||
            $user->email !== $validated['email'] ||
            $roleChanged ||
            !empty($validated['password']) ||
            $currentPermissions !== $newPermissions;

        if (!$hasChanges) {
            return back()
                ->with('info-user', 'No changes detected.')
                ->with('edit_user_id', $user->id)->withFragment('user_alert');
        }

        $allowedPermissions = $this->defaultPermissions(
            $validated['role']
        );

        $invalidPermissions = array_diff(
            $permissionNames,
            $allowedPermissions
        );

        if (!empty($invalidPermissions)) {
            return back()
                ->withErrors([
                    'permissions' => 'Selected permissions exceed the allowed scope of this role.'
                ], 'user')
                ->withInput()
                ->with('edit_user_id', $user->id)->withFragment('user_alert');
        }

        $activityContext->start();

            try {

        DB::transaction(function () use ($validated, $user, $permissionIds) {

            $user->update([
                'name' => $validated['username'],
                'email' => $validated['email'],
                'role' => $validated['role'],
            ]);

            // Update password only if provided
            if (!empty($validated['password'])) {
                $user->update([
                    'password' => $validated['password'],
                ]);
            }

            // Get existing permissions before sync
            $oldPermissions = $user->permissions()
                ->pluck('permissions.name', 'permissions.id')
                ->toArray();

            // Sync permissions
            $changes = $user->permissions()->sync($permissionIds);

            // Get newly assigned permissions
            $newPermissions = Permission::whereIn(
                'id',
                $changes['attached']
            )->pluck('name', 'id')->toArray();

            // Log permission changes
            app(ActivityObserver::class)->logPermissionSync(
                $user,
                $changes,
                $oldPermissions,
                $newPermissions
            );
        });

        } finally {
            $activityContext->end();
        }

        return back()->with('user-success', 'User account updated successfully.')->withFragment('user_alert');
    }
    //DEACTIVE AND ACTIVATE USER ACCOUNT
    public function toggle_user($id)
    {
        $user = User::findOrFail($id);

        if (!$this->canManageUser($user)) {
            abort(403, 'You are not allowed to change this account status.');
        }

        $user->update([
            'status' => !$user->status,
        ]);

        $message = $user->status
            ? 'Account activated successfully.'
            : 'Account deactivated successfully.';

        return back()->with('user-success', $message)->withFragment('user_alert');
    }
    public function delete_user($id){
        $user = User::findOrFail($id);
        if (!$this->canManageUser($user)) {
            abort(403, 'You are not allowed to delete this account.');
        }
        $user->delete();
        return back()->with('user-success', 'User successfully deleted')->withFragment('user_alert');
    }

    private function isMainAdmin(): bool
    {
        $user = Auth::user();

        return $user !== null
            && $user->is_protected
            && $user->role === 'admin';
    }

    private function canManageUser(User $targetUser): bool
    {
        $currentUser = Auth::user();

        if (!$currentUser) {
            return false;
        }

        // Main Admin can manage all accounts except own protected account
        if ($this->isMainAdmin()) {
            return !$targetUser->is_protected;
        }

        // Cannot manage own account through User Management
        if ($currentUser->id === $targetUser->id) {
            return false;
        }

        // Additional Admin cannot manage other Admin accounts
        if ($targetUser->role === 'admin') {
            return false;
        }

        return true;
    }
}
