<?php

namespace App\Actions\Auth;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Auth\Events\Registered;

class RegisterUser
{
    public function handle(array $data): User
    {
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],   // cast 'hashed' tự băm
            'role' => UserRole::Customer,
        ]);

        event(new Registered($user));

        return $user;
    }
}
