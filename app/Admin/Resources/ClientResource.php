<?php

namespace App\Admin\Resources;

use App\Admin\Resource;
use App\Models\Client;
use Illuminate\Database\Eloquent\Model;

class ClientResource extends Resource
{
    public $model = Client::class;
    public $label = 'Client';
    public $plural = 'Clients';
    public $permission = 'clients';
    public $search = ['name', 'company_name', 'email', 'phone'];
    public $sort = ['name', 'asc'];

    public function columns(): array
    {
        return [
            'Name' => 'name',
            'Company' => 'company_name',
            'Email' => 'email',
            'Phone' => 'phone',
        ];
    }

    public function fields(Model $record): array
    {
        return [
            'Client' => [
                $this->field('name', 'Name', 'text', ['required' => true]),
                $this->field('company_name', 'Company'),
                $this->field('email', 'Email', 'text', ['rules' => ['email']]),
                $this->field('phone', 'Phone', 'text', ['max' => 30]),
                $this->field('address', 'Address', 'textarea', ['max' => 500]),
                $this->field('notes', 'Notes', 'textarea'),
            ],
        ];
    }

    public function deleteBlocked(Model $record): ?string
    {
        return $record->projects()->exists() ? 'This client has projects.' : null;
    }
}
