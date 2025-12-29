<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Report extends Model
{
        protected $fillable = [
        'user_id','category_id','road_id',
        'title','slug','description',
        'severity','status',
        'lat','lng',
        'api_road_name','api_locality',
        'happened_at'
    ];

    public function user() { return $this->belongsTo(User::class); }
    public function category() { return $this->belongsTo(Category::class); }
    public function road() { return $this->belongsTo(Road::class); }
    public function confirmations() { return $this->hasMany(Confirmation::class); }


    protected static function booted()
    {
        static::creating(function ($report) {
            $report->slug = Str::slug($report->title) . '-' . Str::random(6);
        });
    }

    public function getRouteKeyName()
    {
        return 'slug';
    }

}
