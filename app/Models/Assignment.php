<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Asset;
use App\Models\Department;

class Assignment extends Model
{
    protected $table = 'assignments';

    protected $fillable = [
        'asset_id',
        'user_name',
        'department_id',
        'location',
        'status',
        'remarks',
        'designation',
        'inclusion',
        'preparedby_id',
        'release_date',
        'phone_number',
    ];

    protected function casts(): array
    {
        return [
            'release_date' => 'date',
        ];
    }

    // RELATION TO ASSET
    public function asset()
    {
        return $this->belongsTo(Asset::class);
    }
    public function department()
    {
        return $this->belongsTo(Department::class);
    }
}
