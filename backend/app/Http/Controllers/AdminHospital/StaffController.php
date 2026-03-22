<?php

namespace App\Http\Controllers\AdminHospital;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminHospital\StoreStaffRequest;
use App\Http\Requests\AdminHospital\UpdateStaffRequest;
use App\Models\User;
use App\Models\UserMenu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class StaffController extends Controller
{
    public function index(Request $request)
    {
        $hospitalId = auth()->user()->hospital_id;

        // Fetch non-doctor users, but since nurses are also handled elsewhere,
        // we might want to fetch all staff except doctors.
        // Or specific roles: kasir, admin_rs, farmasi, nurse
        $query = User::with('menus')->where('hospital_id', $hospitalId)
            ->whereIn('role', ['kasir', 'admin_rs', 'farmasi', 'nurse']);

        // Search by name
        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        // Filter by role
        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        // Filter by status
        if ($request->filled('is_active')) {
            $query->where('is_active', $request->is_active === 'true' || $request->is_active === '1');
        }

        $staff = $query->latest()->paginate($request->per_page ?? 10);

        return response()->json($staff);
    }

    public function store(StoreStaffRequest $request)
    {
        $hospitalId = auth()->user()->hospital_id;
        $data = $request->validated();
        
        DB::beginTransaction();
        try {
            $userData = [
                'hospital_id' => $hospitalId,
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'role' => $data['role'],
                'phone' => $data['phone'] ?? null,
                'address' => $data['address'] ?? null,
                'is_active' => $data['is_active'] ?? true,
            ];

            $user = User::create($userData);

            if (isset($data['menus']) && is_array($data['menus'])) {
                foreach ($data['menus'] as $menu) {
                    UserMenu::create([
                        'user_id' => $user->id,
                        'menu_path' => $menu
                    ]);
                }
            }

            DB::commit();

            return response()->json([
                'message' => 'Staff berhasil ditambahkan',
                'data' => $user->load('menus')
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Gagal menambahkan staff', 'error' => $e->getMessage()], 500);
        }
    }

    public function show($id)
    {
        $staff = User::with('menus')->findOrFail($id);
        
        if ($staff->hospital_id !== auth()->user()->hospital_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        return response()->json($staff);
    }

    public function update(UpdateStaffRequest $request, $id)
    {
        $staff = User::findOrFail($id);

        if ($staff->hospital_id !== auth()->user()->hospital_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $data = $request->validated();

        DB::beginTransaction();
        try {
            $userData = [
                'name' => $data['name'] ?? $staff->name,
                'role' => $data['role'] ?? $staff->role,
                'phone' => array_key_exists('phone', $data) ? $data['phone'] : $staff->phone,
                'address' => array_key_exists('address', $data) ? $data['address'] : $staff->address,
                'is_active' => array_key_exists('is_active', $data) ? $data['is_active'] : $staff->is_active,
            ];

            // Only update email if it's provided and different (handled by unique rule partly)
            if (isset($data['email'])) {
                $userData['email'] = $data['email'];
            }

            if (isset($data['password']) && !empty($data['password'])) {
                $userData['password'] = Hash::make($data['password']);
            }

            $staff->update($userData);

            if (isset($data['menus']) && is_array($data['menus'])) {
                // Delete old menus
                UserMenu::where('user_id', $staff->id)->delete();
                // Insert new
                foreach ($data['menus'] as $menu) {
                    UserMenu::create([
                        'user_id' => $staff->id,
                        'menu_path' => $menu
                    ]);
                }
            }

            DB::commit();

            return response()->json([
                'message' => 'Data staff berhasil diperbarui',
                'data' => $staff->fresh('menus')
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Gagal memperbarui staff', 'error' => $e->getMessage()], 500);
        }
    }

    public function destroy($id)
    {
        $staff = User::findOrFail($id);

        if ($staff->hospital_id !== auth()->user()->hospital_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $staff->delete();

        return response()->json([
            'message' => 'Staff berhasil dihapus'
        ]);
    }
}
