<?php

namespace App\Services\AdminHospital;

use App\Models\User;
use App\Models\UserMenu;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StaffService
{
    /**
     * Get paginated staff members with their menus.
     */
    public function getStaff(int $hospitalId, array $filters, int $perPage = 10)
    {
        $query = User::with('menus')->where('hospital_id', $hospitalId)
            ->whereIn('role', ['kasir', 'admin_rs', 'farmasi', 'nurse']);

        if (!empty($filters['search'])) {
            $query->where('name', 'like', '%' . $filters['search'] . '%');
        }

        if (!empty($filters['role'])) {
            $query->where('role', $filters['role']);
        }

        if (array_key_exists('is_active', $filters)) {
            $query->where('is_active', $filters['is_active'] === 'true' || $filters['is_active'] === '1');
        }

        return $query->latest()->paginate($perPage);
    }

    /**
     * Create a new staff member and assign menus.
     */
    public function createStaff(array $data, int $hospitalId)
    {
        DB::beginTransaction();
        try {
            $userData = [
                'hospital_id' => $hospitalId,
                'name'      => $data['name'],
                'email'     => $data['email'],
                'password'  => Hash::make($data['password']),
                'role'      => $data['role'],
                'phone'     => $data['phone'] ?? null,
                'address'   => $data['address'] ?? null,
                'is_active' => $data['is_active'] ?? true,
            ];

            $user = User::create($userData);

            if (!empty($data['menus']) && is_array($data['menus'])) {
                foreach ($data['menus'] as $menu) {
                    UserMenu::create([
                        'user_id' => $user->id,
                        'menu_path' => $menu
                    ]);
                }
            }

            DB::commit();

            return $user->load('menus');
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Get a specific staff member ensuring they belong to the hospital.
     */
    public function getStaffById(int $id, int $hospitalId)
    {
        $staff = User::with('menus')->findOrFail($id);
        
        if ($staff->hospital_id !== $hospitalId) {
            throw ValidationException::withMessages(['hospital_id' => 'Unauthorized access to staff data']);
        }

        return $staff;
    }

    /**
     * Update an existing staff member and their menus.
     */
    public function updateStaff(int $id, array $data, int $hospitalId)
    {
        $staff = $this->getStaffById($id, $hospitalId);

        DB::beginTransaction();
        try {
            $userData = [
                'name'      => $data['name'] ?? $staff->name,
                'role'      => $data['role'] ?? $staff->role,
                'phone'     => array_key_exists('phone', $data) ? $data['phone'] : $staff->phone,
                'address'   => array_key_exists('address', $data) ? $data['address'] : $staff->address,
                'is_active' => array_key_exists('is_active', $data) ? $data['is_active'] : $staff->is_active,
            ];

            if (isset($data['email'])) {
                $userData['email'] = $data['email'];
            }

            if (!empty($data['password'])) {
                $userData['password'] = Hash::make($data['password']);
            }

            $staff->update($userData);

            if (isset($data['menus']) && is_array($data['menus'])) {
                UserMenu::where('user_id', $staff->id)->delete();
                foreach ($data['menus'] as $menu) {
                    UserMenu::create([
                        'user_id'   => $staff->id,
                        'menu_path' => $menu
                    ]);
                }
            }

            DB::commit();

            return $staff->fresh('menus');
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Delete a staff member.
     */
    public function deleteStaff(int $id, int $hospitalId)
    {
        $staff = $this->getStaffById($id, $hospitalId);
        return $staff->delete();
    }
}
