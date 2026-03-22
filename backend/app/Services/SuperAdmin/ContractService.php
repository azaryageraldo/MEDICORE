<?php

namespace App\Services\SuperAdmin;

use App\Models\Contract;
use Illuminate\Support\Facades\Storage;

class ContractService
{
    /**
     * Get paginated contracts with their hospital details.
     */
    public function getPaginatedContracts(int $perPage = 10)
    {
        return Contract::with('hospital')->latest()->paginate($perPage);
    }

    /**
     * Store a new contract.
     */
    public function createContract(array $data, $documentFile = null)
    {
        if ($documentFile) {
            $data['document_path'] = $documentFile->store('contracts', 'public');
        }

        return Contract::create($data)->load('hospital');
    }

    /**
     * Get a specific contract.
     */
    public function getContractById(string $id)
    {
        return Contract::with('hospital')->findOrFail($id);
    }

    /**
     * Update an existing contract.
     */
    public function updateContract(string $id, array $data, $documentFile = null)
    {
        $contract = Contract::findOrFail($id);

        if ($documentFile) {
            if ($contract->document_path) {
                Storage::disk('public')->delete($contract->document_path);
            }
            $data['document_path'] = $documentFile->store('contracts', 'public');
        }

        $contract->update($data);

        return $contract->load('hospital');
    }

    /**
     * Delete a contract and its associated document.
     */
    public function deleteContract(string $id)
    {
        $contract = Contract::findOrFail($id);

        if ($contract->document_path) {
            Storage::disk('public')->delete($contract->document_path);
        }

        return $contract->delete();
    }
    
    /**
     * Prepare contract document for download.
     */
    public function getDownloadableDocument(Contract $contract)
    {
        if (!$contract->document_path || !Storage::disk('public')->exists($contract->document_path)) {
            return null;
        }

        return Storage::disk('public')->path($contract->document_path);
    }
}
