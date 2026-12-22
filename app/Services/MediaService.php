<?php

namespace App\Services;

use App\Models\Media;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\ImageManager;

class MediaService
{
    private const EXTENSIONS = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];

    /** Where an image path is used, so a picture on the website is not deleted by mistake. */
    private const USED_IN = [
        'services' => ['featured_image', 'gallery', 'body'], 'pages' => ['featured_image'], 'page_sections' => ['content', 'draft_content'],
        'portfolio_projects' => ['featured_image', 'before_image', 'after_image', 'body', 'design_approach', 'challenges', 'solutions'], 'portfolio_images' => ['path'],
        'articles' => ['featured_image', 'body'], 'authors' => ['photo'], 'team_members' => ['photo'], 'testimonials' => ['photo'],
        'seo_metadata' => ['og_image'], 'settings' => ['value'],
    ];

    /** Stores an image with resized WebP copies. The same file uploaded twice is stored once. */
    public function store(UploadedFile $file, ?int $folderId = null): Media
    {
        $hash = sha1_file($file->getRealPath());
        if ($existing = Media::where('sha1', $hash)->first()) {
            return $existing;
        }

        $mime = $file->getMimeType();
        $base = 'media/' . date('Y/m') . '/' . Str::limit(Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'image', 60, '') . '-' . Str::lower(Str::random(8));
        $disk = Storage::disk('public');
        // The extension comes from the detected type, never from the uploaded name.
        $path = $base . '.' . self::EXTENSIONS[$mime];

        $manager = new ImageManager(['driver' => 'gd']);
        $image = $manager->make($file->getRealPath());
        // Phone photos store their rotation in EXIF; without the extension they stay as saved.
        if (function_exists('exif_read_data')) {
            $image->orientate();
        }
        [$width, $height] = [$image->width(), $image->height()];
        // Re-encoding drops camera data such as the GPS position. GIFs keep their animation.
        $disk->put($path, $mime === 'image/gif' ? file_get_contents($file->getRealPath()) : (string) $image->encode(self::EXTENSIONS[$mime], 88));

        $variants = [];
        if ($mime !== 'image/gif') {
            foreach (config('site.image_widths') as $size) {
                $target = min($size, $width);
                $copy = (clone $image)->resize($target, null, function ($constraint) {
                    $constraint->aspectRatio();
                    $constraint->upsize();
                });
                $disk->put("$base-$target.webp", (string) $copy->encode('webp', 80));
                $variants[$target] = "$base-$target.webp";
                $copy->destroy();
                if ($target === $width) {
                    break;
                }
            }
        }
        $image->destroy();

        return Media::create([
            'folder_id' => $folderId, 'path' => $path, 'original_name' => Str::limit($file->getClientOriginalName(), 250, ''), 'mime_type' => $mime,
            'size' => $disk->size($path), 'width' => $width, 'height' => $height, 'variants' => $variants ?: null, 'sha1' => $hash, 'uploaded_by' => auth()->id(),
        ]);
    }

    /** @return string[] Tables that use the image. */
    public function usage(Media $media): array
    {
        // JSON columns store "/" as "\/", so match on the unique file name.
        $like = '%' . pathinfo($media->path, PATHINFO_FILENAME) . '%';
        $found = [];
        foreach (self::USED_IN as $table => $columns) {
            $used = DB::table($table)->where(function ($q) use ($columns, $like) {
                foreach ($columns as $column) {
                    $q->orWhere($column, 'like', $like);
                }
            })->exists();
            if ($used) {
                $found[] = str_replace('_', ' ', $table);
            }
        }

        return $found;
    }

    public function delete(Media $media): void
    {
        $media->delete();
        Storage::disk('public')->delete(array_merge([$media->path], array_values($media->variants ?? [])));
    }
}
