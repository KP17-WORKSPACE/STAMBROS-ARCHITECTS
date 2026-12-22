<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class CreateAdmin extends Command
{
    protected $signature = 'stambros:admin';

    protected $description = 'Create a super admin, or set a new password for an existing one';

    public function handle()
    {
        $data = [
            'name' => $this->ask('Name'),
            'email' => $this->ask('Email'),
            'password' => $this->secret('Password (at least 10 characters, not shown while typing)'),
        ];
        $validator = Validator::make($data, ['name' => 'required|max:190', 'email' => 'required|email', 'password' => 'required|min:10']);
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return 1;
        }
        $user = User::updateOrCreate(['email' => $data['email']], ['name' => $data['name'], 'password' => Hash::make($data['password']), 'is_active' => true]);
        $user->syncRoles(['Super Admin']);
        $this->info('Ready. Sign in at ' . route('login'));

        return 0;
    }
}
