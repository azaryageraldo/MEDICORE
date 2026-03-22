<?php

namespace App\Services\SuperAdmin;

use App\Models\Hospital;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class HospitalService
{
    /**
     * Get all hospitals with their primary admin.
     */
    public function getAllHospitals()
    {
        return Hospital::with('admin')->orderBy('created_at', 'desc')->get();
    }

    /**
     * Store a new hospital and its primary admin.
     */
    public function createHospital(array $data)
    {
        DB::beginTransaction();
        try {
            $hospitalData = [
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'address' => $data['address'] ?? null,
                'domain' => $data['domain'] ?? null,
                'status' => $data['status'] ?? 'active',
            ];
            
            $hospital = Hospital::create($hospitalData);

            $adminData = [
                'hospital_id' => $hospital->id,
                'name' => $data['admin_name'],
                'email' => $data['admin_email'],
                'password' => Hash::make($data['admin_password']),
                'role' => 'admin_rs',
                'is_active' => true,
            ];
            
            User::create($adminData);
            
            DB::commit();

            return $hospital->load('admin');
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Get a specific hospital by ID.
     */
    public function getHospitalById(string $id)
    {
        return Hospital::with('admin')->findOrFail($id);
    }

    /**
     * Update an existing hospital and its admin.
     */
    public function updateHospital(string $id, array $data)
    {
        DB::beginTransaction();
        try {
            $hospital = Hospital::findOrFail($id);
            
            $hospitalData = [
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'address' => $data['address'] ?? null,
                'domain' => $data['domain'] ?? null,
                'status' => $data['status'] ?? 'active',
            ];
            
            $hospital->update($hospitalData);

            $admin = $hospital->admin;
            if ($admin) {
                $adminDataToUpdate = [
                    'name' => $data['admin_name'],
                    'email' => $data['admin_email'],
                ];
                if (!empty($data['admin_password'])) {
                    $adminDataToUpdate['password'] = Hash::make($data['admin_password']);
                }
                $admin->update($adminDataToUpdate);
            } else {
                if (!empty($data['admin_password'])) {
                    User::create([
                        'hospital_id' => $hospital->id,
                        'name' => $data['admin_name'],
                        'email' => $data['admin_email'],
                        'password' => Hash::make($data['admin_password']),
                        'role' => 'admin_rs',
                        'is_active' => true,
                    ]);
                }
            }

            DB::commit();
            
            return $hospital->load('admin');
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Delete a hospital by ID.
     */
    public function deleteHospital(string $id)
    {
        $hospital = Hospital::findOrFail($id);
        return $hospital->delete();
    }

    /**
     * Get a simple list of hospitals (ID and Name only).
     */
    public function getSimpleList()
    {
        return Hospital::select('id', 'name')->get();
    }
}
