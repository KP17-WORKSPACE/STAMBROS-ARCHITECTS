<?php

namespace App\Admin\Resources;

use App\Admin\Resource;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

class UserResource extends Resource
{
    public $model = User::class;
    public $label = 'User';
    public $plural = 'Users';
    public $permission = 'users';
    public $search = ['name', 'email'];
    public $sort = ['name', 'asc'];
    public $with = ['roles'];

    public function columns(): array
    {
        return [
            'Name' => 'name',
            'Email' => 'email',
            'Role' => function (User $u) {
                return $u->roles->pluck('name')->implode(', ');
            },
            'Last login' => function (User $u) {
                return $u->last_login_at ? $u->last_login_at->diffForHumans() : 'Never';
            },
            'Active' => self::yesNo('is_active'),
        ];
    }

    public function fields(Model $record): array
    {
        return [
            'User' => [
                $this->field('name', 'Name', 'text', ['required' => true]),
                $this->field('email', 'Email', 'text', ['required' => true, 'rules' => ['email', Rule::unique('users')->ignore($record->id)]]),
                $this->field('phone', 'Phone', 'text', ['max' => 30]),
                $this->field('role', 'Role', 'select', ['options' => $this->roles(), 'required' => true, 'value' => optional($record->roles->first())->name]),
                $this->field('password', 'Password', 'password', ['required' => !$record->exists, 'help' => $record->exists ? 'Leave empty to keep the current password.' : 'At least 10 characters.', 'rules' => ['min:10']]),
                $this->field('is_active', 'Can sign in', 'toggle', ['default' => true]),
            ],
        ];
    }

    private function roles(): array
    {
        $roles = Role::orderBy('id')->pluck('name', 'name')->all();
        if (!auth()->user()->hasRole('Super Admin')) {
            unset($roles['Super Admin']);
        }

        return $roles;
    }

    public function editBlocked(Model $record): ?string
    {
        return $record->exists && $record->hasRole('Super Admin') && !auth()->user()->hasRole('Super Admin')
            ? 'Only a super admin can change a super admin.' : null;
    }

    public function deleteBlocked(Model $record): ?string
    {
        return $record->is(auth()->user()) ? 'You cannot delete your own account.' : $this->editBlocked($record);
    }

    public function problems(Model $record, array $data): array
    {
        if ($record->is(auth()->user()) && (empty($data['is_active']) || !$record->hasRole($data['role']))) {
            return ['role' => 'You cannot change your own role or block yourself.'];
        }

        return [];
    }

    public function beforeSave(Model $record, array $data): array
    {
        unset($data['role']);
        if (empty($data['password'])) {
            unset($data['password']);
        } else {
            $data['password'] = Hash::make($data['password']);
        }

        return $data;
    }

    public function afterSave(Model $record, array $data): void
    {
        if (!$record->hasRole($data['role'])) {
            $record->syncRoles([$data['role']]);
            ActivityLog::record('role', $record, 'Role of ' . $record->name . ' set to ' . $data['role']);
        }
    }
}
