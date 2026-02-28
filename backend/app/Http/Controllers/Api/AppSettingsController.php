<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Models\SettingsAuditLog;
use Illuminate\Http\Request;

class AppSettingsController extends Controller
{
    public function index()
    {
        return response()->json(AppSetting::all()->keyBy('key'));
    }

    public function update(Request $request, string $key)
    {
        $data = $request->validate(['value' => 'required']);
        $old = AppSetting::where('key', $key)->first();
        $setting = AppSetting::updateOrCreate(
            ['key' => $key],
            ['value' => $data['value'], 'updated_by' => $request->user()->id]
        );
        \App\Models\SettingsAuditLog::create([
            'setting_key' => $key,
            'old_value' => $old?->value,
            'new_value' => $data['value'],
            'changed_by' => $request->user()->id,
        ]);
        return response()->json($setting);
    }
}
