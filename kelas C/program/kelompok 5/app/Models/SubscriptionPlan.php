<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SubscriptionPlan extends Model
{
    protected $table = 'subscription_plans';
    public $timestamps = false;
    protected $fillable = ['plan_name', 'price', 'duration_days', 'description'];
}