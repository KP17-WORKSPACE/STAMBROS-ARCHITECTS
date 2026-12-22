<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Media;
use App\Models\MediaFolder;
use App\Services\MediaService;
use Illuminate\Http\Request;

class MediaController extends Controller
{
    private $service;

    public function __construct(MediaService $service)
    {
        $this->service = $service;
    }

    public function index(Request $request)
    {
        $this->authorize('media.view');
        $query = Media::latest('id');
        if ($request->filled('q')) {
            $like = '%' . addcslashes((string) $request->query('q'), '%_\\') . '%';
            $query->where(function ($q) use ($like) {
                $q->where('original_name', 'like', $like)->orWhere('title', 'like', $like)->orWhere('alt', 'like', $like);
            });
        }
        if ($request->filled('folder')) {
            $query->where('folder_id', (int) $request->query('folder'));
        }
        $media = $query->paginate(36)->withQueryString();
        if ($request->expectsJson()) {
            return response()->json(['items' => $media->getCollection()->map([$this, 'present']), 'next' => $media->nextPageUrl()]);
        }

        return view('admin.media', ['media' => $media, 'folders' => MediaFolder::orderBy('name')->pluck('name', 'id')->all()]);
    }

    public function present(Media $media): array
    {
        return ['id' => $media->id, 'path' => $media->path, 'url' => media_url($media->path), 'thumb' => $media->thumbUrl(), 'name' => $media->original_name, 'alt' => $media->alt];
    }

    public function store(Request $request)
    {
        $this->authorize('media.manage');
        $request->validate([
            'files' => 'required|array|max:20',
            // The pixel limit stops small files that need huge memory to open.
            'files.*' => 'file|mimetypes:image/jpeg,image/png,image/webp,image/gif|max:' . config('site.upload_max_kb') . '|dimensions:max_width=8000,max_height=8000',
            'folder_id' => 'nullable|exists:media_folders,id',
        ], ['files.*.mimetypes' => 'Use a JPG, PNG, WebP or GIF image.', 'files.*.max' => 'An image can be at most ' . round(config('site.upload_max_kb') / 1024) . ' MB.', 'files.*.dimensions' => 'An image can be at most 8000 pixels wide or high.']);
        $stored = collect($request->file('files'))->map(function ($file) use ($request) {
            return $this->service->store($file, $request->input('folder_id'));
        });

        return $request->expectsJson()
            ? response()->json(['items' => $stored->map([$this, 'present'])])
            : back()->with('success', $stored->count() . ' images added.');
    }

    public function update(Request $request, Media $media)
    {
        $this->authorize('media.manage');
        $media->update($request->validate([
            'title' => 'nullable|string|max:255', 'alt' => 'nullable|string|max:255', 'caption' => 'nullable|string|max:500',
            'folder_id' => 'nullable|exists:media_folders,id',
        ]));

        return back()->with('success', 'Image details saved.');
    }

    public function destroy(Media $media)
    {
        $this->authorize('media.manage');
        if ($usage = $this->service->usage($media)) {
            return back()->with('error', 'Not deleted. The image is used in: ' . implode(', ', $usage) . '.');
        }
        $this->service->delete($media);

        return back()->with('success', 'Image deleted.');
    }

    public function folder(Request $request)
    {
        $this->authorize('media.manage');
        MediaFolder::create($request->validate(['name' => 'required|string|max:100']));

        return back()->with('success', 'Folder added.');
    }
}
