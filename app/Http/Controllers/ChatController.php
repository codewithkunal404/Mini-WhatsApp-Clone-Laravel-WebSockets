<?php

namespace App\Http\Controllers;

use App\Events\MessageRead;
use App\Events\MessageSent;
use Illuminate\Http\Request;
use App\Models\ChatUser;
use App\Models\ChatMessage;
use App\Models\ChatContact;
use Illuminate\Support\Facades\Hash;

class ChatController extends Controller
{
    // 🏠 Main chat page
    public function index(Request $request)
    {
        $user = $request->session()->get('user');

        // If not logged in → go to login page
        if (!$user) {
            return redirect('/login');
        }

        // ✅ Load only contacts added by this user
        $contacts = ChatContact::where('user_id', $user->id)
            ->with('contact')
            ->get()
            ->pluck('contact');

        return view('chat', [
            'user' => $user,       // Correct key (not 'users')
            'contacts' => $contacts
        ]);
    }

    // 🧾 Show Register Page
    public function showRegister()
    {
        return view('register');
    }

    // 🧩 Register new user
    public function register(Request $request)
    {
        $request->validate([
            'username' => 'required|string|min:3|max:50',
            'phone' => 'required|string|unique:chat_users,phone',
            'password' => 'required|string|min:6|confirmed',
            'location' => 'nullable|string|max:255'
        ]);

        $user = ChatUser::create([
            'username' => $request->username,
            'phone' => $request->phone,
            'password' => Hash::make($request->password),
            'location' => $request->location ?? 'Unknown'
        ]);

        $request->session()->put('user', $user);
        return redirect('/');
    }

    // 🔐 Login page
    public function showLogin()
    {
        return view('login');
    }

    // 🔑 Login user
    public function login(Request $request)
    {
        $request->validate([
            'phone' => 'required|string',
            'password' => 'required|string',
        ]);

        $user = ChatUser::where('phone', $request->phone)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return back()->withErrors(['invalid' => 'Invalid phone or password']);
        }

        $request->session()->put('user', $user);
        return redirect('/');
    }

    // 🚪 Logout
    public function logout(Request $request)
    {
        $request->session()->forget('user');
        return redirect('/login');
    }

    // ➕ Add contact by phone
    public function addContact(Request $request)
    {
        $request->validate(['phone' => 'required|string']);

        $user = $request->session()->get('user');
        $contact = ChatUser::where('phone', $request->phone)->first();

        if (!$contact) {
            return response()->json(['message' => 'No user found with that phone number'], 404);
        }

        if ($contact->id === $user->id) {
            return response()->json(['message' => 'You cannot add yourself'], 400);
        }

        $newContact = ChatContact::firstOrCreate([
            'user_id' => $user->id,
            'contact_id' => $contact->id,
        ]);

        return response()->json([
            'message' => 'User added successfully!',
            'user' => $contact
        ]);
    }

    // 💬 Send message
    public function sendMessage(Request $request)
    {
        $request->validate([
            'sender_id' => 'required|integer',
            'receiver_id' => 'required|integer',
            'message' => 'required|string|max:1000'
        ]);

        $message = ChatMessage::create([
            'sender_id' => $request->sender_id,
            'receiver_id' => $request->receiver_id,
            'message' => $request->message,
            'status' => 'sent',
        ]);

        broadcast(new MessageSent($message))->toOthers();

        return response()->json([
            'status' => 'sent',
            'message' => $message,
        ]);
    }

    // 📥 Fetch chat messages
    public function getMessages($sender, $receiver)
    {
        $messages = ChatMessage::where(function ($q) use ($sender, $receiver) {
            $q->where('sender_id', $sender)->where('receiver_id', $receiver);
        })
            ->orWhere(function ($q) use ($sender, $receiver) {
                $q->where('sender_id', $receiver)->where('receiver_id', $sender);
            })
            ->orderBy('created_at')
            ->get()
            ->map(function ($msg) {
                $msg->formatted_time = $msg->created_at->format('d M, h:i A');
                return $msg;
            });

        // 🟡 Update delivered status
        ChatMessage::where('receiver_id', $sender)
            ->where('sender_id', $receiver)
            ->where('status', 'sent')
            ->update(['status' => 'delivered']);

        return response()->json($messages);
    }

    // ✅ Mark messages as read
    public function markAsRead($senderId, $receiverId)
    {
        ChatMessage::where('sender_id', $senderId)
            ->where('receiver_id', $receiverId)
            ->where('status', '!=', 'read')
            ->update(['status' => 'read']);

        broadcast(new MessageRead($senderId, $receiverId))->toOthers();

        return response()->json(['status' => 'read']);
    }
}
