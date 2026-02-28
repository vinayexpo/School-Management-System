<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $query = Notification::where('user_id', $request->user()->id)
            ->orderBy('created_at', 'desc');
        if ($request->has('limit')) $query->limit((int) $request->limit);
        return response()->json($query->get());
    }

    public function markRead(Request $request, string $id)
    {
        $notification = Notification::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();
        $notification->update(['is_read' => true]);
        return response()->json($notification);
    }

    public function markAllRead(Request $request)
    {
        Notification::where('user_id', $request->user()->id)
            ->where('is_read', false)
            ->update(['is_read' => true]);
        return response()->json(['message' => 'All marked as read']);
    }

    public function destroy(string $id)
    {
        Notification::findOrFail($id)->delete();
        return response()->json(['message' => 'Deleted']);
    }

    public function deleteRead(Request $request)
    {
        Notification::where('user_id', $request->user()->id)
            ->where('is_read', true)
            ->delete();
        return response()->json(['message' => 'Read notifications deleted']);
    }
}
