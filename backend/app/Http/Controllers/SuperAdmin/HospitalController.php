<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Hospital;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use App\Http\Requests\SuperAdmin\StoreHospitalRequest;
use App\Http\Requests\SuperAdmin\UpdateHospitalRequest;

class HospitalController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $hospitals = Hospital::with('admin')->orderBy('created_at', 'desc')->get();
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
        DB::beginTransaction();
        try {
            $hospitalData = $request->only(['name', 'email', 'phone', 'address', 'domain', 'status']);
            $hospital = Hospital::create($hospitalData);

            $adminData = [
                'hospital_id' => $hospital->id,
                'name' => $request->admin_name,
                'email' => $request->admin_email,
                'password' => Hash::make($request->admin_password),
                'role' => 'admin_rs',
                'is_active' => true,
            ];
            $admin = User::create($adminData);
            
            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => 'Rumah sakit berhasil ditambahkan beserta admin utamanya',
                'data' => $hospital->load('admin')
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 'error',
                'message' => 'Gagal menambahkan rumah sakit: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $hospital = Hospital::with('admin')->findOrFail($id);
        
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
        DB::beginTransaction();
        try {
            $hospital = Hospital::findOrFail($id);
            $hospitalData = $request->only(['name', 'email', 'phone', 'address', 'domain', 'status']);
            $hospital->update($hospitalData);

            $admin = $hospital->admin;
            if ($admin) {
                $adminData = [
                    'name' => $request->admin_name,
                    'email' => $request->admin_email,
                ];
                if ($request->filled('admin_password')) {
                    $adminData['password'] = Hash::make($request->admin_password);
                }
                $admin->update($adminData);
            } else {
                if ($request->filled('admin_password')) {
                    User::create([
                        'hospital_id' => $hospital->id,
                        'name' => $request->admin_name,
                        'email' => $request->admin_email,
                        'password' => Hash::make($request->admin_password),
                        'role' => 'admin_rs',
                        'is_active' => true,
                    ]);
                }
            }

            DB::commit();
            
            return response()->json([
                'status' => 'success',
                'message' => 'Data rumah sakit berhasil diperbarui',
                'data' => $hospital->load('admin')
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 'error',
                'message' => 'Gagal memperbarui rumah sakit: ' . $e->getMessage()
            ], 500);
        }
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

    /**
     * Get a simple list of hospitals.
     */
    public function list()
    {
        $hospitals = Hospital::select('id', 'name')->get();
        return response()->json($hospitals);
    }
}
