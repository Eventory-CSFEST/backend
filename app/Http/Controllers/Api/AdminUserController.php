<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AdminUserController extends Controller
{
    public function index()
    {
        $users = User::withCount('participations')
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'data' => $users,
        ]);
    }

    public function updateRole(Request $request, $id)
    {
        $validated = $request->validate([
            'role' => ['required', Rule::in(['user', 'admin'])],
        ]);

        $targetUser = User::findOrFail($id);

        if ($targetUser->id === $request->user()->id && $validated['role'] !== 'admin') {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak dapat menurunkan hak akses akun Anda sendiri.',
            ], 400);
        }

        $targetUser->update(['role' => $validated['role']]);

        return response()->json([
            'success' => true,
            'message' => "Role akun {$targetUser->name} berhasil diubah menjadi {$validated['role']}.",
            'data' => $targetUser,
        ]);
    }

    public function resetPassword(Request $request, $id)
    {
        $validated = $request->validate([
            'password' => 'required|string|min:6',
        ]);

        $targetUser = User::findOrFail($id);
        $targetUser->update([
            'password' => Hash::make($validated['password']),
        ]);

        return response()->json([
            'success' => true,
            'message' => "Password akun {$targetUser->name} berhasil direset.",
        ]);
    }

    public function destroy(Request $request, $id)
    {
        $targetUser = User::findOrFail($id);

        if ($targetUser->id === $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak dapat menghapus akun yang sedang digunakan.',
            ], 400);
        }

        $targetUser->delete();

        return response()->json([
            'success' => true,
            'message' => "Akun {$targetUser->name} berhasil dihapus.",
        ]);
    }
}