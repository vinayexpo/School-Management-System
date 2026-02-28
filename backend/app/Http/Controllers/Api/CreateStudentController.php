<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ParentModel;
use App\Models\Profile;
use App\Models\Student;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class CreateStudentController extends Controller
{
    public function __invoke(Request $request)
    {
        $data = $request->validate([
            'studentId'            => 'required|string',
            'fullName'             => 'required|string',
            'dateOfBirth'          => 'nullable|date',
            'classId'              => 'required|uuid|exists:classes,id',
            'address'              => 'nullable|string',
            'bloodGroup'           => 'nullable|string',
            'parentName'           => 'nullable|string',
            'parentPhone'          => 'nullable|string',
            'emergencyContact'     => 'nullable|string',
            'emergencyContactName' => 'nullable|string',
            'password'             => 'required|string|min:6',
            'photoUrl'             => 'nullable|string',
        ]);

        DB::beginTransaction();
        try {
            // 1. Create parent user account
            $uniqueSuffix = base_convert(time(), 10, 36);
            $parentEmail = 'parent.' . strtolower($data['studentId']) . '.' . $uniqueSuffix . '@school.local';

            $parentUser = User::create([
                'name'     => $data['parentName'] ?? 'Parent of ' . $data['fullName'],
                'email'    => $parentEmail,
                'password' => Hash::make($data['password']),
            ]);

            // 2. Create profile
            Profile::create([
                'user_id'   => $parentUser->id,
                'full_name' => $data['parentName'] ?? 'Parent of ' . $data['fullName'],
                'email'     => $parentEmail,
                'phone'     => $data['parentPhone'] ?? null,
            ]);

            // 3. Assign parent role
            UserRole::create([
                'user_id' => $parentUser->id,
                'role'    => 'parent',
            ]);

            // 4. Create parent record
            $parent = ParentModel::create([
                'user_id' => $parentUser->id,
                'phone'   => $data['parentPhone'] ?? null,
            ]);

            // 5. Create student record
            $student = Student::create([
                'admission_number'       => $data['studentId'],
                'login_id'               => $data['studentId'],
                'full_name'              => $data['fullName'],
                'date_of_birth'          => $data['dateOfBirth'] ?? null,
                'class_id'               => $data['classId'],
                'address'                => $data['address'] ?? null,
                'blood_group'            => $data['bloodGroup'] ?? null,
                'parent_name'            => $data['parentName'] ?? null,
                'parent_phone'           => $data['parentPhone'] ?? null,
                'emergency_contact'      => $data['emergencyContact'] ?? null,
                'emergency_contact_name' => $data['emergencyContactName'] ?? null,
                'photo_url'              => $data['photoUrl'] ?? null,
                'user_id'                => $parentUser->id,
                'status'                 => 'active',
            ]);

            // 6. Link student to parent
            $student->parents()->attach($parent->id, ['relationship' => 'parent']);

            DB::commit();

            return response()->json([
                'success'         => true,
                'studentId'       => $student->id,
                'admissionNumber' => $data['studentId'],
                'password'        => $data['password'],
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}
