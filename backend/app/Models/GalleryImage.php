<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class GalleryImage extends Model
{
    use HasUuids;

    protected $fillable = ['folder_id', 'url', 'caption', 'uploaded_by'];

    public function folder()
    {
        return $this->belongsTo(GalleryFolder::class, 'folder_id');
    }
}
