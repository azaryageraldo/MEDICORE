<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Services\SuperAdmin\UserService;
use App\Http\Requests\SuperAdmin\UpdateUserStatusRequest;
use App\Http\Requests\SuperAdmin\ResetPasswordRequest;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    protected $userService;

    public function __construct(UserService $userService)
    {
        $this->userService = $userService;
    }

    public function index()
    {
        return response()->json([
            'status' => 'success',
            'data' => $this->userService->getAllUsers()
        ]);
    }

    public function updateStatus(UpdateUserStatusRequest $request, string $id)
    {
        try {
            $user = $this->userService->updateUserStatus($id, $request->is_active, auth()->id());
            
            $statusLabel = $user->is_active ? 'diaktifkan' : 'dinonaktifkan';

            return response()->json([
                'status' => 'success',
                'message' => "User berhasil $statusLabel",
                'data' => $user->load('hospital')
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 403);
        }
    }

    public function resetPassword(ResetPasswordRequest $request, string $id)
    {
        $this->userService->resetUserPassword($id, $request->password);

        return response()->json([
            'status' => 'success',
            'message' => 'Password user berhasil direset',
        ]);
    }

    public function destroy(string $id)
    {
        try {
            $this->userService->deleteUser($id, auth()->id());
            
            return response()->json([
                'status' => 'success',
                'message' => 'User berhasil dihapus'
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 403);
        }
    }
}
