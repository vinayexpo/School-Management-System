<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class GalleryFolder extends Model
{
    use HasUuids;

    protected $fillable = ['name', 'description', 'created_by'];

    public function images()
    {
        return $this->hasMany(GalleryImage::class, 'folder_id');
    }
}
