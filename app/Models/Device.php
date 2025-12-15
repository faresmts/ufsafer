<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Device extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'camera_ip_address',
    ];

    public function activeAlert(): HasOne
    {
        return $this->hasOne(Alert::class)->whereNull('resolved_at')->latestOfMany();
    }
}
