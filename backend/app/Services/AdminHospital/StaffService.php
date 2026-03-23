<?php

namespace App\Services\AdminHospital;

use App\Models\ActivityLog;
use App\Models\User;
use App\Models\UserMenu;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StaffService
{
    /**
     * Get paginated staff members with their menus.
     * Only returns admin_rs, kasir, farmasi (not nurse/doctor).
     */
    public function getStaff(int $hospitalId, array $filters, int $perPage = 10)
    {
        $query = User::with('menus')->where('hospital_id', $hospitalId)
            ->whereIn('role', ['kasir', 'admin_rs', 'farmasi']);

        if (!empty($filters['search'])) {
            $query->where(function ($q) use ($filters) {
                $q->where('name', 'like', '%' . $filters['search'] . '%')
                  ->orWhere('email', 'like', '%' . $filters['search'] . '%');
            });
        }

        if (!empty($filters['role'])) {
            $query->where('role', $filters['role']);
        }

        if (array_key_exists('is_active', $filters) && $filters['is_active'] !== '') {
            $query->where('is_active', $filters['is_active'] === 'true' || $filters['is_active'] === '1');
        }

        return $query->latest()->paginate($perPage);
    }

    /**
     * Create a new staff member and assign menus.
     */
    public function createStaff(array $data, int $hospitalId, int $actorId, int $actorHospitalId)
    {
        DB::beginTransaction();
        try {
            $userData = [
                'hospital_id' => $hospitalId,
                'name'        => $data['name'],
                'email'       => $data['email'],
                'password'    => Hash::make($data['password']),
                'role'        => $data['role'],
                'phone'       => $data['phone'] ?? null,
                'address'     => $data['address'] ?? null,
                'is_active'   => $data['is_active'] ?? true,
            ];

            $user = User::create($userData);

            // Only assign menus for admin_rs role
            $assignedMenus = [];
            if ($data['role'] === 'admin_rs' && !empty($data['menus']) && is_array($data['menus'])) {
                foreach ($data['menus'] as $menu) {
                    UserMenu::create([
                        'user_id'   => $user->id,
                        'menu_path' => $menu
                    ]);
                    $assignedMenus[] = $menu;
                }
            }

            // Activity Log — Create Staff
            ActivityLog::create([
                'user_id'     => $actorId,
                'hospital_id' => $actorHospitalId,
                'action'      => 'create_staff',
                'model'       => 'User',
                'model_id'    => $user->id,
                'description' => sprintf(
                    'Membuat akun staff baru: %s (%s) dengan role %s. Menu yang diberikan: [%s]',
                    $user->name,
                    $user->email,
                    strtoupper($user->role),
                    implode(', ', $assignedMenus) ?: 'Tidak ada'
                ),
                'ip_address'  => request()->ip(),
            ]);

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
    public function updateStaff(int $id, array $data, int $hospitalId, int $actorId, int $actorHospitalId)
    {
        $staff = $this->getStaffById($id, $hospitalId);

        DB::beginTransaction();
        try {
            // Capture old data for audit trail
            $oldData = [
                'name'      => $staff->name,
                'email'     => $staff->email,
                'role'      => $staff->role,
                'is_active' => $staff->is_active,
                'menus'     => $staff->menus->pluck('menu_path')->toArray(),
            ];

            $userData = [
                'name'      => $data['name']      ?? $staff->name,
                'role'      => $data['role']      ?? $staff->role,
                'phone'     => array_key_exists('phone', $data)    ? $data['phone']    : $staff->phone,
                'address'   => array_key_exists('address', $data)  ? $data['address']  : $staff->address,
                'is_active' => array_key_exists('is_active', $data) ? $data['is_active'] : $staff->is_active,
            ];

            if (isset($data['email'])) {
                $userData['email'] = $data['email'];
            }

            if (!empty($data['password'])) {
                $userData['password'] = Hash::make($data['password']);
            }

            $staff->update($userData);

            // Update menus only for admin_rs
            $newMenus = $oldData['menus'];
            $newRole  = $data['role'] ?? $staff->role;

            if (isset($data['menus']) && is_array($data['menus'])) {
                UserMenu::where('user_id', $staff->id)->delete();
                if ($newRole === 'admin_rs') {
                    foreach ($data['menus'] as $menu) {
                        UserMenu::create([
                            'user_id'   => $staff->id,
                            'menu_path' => $menu
                        ]);
                    }
                    $newMenus = $data['menus'];
                }
            }

            // Audit Trail — log old vs new
            ActivityLog::create([
                'user_id'     => $actorId,
                'hospital_id' => $actorHospitalId,
                'action'      => 'update_staff',
                'model'       => 'User',
                'model_id'    => $staff->id,
                'description' => sprintf(
                    'Memperbarui data staff: %s (%s). Perubahan: [Role: %s→%s | Aktif: %s→%s | Menu: [%s]→[%s] | Password: %s]',
                    $staff->name,
                    $staff->email,
                    strtoupper($oldData['role']),
                    strtoupper($data['role'] ?? $oldData['role']),
                    $oldData['is_active'] ? 'Aktif' : 'Nonaktif',
                    ($data['is_active'] ?? $oldData['is_active']) ? 'Aktif' : 'Nonaktif',
                    implode(',', $oldData['menus']) ?: '-',
                    implode(',', $newMenus) ?: '-',
                    !empty($data['password']) ? 'Diubah' : 'Tidak diubah'
                ),
                'ip_address'  => request()->ip(),
            ]);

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
    public function deleteStaff(int $id, int $hospitalId, int $actorId, int $actorHospitalId)
    {
        $staff = $this->getStaffById($id, $hospitalId);

        // Capture data before delete for audit trail
        $deletedName  = $staff->name;
        $deletedEmail = $staff->email;
        $deletedRole  = $staff->role;
        $deletedId    = $staff->id;

        $result = $staff->delete();

        ActivityLog::create([
            'user_id'     => $actorId,
            'hospital_id' => $actorHospitalId,
            'action'      => 'delete_staff',
            'model'       => 'User',
            'model_id'    => $deletedId,
            'description' => sprintf(
                'Menghapus akun staff: %s (%s) dengan role %s.',
                $deletedName,
                $deletedEmail,
                strtoupper($deletedRole)
            ),
            'ip_address'  => request()->ip(),
        ]);

        return $result;
    }
}
