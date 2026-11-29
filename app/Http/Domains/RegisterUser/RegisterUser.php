<?php

namespace App\Http\Domains\RegisterUser;

use App\Models\User;
use App\Models\UserType;
use Illuminate\Support\Facades\Hash;

class RegisterUser
{
    /**
     * Name of the role every public registration receives.
     *
     * The role is always resolved by this name, never by a numeric ID, so the
     * assignment cannot change if user_types rows are created in another order.
     */
    public const REGULAR_ROLE = 'user';

    /**
     * Create a user from public registration input.
     *
     * Only name, email and password are read from $data. The role is decided
     * here, so a caller (or a request payload) can never select a role.
     * Role assignment for existing users stays on the admin user-management
     * endpoints, which are protected by auth:sanctum + adminAuth:admin.
     */
    public function storeuser(array $data): User
    {
        return User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'user_type_id' => $this->regularRoleId(),
        ]);
    }

    private function regularRoleId(): int
    {
        return UserType::firstOrCreate(['name' => self::REGULAR_ROLE])->id;
    }
}
