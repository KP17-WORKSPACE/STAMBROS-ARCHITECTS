<?php

namespace App\Admin\Resources;

use App\Admin\Resource;
use App\Models\Redirect;
use App\Services\Seo\RedirectService;
use Illuminate\Database\Eloquent\Model;

class RedirectResource extends Resource
{
    public $model = Redirect::class;
    public $label = 'Redirect';
    public $plural = 'Redirects';
    public $permission = 'seo';
    public $search = ['from_path', 'to_url'];
    public $help = 'Sends an old address to a new one. Changing a slug adds one here automatically.';

    public function columns(): array
    {
        return [
            'Old address' => 'from_path',
            'Goes to' => 'to_url',
            'Type' => 'status_code',
            'Used' => 'hits',
            'Active' => self::yesNo('is_active'),
        ];
    }

    public function fields(Model $record): array
    {
        return [
            'Redirect' => [
                $this->field('from_path', 'Old address', 'text', ['required' => true, 'max' => 500, 'help' => 'For example /old-page']),
                $this->field('to_url', 'New address', 'text', ['max' => 1000, 'rules' => ['regex:~^(/(?!/)|https?://)~'], 'help' => 'For example /services/interior-design. Leave empty only for "Removed".']),
                $this->field('status_code', 'Type', 'select', ['options' => [301 => '301 Moved permanently', 302 => '302 Temporary', 410 => '410 Removed'], 'required' => true]),
                $this->field('reason', 'Reason'),
                $this->field('is_active', 'Active', 'toggle', ['default' => true]),
            ],
        ];
    }

    public function problems(Model $record, array $data): array
    {
        $from = Redirect::normalise($data['from_path']);
        if ($from === '/' || strpos($from . '/', '/admin/') === 0) {
            return ['from_path' => 'This address cannot be redirected.'];
        }
        if (Redirect::where('from_path', $from)->where('id', '!=', $record->id ?? 0)->exists()) {
            return ['from_path' => 'There is already a redirect for this address.'];
        }
        if ((int) $data['status_code'] !== 410 && empty($data['to_url'])) {
            return ['to_url' => 'Enter the new address.'];
        }
        $problem = app(RedirectService::class)->problem($from, $data['to_url'] ?? null, $record->id);
        if ($problem === 'loop') {
            return ['to_url' => 'This would send visitors in a circle.'];
        }
        if ($problem === 'chain') {
            return ['to_url' => 'This address redirects again. Enter the final address.'];
        }

        return [];
    }

    public function beforeSave(Model $record, array $data): array
    {
        $data['from_path'] = Redirect::normalise($data['from_path']);
        if ((int) $data['status_code'] === 410) {
            $data['to_url'] = null;
        }
        if (!$record->exists) {
            $data['created_by'] = auth()->id();
        }

        return $data;
    }
}
