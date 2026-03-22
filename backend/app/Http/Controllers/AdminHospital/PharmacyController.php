<?php

namespace App\Http\Controllers\AdminHospital;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminHospital\StoreMedicineRequest;
use App\Http\Requests\AdminHospital\UpdateMedicineRequest;
use App\Models\Medicine;
use Illuminate\Http\Request;

class PharmacyController extends Controller
{
    public function index(Request $request)
    {
        $hospitalId = auth()->user()->hospital_id;

        $query = Medicine::where('hospital_id', $hospitalId);

        // Search by name, category, or batch
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                  ->orWhere('category', 'like', '%' . $search . '%')
                  ->orWhere('batch_number', 'like', '%' . $search . '%');
            });
        }

        // Filter by category
        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        $medicines = $query->latest()->paginate($request->per_page ?? 10);

        return response()->json($medicines);
    }

    public function store(StoreMedicineRequest $request)
    {
        $data = $request->validated();
        $data['hospital_id'] = auth()->user()->hospital_id;

        $medicine = Medicine::create($data);

        return response()->json([
            'message' => 'Obat berhasil ditambahkan ke inventory',
            'data' => $medicine
        ], 201);
    }

    public function show($id)
    {
        $medicine = Medicine::findOrFail($id);

        if ($medicine->hospital_id !== auth()->user()->hospital_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        return response()->json($medicine);
    }

    public function update(UpdateMedicineRequest $request, $id)
    {
        $medicine = Medicine::findOrFail($id);

        if ($medicine->hospital_id !== auth()->user()->hospital_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $medicine->update($request->validated());

        return response()->json([
            'message' => 'Data inventory obat berhasil diperbarui',
            'data' => $medicine
        ]);
    }

    public function destroy($id)
    {
        $medicine = Medicine::findOrFail($id);

        if ($medicine->hospital_id !== auth()->user()->hospital_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $medicine->delete();

        return response()->json([
            'message' => 'Obat berhasil dihapus dari inventory'
        ]);
    }
}
