<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\GalleryFolder;
use App\Models\GalleryImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class GalleryController extends Controller
{
    private function formatFolder(GalleryFolder $folder): array
    {
        return [
            'id'          => $folder->id,
            'name'        => $folder->name,
            'title'       => $folder->name,   // alias for frontend
            'description' => $folder->description,
            'created_at'  => $folder->created_at,
            'images_count'=> $folder->images_count ?? 0,
        ];
    }

    private function formatImage(GalleryImage $image): array
    {
        return [
            'id'        => $image->id,
            'folder_id' => $image->folder_id,
            'url'       => $image->url,
            'image_url' => $image->url,   // alias for frontend
            'caption'   => $image->caption,
            'created_at'=> $image->created_at,
        ];
    }

    public function folders()
    {
        $folders = GalleryFolder::withCount('images')->orderBy('created_at', 'desc')->get();
        return response()->json($folders->map(fn($f) => $this->formatFolder($f)));
    }

    public function storeFolder(Request $request)
    {
        $data = $request->validate([
            'name'        => 'nullable|string',
            'title'       => 'nullable|string',
            'description' => 'nullable|string',
        ]);
        $name = $data['name'] ?? $data['title'] ?? null;
        if (!$name) return response()->json(['message' => 'Name is required'], 422);

        $folder = GalleryFolder::create([
            'name'        => $name,
            'description' => $data['description'] ?? null,
            'created_by'  => $request->user()->id,
        ]);
        return response()->json($this->formatFolder($folder), 201);
    }

    public function updateFolder(Request $request, string $id)
    {
        $folder = GalleryFolder::findOrFail($id);
        $data = $request->validate([
            'name'        => 'nullable|string',
            'title'       => 'nullable|string',
            'description' => 'nullable|string',
        ]);
        $name = $data['name'] ?? $data['title'] ?? null;
        if ($name) $folder->name = $name;
        if (isset($data['description'])) $folder->description = $data['description'];
        $folder->save();
        return response()->json($this->formatFolder($folder));
    }

    public function destroyFolder(string $id)
    {
        GalleryFolder::findOrFail($id)->delete();
        return response()->json(['message' => 'Deleted']);
    }

    public function images(Request $request)
    {
        $query = GalleryImage::with('folder');
        if ($request->has('folder_id')) $query->where('folder_id', $request->folder_id);
        $images = $query->orderBy('created_at', 'desc')->get();
        return response()->json($images->map(fn($img) => $this->formatImage($img)));
    }

    public function storeImage(Request $request)
    {
        $request->validate([
            'folder_id' => 'nullable|uuid|exists:gallery_folders,id',
            'caption'   => 'nullable|string',
        ]);

        $url = null;

        // Handle file upload
        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('gallery', 'public');
            $url  = Storage::url($path);
        } elseif ($request->has('url')) {
            $url = $request->input('url');
        } elseif ($request->has('image_url')) {
            $url = $request->input('image_url');
        }

        if (!$url) {
            return response()->json(['message' => 'No image provided'], 422);
        }

        $image = GalleryImage::create([
            'folder_id'   => $request->input('folder_id'),
            'url'         => $url,
            'caption'     => $request->input('caption'),
            'uploaded_by' => $request->user()->id,
        ]);

        return response()->json($this->formatImage($image), 201);
    }

    public function updateImage(Request $request, string $id)
    {
        $image = GalleryImage::findOrFail($id);
        $data = $request->validate(['caption' => 'nullable|string']);
        $image->update($data);
        return response()->json($this->formatImage($image));
    }

    public function destroyImage(string $id)
    {
        GalleryImage::findOrFail($id)->delete();
        return response()->json(['message' => 'Deleted']);
    }
}
