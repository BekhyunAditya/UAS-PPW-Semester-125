<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Recipe extends Model
{
    protected $table = 'recipes';
    public $timestamps = false;

    protected $fillable = [
        'category_id', 'author_id', 'title', 'description',
        'ingredients', 'instructions', 'cooking_time_minutes',
        'servings', 'thumbnail_url', 'video_url', 'is_premium'
    ];

    public function category()
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'author_id');
    }
}