<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\AssignmentController;
use App\Http\Controllers\InkStockController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\PasswordResetController;
use Mockery\Generator\StringManipulation\Pass\Pass;
use App\Http\Controllers\AssetImportController;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\ActivityLogController;

Route::get('/', function () {
    if (Auth::check()) {
        return redirect('/inventory');
    }

    return redirect('/login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLogin'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:5,1');
    Route::get('/forgot', [PasswordResetController::class, 'forgot'])->name('auth.forgot');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])->name('password.email');
    Route::get('/reset-password/{token}', function ($token) {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => request()->query('email')
        ]);
    })->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'resetPassword'])->name('password.update');
});

Route::post('/logout', [LoginController::class, 'logout'])->middleware('auth')->name('logout');


Route::middleware(['auth', 'active'])->group(function () {

    Route::get('/inventory/asset_tag/{type}', [InventoryController::class, 'generate_tag']);
    //Mismong Page na ivivisit ni user '/inventory'
    // Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');
    Route::get('/inventory/create', [InventoryController::class, 'create'])->middleware('permission:create_asset')->name('inventory.create');
    Route::post('/inventory/add_stock', [InventoryController::class, 'add_stock'])->middleware('permission:create_asset')->name('inventory.add_stock');
    Route::get('/inventory/{asset}/edit', [InventoryController::class, 'edit_stock'])->middleware('permission:edit_asset')->name('inventory.edit');
    Route::put('/inventory/{asset}/update', [InventoryController::class, 'update_stock'])->middleware('permission:edit_asset')->name('inventory.update');
    Route::get('/inventory/{asset}/remove', [InventoryController::class, 'remove_stock'])->middleware('permission:delete_asset')->name('inventory.remove');
    Route::delete('/inventory/{asset}/delete', [InventoryController::class, 'delete_stock'])->middleware('permission:delete_asset')->name('inventory.delete');
    Route::get('/inventory', [InventoryController::class, 'display_index'])->name('inventory.display_index');
    Route::put('/inventory/{asset}/update', [InventoryController::class, 'update_asset'])->middleware('permission:edit_asset')->name('inventory.update_asset');

    //Assignment Route
    Route::get('/inventory/assign', [AssignmentController::class, 'assign'])->middleware('permission:assign_assets')->name('inventory.assign');
    Route::put('/inventory/assign-user', [AssignmentController::class, 'assign_user'])->middleware('permission:assign_assets')->name('inventory.assign_user');
    //edit Assignment
    Route::get('/inventory/{assignment}/edit_assignment', [AssignmentController::class, 'edit_assignment'])->middleware('permission:edit_assignments')->name('inventory.edit_assignment');
    Route::put('/inventory/{assignment}/update_assignment', [AssignmentController::class, 'update_assignment'])->middleware('permission:edit_assignments')->name('inventory.update_assignment');
    Route::get('/inventory/{assignment}/delete_assignment', [AssignmentController::class, 'delete_assignment'])->middleware('permission:delete_assignments')->name('inventory.delete_assignment');
    Route::delete('/inventory/{assignment}/remove_assignment', [AssignmentController::class, 'remove_assignment'])->middleware('permission:delete_assignments')->name('inventory.remove_assignment');
    //Return Assignment
    Route::get('/inventory/{assignment}/returnpage_assignment', [AssignmentController::class, 'returnpage_assignment'])->middleware('permission:return_assets')->name('inventory.returnpage_assignment');
    Route::put('/inventory/{assignment}/confirm_return', [AssignmentController::class, 'confirm_return'])->middleware('permission:return_assets')->name('inventory.confirm_return');
    //Undo Return
    Route::put('/inventory/{assignment}/undo_return', [AssignmentController::class, 'undo_return'])->middleware('permission:undo_assignments')->name('inventory.undo_return');
    //Mark as complete
    Route::post('/inventory/{id}/mark_as_complete', [AssignmentController::class, 'mark_as_complete'])->middleware('permission:complete_repairs')->name('inventory.mark_as_complete');
    //Multiple Creation
    Route::get('/inventory/create_multiple', [InventoryController::class, 'create_multiple'])->middleware('permission:create_multiple_assets')->name('inventory.create_multiple');
    Route::post('/inventory/confirm_multipleCreate', [InventoryController::class, 'confirm_multipleCreate'])->middleware('permission:create_multiple_assets')->name('inventory.confirm_multipleCreate');
    //View Asset
    Route::get('/inventory/{asset}/view_asset', [InventoryController::class, 'view_asset'])->middleware('permission:view_assets')->name('inventory.view_asset');
    //Liability Form
    Route::get('/inventory/{assignment}/liability_form', [AssignmentController::class, 'print_liabilityform'])->middleware('permission:download_liability')->name('inventory.liability_form');
    //Export Excel
    Route::get('/inventory/export', [InventoryController::class, 'export'])->middleware('permission:export_assets')->name('inventory.export');
    //Ink Stock
    Route::get('/inventory/ink_stock', [InkStockController::class, 'ink_stock'])->name('inventory.ink_stock');
    Route::get('/inventory/add_ink_page', [InkStockController::class, 'add_ink_page'])->middleware('permission:manage_ink_stock')->name('inventory.add_ink_page');
    Route::post('/inventory/create_ink', [InkStockController::class, 'create_ink'])->middleware('permission:manage_ink_stock')->name('inventory.create_ink');
    Route::get('/inventory/add_multipleink', [InkStockController::class, 'add_multipleink'])->middleware('permission:manage_ink_stock')->name('inventory.add_multipleink');
    Route::post('/inventory/create_multipleink', [InkStockController::class, 'create_multipleink'])->middleware('permission:manage_ink_stock')->name('inventory.create_multipleink');
    Route::get('/inventory/{ink}/edit_ink', [InkStockController::class, 'edit_ink'])->middleware('permission:manage_ink_stock')->name('inventory.edit_ink');
    Route::post('/inventory/{ink}/update_ink', [InkStockController::class, 'update_ink'])->middleware('permission:manage_ink_stock')->name('inventory.update_ink');
    Route::get('/inventory/{ink}/delete_ink', [InkStockController::class, 'delete_ink'])->middleware('permission:manage_ink_stock')->name('inventory.delete_ink');
    Route::post('/inventory/{ink}/remove_ink', [InkStockController::class, 'remove_ink'])->middleware('permission:manage_ink_stock')->name('inventory.remove_ink');
    Route::get('/inventory/ink_export', [InkStockController::class, 'ink_export'])->middleware('permission:export_ink')->name('inventory.ink_export');
    //Ink Transaction
    Route::get('/inventory/transaction_form', [InkStockController::class, 'transaction_form'])->middleware('permission:manage_ink_transactions')->name('inventory.transaction_form');
    Route::post('/inventory/transact_form', [InkStockController::class, 'transact_form'])->middleware('permission:manage_ink_transactions')->name('inventory.transact_form');
    //Settings
    Route::get('/inventory/settings', [SettingsController::class, 'settings'])->name('inventory.settings');
    Route::POST('/device_type', [SettingsController::class, 'add_device_type'])->middleware('permission:manage_device_types')->name('device_type');
    Route::put('/device_type/{device_type}', [SettingsController::class, 'update'])->middleware('permission:manage_device_types')->name('device_types.update');
    Route::POST('/department', [SettingsController::class, 'add_department'])->middleware('permission:manage_departments')->name('department');
    Route::put('/department/{department}', [SettingsController::class, 'update_department'])->middleware('permission:manage_departments')->name('department.update');

    Route::POST('/preparedby', [SettingsController::class, 'add_preparedby'])->middleware('permission:manage_prepared_by')->name('preparedby');
    Route::put('/preparedby/{preparedby}', [SettingsController::class, 'update_preparedby'])->middleware('permission:manage_prepared_by')->name('preparedby.update');

    Route::patch('/device_type/{device_type}/toggle', [SettingsController::class, 'toggle_device_type'])->middleware('permission:deactivate_device_types')->name('device_types.toggle');
    Route::patch('/department/{deparment}/toggle', [SettingsController::class, 'toggle_department'])->middleware('permission:deactivate_departments')->name('department.toggle');
    Route::patch('/preparedby/{preparedby}/toggle', [SettingsController::class, 'toggle_preparedby'])->middleware('permission:deactivate_prepared_by')->name('preparedby.toggle');


    Route::POST('/update_info/{user_id}', [SettingsController::class, 'update_info'])->middleware('permission:edit_own_profile')->name('update_info');
    Route::POST('/change_password', [SettingsController::class, 'change_password'])->middleware('permission:change_own_password')->name('change_password');

    Route::post('/assets/import/preview', [AssetImportController::class, 'preview'])->middleware('permission:import_assets')->name('assets.import.preview');
    Route::get('/assets/import', function () {
        return view('assets.import');
    })->middleware('permission:import_assets')->name('assets.import.form');

    Route::post('/assets/import/confirm', [AssetImportController::class, 'confirm'])->middleware('permission:import_assets')->name('assets.import.confirm');

    Route::get('/assets/import/download-failed', [AssetImportController::class, 'downloadFailed'])->name('assets.import.download-failed');

    Route::post('/assets/import/{id}/revert', [AssetImportController::class, 'revert'])->middleware('permission:revert_import_batches')->name('assets.import.revert');
    
    // USER MANAGEMENT

Route::post('/create_account', [SettingsController::class, 'create_account'])
    ->middleware('permission:create_users')
    ->name('create_account');

Route::put('/update_account/{id}', [SettingsController::class, 'update_account'])
    ->middleware('permission:edit_users')
    ->name('update_account');

Route::patch('/user/{id}/toggle', [SettingsController::class, 'toggle_user'])
    ->middleware('permission:change_user_status')
    ->name('user.toggle');

Route::delete('/user/{id}/delete', [SettingsController::class, 'delete_user'])
    ->middleware('permission:delete_users')
    ->name('user.delete');
    
    
    Route::get('/activity-logs', [ActivityLogController::class, 'index'])
        ->middleware('permission:view_activity_logs')
        ->name('activity-logs.index');

});













// Route::resource('inventory', 'InventoryController');
// 	Route::prefix('inventory')->as('inventory.')->group(function() {
// 		Route::prefix('/delete')->group(function() {
// 			Route::delete('/all', 'InventoryController@destroyAll')->name('destroy-all');
// 			Route::delete('/multiple', 'InventoryController@multipleDestroy')->name('multiple-destroy');
// 		});
// 	});