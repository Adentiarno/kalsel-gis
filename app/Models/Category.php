<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Category extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'icon',
        'public_id',
    ];


    public function getIconUrlAttribute()
    {
        $val = $this->icon ?? $this->icon_path ?? null;
        if (!$val) return null;
        if (preg_match('/^https?:\/\//i', $val)) return $val;
        return \Illuminate\Support\Facades\Storage::url($val);
    }

}
