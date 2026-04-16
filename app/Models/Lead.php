<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Lead extends Model
{

    public $timestamps=true;
    protected $guarded = [];

    public function performance()
    {
        // লেটেস্ট অডিট রিপোর্টটি পাওয়ার জন্য
        return $this->hasOne(WebsitePerformances::class)->latestOfMany();
    }

    public function allAudits()
    {
        // সব অডিট হিস্টোরি দেখার জন্য
        return $this->hasMany(WebsitePerformances::class);
    }
}
