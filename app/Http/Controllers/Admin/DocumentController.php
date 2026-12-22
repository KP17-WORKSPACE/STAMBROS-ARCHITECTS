<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Document;
use App\Models\Lead;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Private files. They are stored outside the web root and served only after a permission check. */
class DocumentController extends Controller
{
    public const CATEGORIES = ['drawing' => 'Architectural drawing', 'floor_plan' => 'Floor plan', 'boq' => 'BOQ', 'quotation' => 'Quotation', 'contract' => 'Contract', 'client' => 'Client document', 'approval' => 'Approval', 'photo' => 'Site photograph', 'report' => 'Project report', 'other' => 'Other'];

    private const TYPES = ['leads' => Lead::class, 'clients' => Client::class, 'projects' => Project::class];

    private const EXTENSIONS = ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'heic', 'doc', 'docx', 'xls', 'xlsx', 'csv', 'ppt', 'pptx', 'txt', 'dwg', 'dxf', 'skp', 'zip'];

    public function store(Request $request, string $type, int $id)
    {
        abort_unless(isset(self::TYPES[$type]), 404);
        $owner = (self::TYPES[$type])::findOrFail($id);
        $this->check($owner, 'manage');
        $request->validate([
            'category' => 'required|in:' . implode(',', array_keys(self::CATEGORIES)),
            'files' => 'required|array|max:10',
            'files.*' => ['file', 'max:' . (int) config('site.upload_max_kb') * 5, function ($attribute, $file, $fail) {
                if (!in_array(strtolower($file->getClientOriginalExtension()), self::EXTENSIONS, true)) {
                    $fail('This file type is not allowed: ' . $file->getClientOriginalName());
                }
            }],
        ]);
        foreach ($request->file('files') as $file) {
            $name = Str::random(40) . '.' . strtolower($file->getClientOriginalExtension());
            $owner->documents()->create([
                'category' => $request->input('category'),
                'original_name' => Str::limit($file->getClientOriginalName(), 250, ''),
                'path' => $file->storeAs('documents/' . $type . '/' . $id, $name, 'local'),
                'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                'size' => $file->getSize(),
                'uploaded_by' => $request->user()->id,
            ]);
        }

        return back()->with('success', 'Files added.');
    }

    public function show(Document $document)
    {
        $this->check($document->documentable, 'view');

        return Storage::disk('local')->download($document->path, $document->original_name, ['X-Content-Type-Options' => 'nosniff']);
    }

    public function destroy(Document $document)
    {
        $this->check($document->documentable, 'manage');
        $document->delete();
        Storage::disk('local')->delete($document->path);

        return back()->with('success', 'File deleted.');
    }

    private function check($owner, string $ability): void
    {
        abort_unless($owner, 404);
        if ($owner instanceof Lead) {
            $this->authorize($ability === 'view' ? 'view' : 'update', $owner);
        } else {
            $this->authorize(($owner instanceof Client ? 'clients.' : 'projects.') . $ability);
        }
    }
}
