<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Spot extends Model
{
    use HasFactory;

    protected $guarded = [];

    /** Relation table */
    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    /** Accessor image */
    public function getImagePath()
    {
        if ($this->image_path) {
            return $this->image_path;
        }

        return'https://placehold.co/600x400?text=No+Image';
    }


    public function getImageUrlAttribute()
    {
        $path = $this->getImagePath();
        if (!$path) return null;
        if (preg_match('/^https?:\/\//i', $path)) {
            return $path;
        }
        return \Illuminate\Support\Facades\Storage::url($path);
    }

}
