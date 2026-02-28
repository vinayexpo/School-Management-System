<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Models\Lead;
use App\Models\LeadCallLog;
use App\Models\LeadStatusHistory;
use App\Models\TeacherLeadPermission;
use App\Models\Teacher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LeadController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $role = $user->userRole?->role;
        if ($role === 'teacher') {
            $teacher    = Teacher::where('user_id', $user->id)->first();
            $permission = $teacher
                ? TeacherLeadPermission::where('teacher_id', $teacher->id)->first()
                : null;
            if (!$permission || !$permission->can_view) {
                return response()->json(['error' => 'No permission to view leads'], 403);
            }
        }
        $query = Lead::with(['callLogs', 'statusHistory']);
        if ($request->has('status')) $query->where('status', $request->status);
        return response()->json($query->orderBy('created_at', 'desc')->get());
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'              => 'required|string',
            'phone'             => 'nullable|string',
            'email'             => 'nullable|email',
            'class_interested'  => 'nullable|string',
            'status'            => 'nullable|string',
            'notes'             => 'nullable|string',
            'source'            => 'nullable|string',
            'assigned_to'       => 'nullable|uuid|exists:users,id',
            'next_followup_date'=> 'nullable|date',
        ]);
        $lead = Lead::create($data);
        LeadStatusHistory::create([
            'lead_id'    => $lead->id,
            'old_status' => null,
            'new_status' => $lead->status,
            'changed_by' => $request->user()->id,
        ]);
        return response()->json($lead, 201);
    }

    public function show(string $id)
    {
        return response()->json(Lead::with(['callLogs', 'statusHistory'])->findOrFail($id));
    }

    public function update(Request $request, string $id)
    {
        $lead      = Lead::findOrFail($id);
        $oldStatus = $lead->status;
        $lead->update($request->only([
            'name', 'phone', 'email', 'class_interested', 'status',
            'notes', 'source', 'assigned_to', 'next_followup_date',
        ]));
        if ($request->has('status') && $request->status !== $oldStatus) {
            LeadStatusHistory::create([
                'lead_id'    => $lead->id,
                'old_status' => $oldStatus,
                'new_status' => $request->status,
                'changed_by' => $request->user()->id,
            ]);
        }
        return response()->json($lead);
    }

    public function destroy(string $id)
    {
        Lead::findOrFail($id)->delete();
        return response()->json(['message' => 'Deleted']);
    }

    /**
     * PUT /leads/{id}/status
     * Dedicated status-update that also logs history.
     */
    public function updateStatus(Request $request, string $id)
    {
        $lead      = Lead::findOrFail($id);
        $oldStatus = $lead->status;
        $newStatus = $request->input('new_status', $request->input('status'));

        if ($newStatus && $newStatus !== $oldStatus) {
            $lead->update(['status' => $newStatus]);
            LeadStatusHistory::create([
                'lead_id'    => $lead->id,
                'old_status' => $oldStatus,
                'new_status' => $newStatus,
                'changed_by' => $request->user()->id,
            ]);
        }

        return response()->json($lead->fresh());
    }

    public function storeCallLog(Request $request, string $id)
    {
        $data = $request->validate([
            'notes'          => 'nullable|string',
            'next_follow_up' => 'nullable|date',
        ]);
        $data['lead_id']   = $id;
        $data['called_by'] = $request->user()->id;
        return response()->json(LeadCallLog::create($data), 201);
    }

    public function storeCallLogFromBody(Request $request)
    {
        $data = $request->validate([
            'lead_id'        => 'required|uuid|exists:leads,id',
            'notes'          => 'nullable|string',
            'next_follow_up' => 'nullable|date',
        ]);
        $data['called_by'] = $request->user()->id;
        return response()->json(LeadCallLog::create($data), 201);
    }

    public function callLogs(Request $request)
    {
        $query = LeadCallLog::query();
        if ($request->has('lead_id')) $query->where('lead_id', $request->lead_id);
        return response()->json($query->orderBy('created_at', 'desc')->get());
    }

    public function statusHistory(Request $request)
    {
        $query = LeadStatusHistory::query();
        if ($request->has('lead_id')) $query->where('lead_id', $request->lead_id);
        return response()->json($query->orderBy('created_at', 'desc')->get());
    }

    public function storeStatusHistory(Request $request)
    {
        $data = $request->validate([
            'lead_id'    => 'required|uuid|exists:leads,id',
            'old_status' => 'nullable|string',
            'new_status' => 'required|string',
        ]);
        $data['changed_by'] = $request->user()->id;
        return response()->json(LeadStatusHistory::create($data), 201);
    }

    public function getSettings()
    {
        $settings = AppSetting::whereIn('key', [
            'leads_module_enabled',
            'leads_permission_mode',
        ])->get()->keyBy('key');
        return response()->json([
            'leads_module_enabled'  => $settings->get('leads_module_enabled')?->value ?? ['enabled' => true],
            'leads_permission_mode' => $settings->get('leads_permission_mode')?->value ?? ['mode' => 'admin_only'],
        ]);
    }

    public function updateSettings(Request $request)
    {
        foreach ($request->all() as $key => $value) {
            if (in_array($key, ['leads_module_enabled', 'leads_permission_mode'])) {
                AppSetting::updateOrCreate(
                    ['key' => $key],
                    ['value' => is_array($value) ? $value : [$key => $value]]
                );
            }
        }
        return response()->json(['message' => 'Settings updated']);
    }

    public function settingsAuditLog()
    {
        $logs = DB::table('settings_audit_log')
            ->whereIn('setting_key', ['leads_module_enabled', 'leads_permission_mode'])
            ->orderBy('created_at', 'desc')
            ->limit(50)
            ->get();
        return response()->json($logs);
    }

    public function teacherPermissions(Request $request)
    {
        $query = TeacherLeadPermission::with('teacher.profiles');
        if ($request->has('teacher_id')) $query->where('teacher_id', $request->teacher_id);
        return response()->json($query->get());
    }

    public function updateTeacherPermission(Request $request, string $teacherId)
    {
        $data = $request->validate([
            'can_view' => 'nullable|boolean',
            'can_edit' => 'nullable|boolean',
            'enabled'  => 'nullable|boolean',
        ]);
        if (isset($data['enabled'])) {
            $data['can_view'] = $data['enabled'];
            $data['can_edit'] = $data['enabled'];
            unset($data['enabled']);
        }
        $perm = TeacherLeadPermission::updateOrCreate(
            ['teacher_id' => $teacherId],
            $data
        );
        return response()->json($perm);
    }

    public function bulk(Request $request)
    {
        $leads   = $request->validate(['leads' => 'required|array'])['leads'];
        $created = [];
        foreach ($leads as $lead) {
            $created[] = Lead::create($lead);
        }
        return response()->json($created, 201);
    }
}
