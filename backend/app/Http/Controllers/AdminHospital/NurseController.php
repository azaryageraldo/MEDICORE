<?php

namespace App\Http\Controllers\AdminHospital;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminHospital\StoreNurseRequest;
use App\Http\Requests\AdminHospital\UpdateNurseRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class NurseController extends Controller
{
    public function index(Request $request)
    {
        $hospitalId = auth()->user()->hospital_id;

        $query = User::where('hospital_id', $hospitalId)
            ->where('role', 'nurse');

        // Search by name
        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        // Filter by shift
        if ($request->filled('shift')) {
            $query->where('shift', $request->shift);
        }
        
        // Filter by poly
        if ($request->filled('poly_assigned')) {
            $query->where('poly_assigned', 'like', '%' . $request->poly_assigned . '%');
        }

        // Filter by status
        if ($request->filled('is_active')) {
            $query->where('is_active', $request->is_active === 'true' || $request->is_active === '1');
        }

        $nurses = $query->latest()->paginate($request->per_page ?? 10);

        return response()->json($nurses);
    }

    public function store(StoreNurseRequest $request)
    {
        $hospitalId = auth()->user()->hospital_id;

        $nurseData = $request->validated();
        $nurseData['hospital_id'] = $hospitalId;
        $nurseData['role'] = 'nurse';
        $nurseData['password'] = Hash::make($nurseData['password']);
        
        $nurse = User::create($nurseData);

        return response()->json([
            'message' => 'Perawat berhasil ditambahkan',
            'data' => $nurse
        ], 201);
    }

    public function show(User $nurse)
    {
        if ($nurse->hospital_id !== auth()->user()->hospital_id || $nurse->role !== 'nurse') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        return response()->json($nurse);
    }

    public function update(UpdateNurseRequest $request, User $nurse)
    {
        if ($nurse->hospital_id !== auth()->user()->hospital_id || $nurse->role !== 'nurse') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $nurseData = $request->validated();

        if (isset($nurseData['password']) && !empty($nurseData['password'])) {
            $nurseData['password'] = Hash::make($nurseData['password']);
        } else {
            unset($nurseData['password']);
        }

        $nurse->update($nurseData);

        return response()->json([
            'message' => 'Data perawat berhasil diperbarui',
            'data' => $nurse
        ]);
    }

    public function destroy(User $nurse)
    {
        if ($nurse->hospital_id !== auth()->user()->hospital_id || $nurse->role !== 'nurse') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $nurse->delete();

        return response()->json([
            'message' => 'Perawat berhasil dihapus'
        ]);
    }
}
