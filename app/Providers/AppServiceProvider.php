<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Blade;
use App\Observers\ActivityObserver;
use App\Models\Asset;
use App\Models\AssetImportBatch;
use App\Models\Assignment;
use App\Models\Department;
use App\Models\DeviceType;
use App\Models\InkStock;
use App\Models\InkTransaction;
use App\Models\Permission;
use App\Models\PreparedBy;
use App\Models\RepairHistory;
use App\Models\User;
use App\Models\UserPermission;
use App\Support\ActivityLogContext;
use App\Models\Audit;
use App\Models\HardwareSpec;
use App\Models\Software;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(
            ActivityLogContext::class,
            fn () => new ActivityLogContext()
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        
        // Activity Logs Observers
        Asset::observe(ActivityObserver::class);
        AssetImportBatch::observe(ActivityObserver::class);
        Assignment::observe(ActivityObserver::class);
        Department::observe(ActivityObserver::class);
        DeviceType::observe(ActivityObserver::class);
        InkStock::observe(ActivityObserver::class);
        InkTransaction::observe(ActivityObserver::class);
        Permission::observe(ActivityObserver::class);
        PreparedBy::observe(ActivityObserver::class);
        RepairHistory::observe(ActivityObserver::class);
        User::observe(ActivityObserver::class);
        UserPermission::observe(ActivityObserver::class);
        Audit::observe(ActivityObserver::class);
        HardwareSpec::observe(ActivityObserver::class);
        Software::observe(ActivityObserver::class);

        Blade::directive('statusColor', function ($status) {
            return "<?php
                echo match($status) {
                    'Available' => 'stat-available',
                    'Assigned' => 'stat-assigned',
                    'For Repair' => 'stat-repair',
                    'Decommissioned' => 'stat-decom',
                    'Lost' => 'stat-lost',
                    'In Use' => 'stat-assigned',
                    'In progress' => 'stat-assigned',
                    'Cancelled' => 'stat-lost',
                    'Completed' => 'stat-available',
                    'Returned' => 'stat-available',
                    'IN' => 'stat-available',
                    'ADJUSTMENT' => 'stat-assigned',
                    'OUT' => 'stat-lost',
                    'In Stock' => 'stat-available',
                    'Low Stock' => 'stat-repair',
                    'Out of Stock' => 'stat-lost',
                    default => 'status-other',
                };
            ?>";
        });
    }
}
