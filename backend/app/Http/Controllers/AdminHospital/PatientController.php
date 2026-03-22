<?php

namespace App\Http\Controllers\AdminHospital;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminHospital\StorePatientRequest;
use App\Http\Requests\AdminHospital\UpdatePatientRequest;
use App\Models\Patient;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PatientController extends Controller
{
    public function index(Request $request)
    {
        $hospitalId = auth()->user()->hospital_id;

        $query = Patient::where('hospital_id', $hospitalId);

        // Search by name, NIK, or Medical Record Number
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                  ->orWhere('nik', 'like', '%' . $search . '%')
                  ->orWhere('medical_record_number', 'like', '%' . $search . '%');
            });
        }

        // Filter by status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Filter by guarantor
        if ($request->filled('guarantor')) {
            $query->where('guarantor', $request->guarantor);
        }

        $patients = $query->latest()->paginate($request->per_page ?? 10);

        return response()->json($patients);
    }

    public function store(StorePatientRequest $request)
    {
        $hospitalId = auth()->user()->hospital_id;
        $data = $request->validated();
        
        $data['hospital_id'] = $hospitalId;
        
        // Auto-generate Medical Record Number (e.g., RM-YYYYMMDD-XXXX)
        $date = now()->format('Ymd');
        $latestPatient = Patient::where('hospital_id', $hospitalId)
            ->whereDate('created_at', now()->toDateString())
            ->orderBy('id', 'desc')
            ->first();

        $sequence = $latestPatient ? intval(substr($latestPatient->medical_record_number, -4)) + 1 : 1;
        $data['medical_record_number'] = 'RM-' . $date . '-' . str_pad($sequence, 4, '0', STR_PAD_LEFT);

        $patient = Patient::create($data);

        return response()->json([
            'message' => 'Pasien berhasil didaftarkan',
            'data' => $patient
        ], 201);
    }

    public function show($id)
    {
        $patient = Patient::findOrFail($id);

        if ($patient->hospital_id !== auth()->user()->hospital_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        // We can load relationships here later (like medical_records or appointments)
        return response()->json($patient);
    }

    public function update(UpdatePatientRequest $request, $id)
    {
        $patient = Patient::findOrFail($id);

        if ($patient->hospital_id !== auth()->user()->hospital_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $patient->update($request->validated());

        return response()->json([
            'message' => 'Data pasien berhasil diperbarui',
            'data' => $patient
        ]);
    }

    public function destroy($id)
    {
        $patient = Patient::findOrFail($id);

        if ($patient->hospital_id !== auth()->user()->hospital_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $patient->delete();

        return response()->json([
            'message' => 'Data pasien berhasil dihapus'
        ]);
    }
}
