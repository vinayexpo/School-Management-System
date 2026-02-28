<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Message;
use App\Models\Profile;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MessageController extends Controller
{
    /**
     * GET /messages?contact_id=X&student_id=Y
     * Returns conversation thread with a specific contact.
     */
    public function index(Request $request)
    {
        $userId    = $request->user()->id;
        $contactId = $request->query('contact_id') ?? $request->query('with_user');

        $query = Message::where(function ($q) use ($userId, $contactId) {
            if ($contactId) {
                $q->where(function ($q2) use ($userId, $contactId) {
                    $q2->where('sender_id', $userId)->where('receiver_id', $contactId);
                })->orWhere(function ($q2) use ($userId, $contactId) {
                    $q2->where('sender_id', $contactId)->where('receiver_id', $userId);
                });
            } else {
                $q->where('sender_id', $userId)->orWhere('receiver_id', $userId);
            }
        });

        if ($request->has('student_id') && $request->query('student_id')) {
            $query->where('student_id', $request->query('student_id'));
        }

        $messages = $query->orderBy('created_at')->get();

        // Map receiver_id → recipient_id for frontend compatibility
        return response()->json($messages->map(fn($m) => [
            'id'           => $m->id,
            'sender_id'    => $m->sender_id,
            'recipient_id' => $m->receiver_id,
            'receiver_id'  => $m->receiver_id,
            'student_id'   => $m->student_id,
            'content'      => $m->content,
            'is_read'      => (bool) $m->is_read,
            'created_at'   => $m->created_at,
        ]));
    }

    /**
     * POST /messages
     * Accepts recipient_id or receiver_id, optional student_id.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'recipient_id' => 'nullable|uuid|exists:users,id',
            'receiver_id'  => 'nullable|uuid|exists:users,id',
            'student_id'   => 'nullable|uuid|exists:students,id',
            'content'      => 'required|string',
        ]);

        $receiverId = $data['recipient_id'] ?? $data['receiver_id'] ?? null;
        if (!$receiverId) {
            return response()->json(['message' => 'recipient_id or receiver_id required'], 422);
        }

        $message = Message::create([
            'sender_id'   => $request->user()->id,
            'receiver_id' => $receiverId,
            'student_id'  => $data['student_id'] ?? null,
            'content'     => $data['content'],
        ]);

        return response()->json([
            'id'           => $message->id,
            'sender_id'    => $message->sender_id,
            'recipient_id' => $message->receiver_id,
            'receiver_id'  => $message->receiver_id,
            'student_id'   => $message->student_id,
            'content'      => $message->content,
            'is_read'      => false,
            'created_at'   => $message->created_at,
        ], 201);
    }

    /**
     * POST /messages/mark-read
     * Accepts optional message_ids array; marks all unread for current user if not provided.
     */
    public function markRead(Request $request)
    {
        $userId = $request->user()->id;

        if ($request->has('message_ids') && is_array($request->message_ids)) {
            Message::whereIn('id', $request->message_ids)
                ->where('receiver_id', $userId)
                ->update(['is_read' => true]);
        } else {
            Message::where('receiver_id', $userId)
                ->where('is_read', false)
                ->update(['is_read' => true]);
        }

        return response()->json(['message' => 'Marked as read']);
    }

    /**
     * GET /messages/contacts
     * Returns a list of unique contacts the current user has conversed with,
     * including last message, unread count, and student context.
     */
    public function contacts(Request $request)
    {
        $userId = $request->user()->id;

        // Get all messages involving the current user
        $messages = Message::where('sender_id', $userId)
            ->orWhere('receiver_id', $userId)
            ->orderBy('created_at', 'desc')
            ->get();

        // Group conversations by (other_user_id, student_id)
        $conversations = [];
        foreach ($messages as $msg) {
            $otherUserId = $msg->sender_id === $userId ? $msg->receiver_id : $msg->sender_id;
            $key         = $otherUserId . '|' . ($msg->student_id ?? '');

            if (!isset($conversations[$key])) {
                $conversations[$key] = [
                    'other_user_id' => $otherUserId,
                    'student_id'    => $msg->student_id,
                    'last_message'  => $msg->content,
                    'last_time'     => $msg->created_at,
                    'unread_count'  => 0,
                ];
            }

            if ($msg->receiver_id === $userId && !$msg->is_read) {
                $conversations[$key]['unread_count']++;
            }
        }

        // Enrich with user profile data
        $contacts = [];
        foreach ($conversations as $conv) {
            $profile = Profile::where('user_id', $conv['other_user_id'])->first();
            $name    = $profile?->full_name ?? 'Unknown';
            $avatar  = $profile?->photo_url ?? null;

            // Determine role from user_roles
            $role = DB::table('user_roles')
                ->where('user_id', $conv['other_user_id'])
                ->value('role') ?? 'user';

            $contact = [
                'id'            => $conv['other_user_id'],
                'name'          => $name,
                'role'          => $role,
                'avatar'        => $avatar,
                'lastMessage'   => $conv['last_message'],
                'lastMessageTime' => $conv['last_time'],
                'unreadCount'   => $conv['unread_count'],
                'studentId'     => $conv['student_id'],
                'studentName'   => null,
            ];

            // Add student name if conversation is linked to a student
            if ($conv['student_id']) {
                $student = Student::find($conv['student_id']);
                $contact['studentName'] = $student?->full_name ?? null;
            }

            $contacts[] = $contact;
        }

        return response()->json(array_values($contacts));
    }
}
