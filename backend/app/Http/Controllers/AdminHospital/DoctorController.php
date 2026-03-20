<?php

namespace App\Http\Controllers\AdminHospital;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminHospital\StoreDoctorRequest;
use App\Http\Requests\AdminHospital\UpdateDoctorRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class DoctorController extends Controller
{
    public function index(Request $request)
    {
        $hospitalId = auth()->user()->hospital_id;

        $query = User::where('hospital_id', $hospitalId)
            ->where('role', 'doctor');

        // Filter by specialization
        if ($request->filled('specialization')) {
            $query->where('specialization', $request->specialization);
        }

        // Search by name
        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        // Filter by status
        if ($request->filled('is_active')) {
            $query->where('is_active', $request->is_active === 'true' || $request->is_active === '1');
        }

        $doctors = $query->latest()->paginate($request->per_page ?? 10);

        return response()->json($doctors);
    }

    public function store(StoreDoctorRequest $request)
    {
        $hospitalId = auth()->user()->hospital_id;

        $doctorData = $request->validated();
        $doctorData['hospital_id'] = $hospitalId;
        $doctorData['role'] = 'doctor';
        $doctorData['password'] = Hash::make($doctorData['password']);
        
        // Handle photo upload later if needed
        // if ($request->hasFile('photo')) { ... }

        $doctor = User::create($doctorData);

        return response()->json([
            'message' => 'Dokter berhasil ditambahkan',
            'data' => $doctor
        ], 201);
    }

    public function show(User $doctor)
    {
        // Ensure the doctor belongs to the admin's hospital and has the role 'doctor'
        if ($doctor->hospital_id !== auth()->user()->hospital_id || $doctor->role !== 'doctor') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        return response()->json($doctor);
    }

    public function update(UpdateDoctorRequest $request, User $doctor)
    {
        if ($doctor->hospital_id !== auth()->user()->hospital_id || $doctor->role !== 'doctor') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $doctorData = $request->validated();

        if (isset($doctorData['password']) && !empty($doctorData['password'])) {
            $doctorData['password'] = Hash::make($doctorData['password']);
        } else {
            unset($doctorData['password']);
        }

        $doctor->update($doctorData);

        return response()->json([
            'message' => 'Data dokter berhasil diperbarui',
            'data' => $doctor
        ]);
    }

    public function destroy(User $doctor)
    {
        if ($doctor->hospital_id !== auth()->user()->hospital_id || $doctor->role !== 'doctor') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $doctor->delete();

        return response()->json([
            'message' => 'Dokter berhasil dihapus'
        ]);
    }
}
