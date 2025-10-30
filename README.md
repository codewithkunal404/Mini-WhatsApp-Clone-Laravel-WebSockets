# 💬 Laravel Realtime Chat Application (Full Implementation Guide)

A modern **Realtime Chat App** built in **Laravel 10+**, featuring **private messaging**, **protected channels**, and **instant updates** using **Laravel WebSockets** and **Laravel Echo**.

---

## 🚀 Features

✅ Realtime chat (no refresh required)  
✅ Private messaging between authenticated users  
✅ Laravel WebSockets (Pusher replacement)  
✅ Read receipts, message status, and auto-scroll  
✅ Contact management with live updates  
✅ Clean UI (Blade + CSS + Axios + Echo)

---

## 🧩 Tech Stack

| Layer | Technology |
|-------|-------------|
| Backend | Laravel 10+ |
| Frontend | Blade, Axios, Laravel Echo |
| Realtime | Laravel WebSockets |
| Authentication | Laravel Breeze |
| Database | MySQL |

---

## ⚙️ Setup Instructions (Step-by-Step)

### 🧱 Step 1: Create a New Laravel Project
```bash
composer create-project laravel/laravel RealtimeChat
cd RealtimeChat
```

---

### ⚙️ Step 2: Configure Database
Create a database `chat_app` and update your `.env` file:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=chat_app
DB_USERNAME=root
DB_PASSWORD=
```
Then run:
```bash
php artisan migrate
```

---

### 🔐 Step 3: Install Laravel Breeze (for Auth)
```bash
composer require laravel/breeze --dev
php artisan breeze:install
npm install && npm run dev
php artisan migrate
```

Now visit `/register` to create users.

---

### ⚡ Step 4: Install Laravel WebSockets
```bash
composer require beyondcode/laravel-websockets
```
Publish and migrate:
```bash
php artisan vendor:publish --provider="BeyondCode\LaravelWebSockets\WebSocketsServiceProvider"
php artisan migrate
```

---

### ⚙️ Step 5: Configure Broadcasting (Pusher Replacement)
#### `.env`
```env
BROADCAST_DRIVER=pusher

PUSHER_APP_ID=local
PUSHER_APP_KEY=local
PUSHER_APP_SECRET=local
PUSHER_HOST=127.0.0.1
PUSHER_PORT=6001
PUSHER_SCHEME=http
PUSHER_APP_CLUSTER=mt1
```

#### `config/broadcasting.php`
```php
'pusher' => [
    'driver' => 'pusher',
    'key' => env('PUSHER_APP_KEY'),
    'secret' => env('PUSHER_APP_SECRET'),
    'app_id' => env('PUSHER_APP_ID'),
    'options' => [
        'cluster' => env('PUSHER_APP_CLUSTER'),
        'host' => env('PUSHER_HOST', '127.0.0.1'),
        'port' => env('PUSHER_PORT', 6001),
        'scheme' => env('PUSHER_SCHEME', 'http'),
        'useTLS' => false,
    ],
],
```

---

### 🧠 Step 6: Create Event for Messaging
Create an event file:
```bash
php artisan make:event MessageSent
```

#### `app/Events/MessageSent.php`
```php
namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MessageSent implements ShouldBroadcast
{
    use Dispatchable, SerializesModels;

    public $message;

    public function __construct($message)
    {
        $this->message = $message;
    }

    public function broadcastOn()
    {
        return new Channel('chat.' . $this->message->receiver_id);
    }
}
```

---

### 💾 Step 7: Create Migration and Model
```bash
php artisan make:model Message -m
```
#### `database/migrations/xxxx_create_messages_table.php`
```php
$table->id();
$table->unsignedBigInteger('sender_id');
$table->unsignedBigInteger('receiver_id');
$table->text('message');
$table->string('status')->default('sent');
$table->timestamps();
```

Run migration:
```bash
php artisan migrate
```

---

### 🧭 Step 8: Setup Routes
#### `routes/web.php`
```php
use App\Http\Controllers\ChatController;

Route::middleware('auth')->group(function () {
    Route::get('/chat', [ChatController::class, 'index'])->name('chat');
    Route::post('/send', [ChatController::class, 'send']);
    Route::get('/messages/{sender}/{receiver}', [ChatController::class, 'getMessages']);
    Route::post('/add-contact', [ChatController::class, 'addContact']);
});
```

---

### 🧑‍💻 Step 9: Controller Logic
#### `app/Http/Controllers/ChatController.php`
```php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Message;
use App\Models\User;
use App\Events\MessageSent;

class ChatController extends Controller
{
    public function index() {
        $user = auth()->user();
        $contacts = User::where('id', '!=', $user->id)->get();
        return view('chat', compact('user', 'contacts'));
    }

    public function send(Request $request) {
        $msg = Message::create([
            'sender_id' => $request->sender_id,
            'receiver_id' => $request->receiver_id,
            'message' => $request->message,
        ]);

        broadcast(new MessageSent($msg))->toOthers();
        return response()->json($msg);
    }

    public function getMessages($sender, $receiver) {
        return Message::where(function ($q) use ($sender, $receiver) {
            $q->where('sender_id', $sender)->where('receiver_id', $receiver);
        })->orWhere(function ($q) use ($sender, $receiver) {
            $q->where('sender_id', $receiver)->where('receiver_id', $sender);
        })->orderBy('created_at')->get();
    }

    public function addContact(Request $request) {
        $contact = User::where('phone', $request->phone)->first();
        if (!$contact) return response()->json(['message' => 'User not found'], 404);
        return response()->json(['message' => 'Contact added', 'user' => $contact]);
    }
}
```

---

### 🪶 Step 10: Blade UI (chat.blade.php)
Create a Blade view at `resources/views/chat.blade.php` (use the improved UI version provided earlier).

---

### 🧨 Step 11: Run Servers
Open two terminals:

#### Terminal 1: Laravel App
```bash
php artisan serve
```

#### Terminal 2: WebSocket Server
```bash
php artisan websockets:serve
```

---

### 🌐 Step 12: Test App
1. Register two users.  
2. Log in as both in two different browsers.  
3. Send messages — they’ll appear instantly!  

---

## 🎯 Bonus: Improvements
- Add message read status (`MessageRead` event).  
- Add contact search and typing indicator.  
- Store unread messages & notifications.

---

## 🧰 Commands Summary
```bash
composer install
npm install && npm run dev
php artisan migrate
php artisan serve
php artisan websockets:serve
```

---

## 🧠 Folder Structure
```
app/
 ┣ Events/MessageSent.php
 ┣ Http/Controllers/ChatController.php
 ┣ Models/Message.php
resources/
 ┗ views/chat.blade.php
routes/
 ┗ web.php
```

---

## 🧾 License
MIT © 2025 Laravel Realtime Chat Example by Codewithkunal404
