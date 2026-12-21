<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProjectResources extends Model
{
    use softDeletes;

    protected $fillable = [
        'project_id',
        'engineer_id',
        'resource_id',
        'quantity',
        'unit',
        'price',
        'supply_location',
        'user_id',
        'section_name',
        'note',
        "tax",
        "price_after_tax",
    ];


    protected $appends = [
        'resource_name'
    ];


    public function getResourceNameAttribute()
    {
        return $this->resource()->first()->name ?? null;
    }

    public function project()
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    public function projectEngineer()
    {
        return $this->belongsTo(User::class, 'engineer_id');
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function resource()
    {
        return $this->belongsTo(Resource::class, 'resource_id');
    }

    public function location()
    {
        return $this->belongsTo(Location::class, 'location_id');
    }
}
