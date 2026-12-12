<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class Recipe extends Model
{
    protected $table = 'recipes';
    public $timestamps = false;

    protected $fillable = [
        'author_id',
        'user_id',
        'category_id',
        'title',
        'description',
        'cooking_time_minutes',
        'servings',
        'ingredients',
        'instructions',
        'thumbnail_url',
        'video_url',
        'is_premium',
    ];

    public function category()
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function author()
    {
        $fk = Schema::hasColumn('recipes', 'author_id') ? 'author_id' : 'user_id';
        return $this->belongsTo(User::class, $fk);
    }
}