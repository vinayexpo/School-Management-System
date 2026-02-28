<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ParentModel;
use App\Models\Profile;
use App\Models\Teacher;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AdminCreateUserController extends Controller
{
    public function __invoke(Request $request)
    {
        $data = $request->validate([
            'email'    => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
            'role'     => 'required|in:teacher,parent,admin',
            'phone'    => 'nullable|string',
        ]);

        // Accept either full_name or fullName from the request
        $fullName = $request->input('full_name') ?? $request->input('fullName') ?? $request->input('name');
        if (!$fullName) {
            return response()->json(['error' => 'Full name is required.'], 422);
        }

        DB::beginTransaction();
        try {
            $user = User::create([
                'name'     => $fullName,
                'email'    => $data['email'],
                'password' => Hash::make($data['password']),
            ]);

            Profile::create([
                'user_id'   => $user->id,
                'full_name' => $fullName,
                'email'     => $data['email'],
                'phone'     => $data['phone'] ?? null,
            ]);

            UserRole::create([
                'user_id' => $user->id,
                'role'    => $data['role'],
            ]);

            if ($data['role'] === 'teacher') {
                Teacher::create([
                    'user_id'    => $user->id,
                    'teacher_id' => 'TCH-' . strtoupper(Str::random(6)),
                    'status'     => 'active',
                ]);
            } elseif ($data['role'] === 'parent') {
                ParentModel::create([
                    'user_id' => $user->id,
                    'phone'   => $data['phone'] ?? null,
                ]);
            }
            // admin role: no extra record needed beyond user + profile + user_role

            DB::commit();

            return response()->json([
                'user' => [
                    'id'    => $user->id,
                    'name'  => $user->name,
                    'email' => $user->email,
                    'role'  => $data['role'],
                ],
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}
