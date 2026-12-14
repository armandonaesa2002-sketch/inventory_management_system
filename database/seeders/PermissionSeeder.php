<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Permission;

class PermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $permissions = [
            // Dashboard - Assets
            ['name' => 'view_assets', 'label' => 'View Assets'],
            ['name' => 'create_asset', 'label' => 'Add Single Asset'],
            ['name' => 'create_multiple_assets', 'label' => 'Add Multiple Assets'],
            ['name' => 'edit_asset', 'label' => 'Edit Asset'],
            ['name' => 'delete_asset', 'label' => 'Delete Asset'],
            ['name' => 'import_assets', 'label' => 'Import Assets'],
            ['name' => 'export_assets', 'label' => 'Export Assets'],

            // Dashboard - User Assignment
            ['name' => 'view_assignments', 'label' => 'View Assignments'],
            ['name' => 'assign_assets', 'label' => 'Assign Assets'],
            ['name' => 'edit_assignments', 'label' => 'Edit Assignments'],
            ['name' => 'delete_assignments', 'label' => 'Delete Assignments'],
            ['name' => 'return_assets', 'label' => 'Return Assets'],
            ['name' => 'undo_assignments', 'label' => 'Undo Assignments'],
            ['name' => 'complete_repairs', 'label' => 'Complete Repairs'],
            ['name' => 'download_liability', 'label' => 'Download Liability'],

            // Dashboard - Repair History
            ['name' => 'view_repair_history', 'label' => 'View Repair History'],

            // Ink Stock
            ['name' => 'view_ink_stock', 'label' => 'View Ink Stock'],
            ['name' => 'manage_ink_stock', 'label' => 'Manage Ink Stock'],
            ['name' => 'export_ink', 'label' => 'Export Ink'],
            ['name' => 'view_ink_transactions', 'label' => 'View Ink Transactions'],
            ['name' => 'manage_ink_transactions', 'label' => 'Manage Ink Transactions'],

            // Settings - Configurations
            ['name' => 'view_device_types', 'label' => 'View Device Types'],
            ['name' => 'manage_device_types', 'label' => 'Manage Device Types'],
            ['name' => 'deactivate_device_types', 'label' => 'Deactivate Device Types'],
            ['name' => 'view_departments', 'label' => 'View Departments'],
            ['name' => 'manage_departments', 'label' => 'Manage Departments'],
            ['name' => 'deactivate_departments', 'label' => 'Deactivate Departments'],
            ['name' => 'view_prepared_by', 'label' => 'View Prepared By'],
            ['name' => 'manage_prepared_by', 'label' => 'Manage Prepared By'],
            ['name' => 'deactivate_prepared_by', 'label' => 'Deactivate Prepared By'],

            // Settings - Import Batch
            ['name' => 'view_import_batches', 'label' => 'View Import Batches'],
            ['name' => 'revert_import_batches', 'label' => 'Revert Import Batches'],

            // Account Settings
            ['name' => 'edit_own_profile', 'label' => 'Edit Own Profile'],
            ['name' => 'change_own_password', 'label' => 'Change Own Password'],

            // User Management
            ['name' => 'view_users', 'label' => 'View Users'],
            ['name' => 'create_users', 'label' => 'Create Users'],
            ['name' => 'edit_users', 'label' => 'Edit Users'],
            ['name' => 'delete_users', 'label' => 'Delete Users'],
            ['name' => 'change_user_status', 'label' => 'Change User Status'],
            ['name' => 'assign_user_roles', 'label' => 'Assign User Roles'],
            ['name' => 'manage_user_permissions', 'label' => 'Manage User Permissions'],
        ];

        foreach ($permissions as $permission) {
            Permission::updateOrCreate(
                ['name' => $permission['name']],
                ['label' => $permission['label']]
            );
        }
    }
}
