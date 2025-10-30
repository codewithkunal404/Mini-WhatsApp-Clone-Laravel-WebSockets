<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Register - Chat App</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  <style>
    /* 🌈 Base Setup */
    * {
      box-sizing: border-box;
      font-family: "Poppins", "Segoe UI", Tahoma, sans-serif;
    }

    body {
      margin: 0;
      height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      background: linear-gradient(135deg, #25d366, #128c7e);
      overflow: hidden;
    }

    /* 💎 Glassmorphism Box */
    .auth-box {
      background: rgba(255, 255, 255, 0.15);
      backdrop-filter: blur(10px);
      padding: 40px 45px;
      border-radius: 16px;
      width: 400px;
      color: #fff;
      box-shadow: 0 10px 30px rgba(0, 0, 0, 0.25);
      animation: fadeIn 0.8s ease-in-out;
    }

    @keyframes fadeIn {
      from { opacity: 0; transform: translateY(-20px); }
      to { opacity: 1; transform: translateY(0); }
    }

    /* 🌟 Header */
    h2 {
      text-align: center;
      font-weight: 700;
      letter-spacing: 1px;
      margin-bottom: 25px;
      color: #fff;
    }

    .brand-icon {
      display: flex;
      justify-content: center;
      align-items: center;
      font-size: 45px;
      color: #fff;
      margin-bottom: 10px;
      text-shadow: 0 2px 8px rgba(0,0,0,0.2);
    }

    /* 🧩 Input Fields */
    input {
      width: 100%;
      padding: 12px;
      margin-bottom: 15px;
      border: none;
      border-radius: 10px;
      outline: none;
      font-size: 15px;
      color: #333;
    }

    input::placeholder {
      color: #777;
    }

    /* 🎯 Button */
    button {
      width: 100%;
      padding: 12px;
      border: none;
      border-radius: 10px;
      background: #075e54;
      color: white;
      font-weight: bold;
      font-size: 16px;
      cursor: pointer;
      transition: 0.3s ease;
      letter-spacing: 0.5px;
    }

    button:hover {
      background: #0b7867;
      transform: translateY(-1px);
      box-shadow: 0 4px 10px rgba(0,0,0,0.15);
    }

    /* ⚠️ Error Box */
    .error {
      background: rgba(255, 75, 75, 0.9);
      color: #fff;
      padding: 10px;
      border-radius: 8px;
      font-size: 14px;
      margin-bottom: 15px;
      text-align: center;
      animation: shake 0.3s;
    }

    @keyframes shake {
      0%, 100% { transform: translateX(0); }
      25% { transform: translateX(-5px); }
      75% { transform: translateX(5px); }
    }

    /* 🔗 Register Link */
    .link {
      text-align: center;
      margin-top: 12px;
      font-size: 14px;
    }

    .link a {
      color: #fff;
      font-weight: 600;
      text-decoration: underline;
      transition: color 0.3s;
    }

    .link a:hover {
      color: #d9fdd3;
    }

    /* 🌀 Floating Background Bubbles */
    .bubble {
      position: absolute;
      bottom: -100px;
      background: rgba(255, 255, 255, 0.1);
      border-radius: 50%;
      animation: floatUp 10s infinite ease-in-out;
    }

    @keyframes floatUp {
      from { transform: translateY(0) scale(1); opacity: 0.7; }
      to { transform: translateY(-120vh) scale(1.3); opacity: 0; }
    }
  </style>
</head>

<body>
  <!-- 🫧 Animated Background Bubbles -->
  <div class="bubble" style="width:80px; height:80px; left:10%; animation-delay:0s;"></div>
  <div class="bubble" style="width:60px; height:60px; left:70%; animation-delay:2s;"></div>
  <div class="bubble" style="width:100px; height:100px; left:40%; animation-delay:4s;"></div>
  <div class="bubble" style="width:50px; height:50px; left:85%; animation-delay:6s;"></div>

  <!-- 🧑‍💻 Register Box -->
  <div class="auth-box">
    <div class="brand-icon">💬</div>
    <h2>Create Account</h2>

    @if ($errors->any())
      <div class="error">
        @foreach ($errors->all() as $error)
          {{ $error }}<br>
        @endforeach
      </div>
    @endif

    <form method="POST" action="{{ route('register') }}">
      @csrf
      <input type="text" name="username" placeholder="👤 Username" required value="{{ old('username') }}">
      <input type="text" name="phone" placeholder="📱 Phone Number" required value="{{ old('phone') }}">
      <input type="password" name="password" placeholder="🔒 Password" required>
      <input type="password" name="password_confirmation" placeholder="🔒 Confirm Password" required>
      <input type="text" name="location" id="location" placeholder="📍 Location (auto-detect)">
      <button type="submit">Sign Up</button>
    </form>

    <div class="link">
      Already have an account? <a href="{{ route('login.page') }}">Login</a>
    </div>
  </div>

  <script>
    // 🌍 Auto-detect location (city + state)
    if (navigator.geolocation) {
      navigator.geolocation.getCurrentPosition(async (pos) => {
        const { latitude, longitude } = pos.coords;

        try {
          const response = await fetch(
            `https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=${latitude}&lon=${longitude}`
          );
          const data = await response.json();

          const addr = data.address || {};
          const city = addr.city || addr.town || addr.village || addr.county || '';
          const state = addr.state || '';

          const locationName = [city, state].filter(Boolean).join(', ');
          document.getElementById('location').value = locationName || 'Unknown';
        } catch (error) {
          console.error('Location fetch error:', error);
          document.getElementById('location').value = 'Unknown';
        }
      }, () => {
        document.getElementById('location').value = 'Unknown';
      });
    } else {
      document.getElementById('location').value = 'Unknown';
    }
  </script>
</body>
</html>
