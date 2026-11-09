<?php

namespace App\Services\Auth;

use App\Models\Role;
use App\Models\User;
use App\Services\Payment\TrialTokenGrant;

class RegisterService
{
    public function __construct(private TrialTokenGrant $trialTokens) {}

    /** @param array{name:string,email:string,password:string,role:string} $data */
    public function register(array $data): User
    {
        $user = User::create([
            'role_id' => Role::idOf($data['role']), // sudah divalidasi: user / creator
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'], // di-hash oleh cast
        ]);

        $this->trialTokens->grant($user);

        return $user;
    }
}
