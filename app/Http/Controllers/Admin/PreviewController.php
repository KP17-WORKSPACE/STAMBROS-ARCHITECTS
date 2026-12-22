<?php

namespace App\Http\Controllers\Admin;

use App\Admin\Registry;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Site\ContentController;
use App\Http\Controllers\Site\PageController;
use App\Models\Page;

class PreviewController extends Controller
{
    public function show(string $key, int $id)
    {
        $renderers = ['services' => 'renderService', 'portfolio' => 'renderProject', 'articles' => 'renderArticle'];
        abort_unless($key === 'pages' || isset($renderers[$key]), 404);
        $resource = Registry::find($key);
        $this->authorize($resource->permission . '.view');
        $record = ($resource->model)::findOrFail($id);

        return $record instanceof Page
            ? app(PageController::class)->render($record, true)
            : app(ContentController::class)->{$renderers[$key]}($record, true);
    }
}
