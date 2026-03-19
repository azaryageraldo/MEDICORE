<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Contract;
use App\Models\Hospital;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use App\Http\Requests\SuperAdmin\StoreContractRequest;
use App\Http\Requests\SuperAdmin\UpdateContractRequest;

class ContractController extends Controller
{
    public function index()
    {
        $contracts = Contract::with('hospital')->latest()->paginate(10);
        return response()->json($contracts);
    }

    public function store(StoreContractRequest $request)
    {
        $data = $request->validated();

        if ($request->hasFile('document')) {
            $data['document_path'] = $request->file('document')->store('contracts', 'public');
        }

        $contract = Contract::create($data);

        return response()->json([
            'message' => 'Kontrak berhasil ditambahkan.',
            'contract' => $contract->load('hospital'),
        ], 201);
    }

    public function show(Contract $contract)
    {
        return response()->json($contract->load('hospital'));
    }

    public function update(UpdateContractRequest $request, Contract $contract)
    {
        $data = $request->validated();

        if ($request->hasFile('document')) {
            // Delete old document if exists
            if ($contract->document_path) {
                Storage::disk('public')->delete($contract->document_path);
            }
            $data['document_path'] = $request->file('document')->store('contracts', 'public');
        }

        $contract->update($data);

        return response()->json([
            'message' => 'Kontrak berhasil diperbarui.',
            'contract' => $contract->load('hospital'),
        ]);
    }

    public function destroy(Contract $contract)
    {
        // Delete document if exists
        if ($contract->document_path) {
            Storage::disk('public')->delete($contract->document_path);
        }

        $contract->delete();

        return response()->json(['message' => 'Kontrak berhasil dihapus.'], 200);
    }

    public function downloadDocument(Contract $contract)
    {
        if (!$contract->document_path || !Storage::disk('public')->exists($contract->document_path)) {
            return response()->json(['message' => 'Dokumen tidak ditemukan.'], 404);
        }

        return Storage::disk('public')->download($contract->document_path);
    }
}
