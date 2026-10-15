<?php

namespace App\Services\Auth;

use App\Models\Role;
use App\Models\User;

class RegisterService
{
    /** @param array{name:string,email:string,password:string,role:string} $data */
    public function register(array $data): User
    {
        return User::create([
            'role_id' => Role::idOf($data['role']), // sudah divalidasi: user / creator
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'], // di-hash oleh cast
        ]);
    }
}
