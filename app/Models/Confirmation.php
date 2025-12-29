<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Confirmation extends Model
{
    public function report() { return $this->belongsTo(Report::class); }
    public function user() { return $this->belongsTo(User::class); }

}
