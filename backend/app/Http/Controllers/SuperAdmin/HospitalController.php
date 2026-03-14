<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Models\Hospital;
use App\Http\Requests\SuperAdmin\StoreHospitalRequest;
use App\Http\Requests\SuperAdmin\UpdateHospitalRequest;

class HospitalController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        // For UI formatting if we want simple server-side fetching, order by newest
        $hospitals = Hospital::orderBy('created_at', 'desc')->get();
        return response()->json([
            'status' => 'success',
            'data' => $hospitals
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreHospitalRequest $request)
    {
        $hospital = Hospital::create($request->validated());
        
        return response()->json([
            'status' => 'success',
            'message' => 'Rumah sakit berhasil ditambahkan',
            'data' => $hospital
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $hospital = Hospital::findOrFail($id);
        
        return response()->json([
            'status' => 'success',
            'data' => $hospital
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateHospitalRequest $request, string $id)
    {
        $hospital = Hospital::findOrFail($id);
        $hospital->update($request->validated());
        
        return response()->json([
            'status' => 'success',
            'message' => 'Data rumah sakit berhasil diperbarui',
            'data' => $hospital
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $hospital = Hospital::findOrFail($id);
        $hospital->delete();
        
        return response()->json([
            'status' => 'success',
            'message' => 'Rumah sakit berhasil dihapus'
        ]);
    }
}
