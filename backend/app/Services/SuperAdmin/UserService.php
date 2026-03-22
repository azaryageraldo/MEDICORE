<?php

namespace App\Services\SuperAdmin;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class UserService
{
    /**
     * Get all users ordered by creation date.
     */
    public function getAllUsers()
    {
        return User::with('hospital')
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Update user status (active/inactive).
     */
    public function updateUserStatus(string $id, bool $isActive, int $currentUserId)
    {
        $user = User::findOrFail($id);
        
        if ($currentUserId == $user->id) {
            throw ValidationException::withMessages(['user' => 'Anda tidak dapat menonaktifkan akun Anda sendiri']);
        }

        $user->is_active = $isActive;
        $user->save();

        return $user;
    }

    /**
     * Reset user password.
     */
    public function resetUserPassword(string $id, string $newPassword)
    {
        $user = User::findOrFail($id);
        
        $user->password = Hash::make($newPassword);
        $user->save();

        return $user;
    }

    /**
     * Delete user by ID.
     */
    public function deleteUser(string $id, int $currentUserId)
    {
        $user = User::findOrFail($id);

        if ($currentUserId == $user->id) {
            throw ValidationException::withMessages(['user' => 'Anda tidak dapat menghapus akun Anda sendiri']);
        }

        return $user->delete();
    }
}
