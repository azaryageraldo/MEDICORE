<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Contract;
use App\Services\SuperAdmin\ContractService;
use App\Http\Requests\SuperAdmin\StoreContractRequest;
use App\Http\Requests\SuperAdmin\UpdateContractRequest;

class ContractController extends Controller
{
    protected $contractService;

    public function __construct(ContractService $contractService)
    {
        $this->contractService = $contractService;
    }

    public function index()
    {
        return response()->json($this->contractService->getPaginatedContracts());
    }

    public function store(StoreContractRequest $request)
    {
        $documentFile = $request->hasFile('document') ? $request->file('document') : null;
        $contract = $this->contractService->createContract($request->validated(), $documentFile);

        return response()->json([
            'message' => 'Kontrak berhasil ditambahkan.',
            'contract' => $contract,
        ], 201);
    }

    public function show(string $id)
    {
        return response()->json($this->contractService->getContractById($id));
    }

    public function update(UpdateContractRequest $request, string $id)
    {
        $documentFile = $request->hasFile('document') ? $request->file('document') : null;
        $contract = $this->contractService->updateContract($id, $request->validated(), $documentFile);

        return response()->json([
            'message' => 'Kontrak berhasil diperbarui.',
            'contract' => $contract,
        ]);
    }

    public function destroy(string $id)
    {
        $this->contractService->deleteContract($id);

        return response()->json(['message' => 'Kontrak berhasil dihapus.'], 200);
    }

    public function downloadDocument(Contract $contract)
    {
        $documentPath = $this->contractService->getDownloadableDocument($contract);
        
        if (!$documentPath) {
            return response()->json(['message' => 'Dokumen tidak ditemukan atau sudah tidak tersedia di server.'], 404);
        }

        return response()->download($documentPath);
    }
}
