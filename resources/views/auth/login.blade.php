<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Masuk - Asset IT RS AZRA</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css" rel="stylesheet">
    <link rel="icon" type="image/png" href="{{ asset('images/favicon_azra.png') }}">
    <style>
        body {
            font-family: 'Instrument Sans', sans-serif;
        }

        .auth-left {
            background-color: #007774;
            /* background-image:
                url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.10'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E"),
                linear-gradient(160deg, #007774 0%, #005f5c 100%); */
        }

        .auth-right {
            background-color: #007774;
            background-image: linear-gradient(160deg, #007774 0%, #005f5c 100%);
        }

        .input-group {
            margin-bottom: 1rem;
        }

        .input-group label {
            display: block;
            margin-bottom: 0.45rem;
            font-weight: 600;
            font-size: 0.9rem;
            color: rgba(255, 255, 255, 0.92);
        }

        .input-group input {
            width: 100%;
            padding: 0.8rem 2.75rem 0.8rem 0.95rem;
            border: 1px solid #d7e1ea;
            border-radius: 10px;
            font-size: 0.95rem;
            transition: all 0.2s;
            background: #f8fafc;
            color: #0f172a;
        }

        .input-group input:focus {
            outline: none;
            border-color: #007774;
            background: #fff;
            box-shadow: 0 0 0 4px rgba(0, 119, 116, 0.10);
        }

        .input-icon-wrapper {
            position: relative;
        }

        .input-icon {
            position: absolute;
            right: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: #64748b;
            cursor: pointer;
            font-size: 1.25rem;
            z-index: 1;
        }

        .login-btn {
            width: 100%;
            background: #ffffff;
            color: #007774;
            border: none;
            padding: 0.85rem 1rem;
            border-radius: 10px;
            font-weight: 700;
            font-size: 0.95rem;
            cursor: pointer;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            box-shadow: 0 8px 18px rgba(0, 0, 0, 0.12);
        }

        .login-btn:hover {
            background: #f0fdfa;
            transform: translateY(-1px);
        }

        .error-message {
            background: #fef2f2;
            border: 1px solid #fee2e2;
            color: #dc2626;
            padding: 0.75rem 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.875rem;
        }

        .success-message {
            background: #f0fdf4;
            border: 1px solid #dcfce7;
            color: #007774;
            padding: 0.75rem 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.875rem;
        }
    </style>
</head>

<body class="min-h-screen">
    <div class="login-container flex flex-col lg:flex-row min-h-screen">
        <!-- Left Side - Branding Panel -->
        <div class="relative min-h-[38vh] lg:min-h-screen lg:w-3/5 lg:order-1 overflow-hidden bg-slate-900">
            <img src="{{ asset('images/kiri-login.jpeg') }}" alt="RS Azra"
                class="absolute inset-0 w-full h-full object-cover object-[center_50%]">
        </div>

        <!-- Right Side - Login Form -->
        <div class="auth-left flex justify-center items-center min-h-[70vh] lg:min-h-screen lg:w-2/5 px-6 py-8 lg:order-2">
            <form method="POST" action="{{ route('login') }}" class="w-full max-w-[430px]">
                @csrf

                <div class="mb-8">
                    <img src="{{ asset('images/logo-azra-mutu.png') }}" alt="Logo RS Azra" class="h-16 w-auto mb-5">
                    <p class="text-white/70 text-xs font-semibold tracking-[0.2em] uppercase mb-2">Rumah Sakit Azra</p>
                    <h1 class="text-2xl font-bold text-white tracking-tight leading-snug">Sistem Serah Terima Aset IT</h1>
                    {{-- <p class="text-white/75 text-sm mt-3">Masuk untuk melanjutkan</p> --}}
                </div>

                @if(session('error'))
                <div class="error-message">
                    <i class="ri-error-warning-line"></i>
                    <span>{{ session('error') }}</span>
                </div>
                @endif

                @if(session('success'))
                <div class="success-message">
                    <i class="ri-checkbox-circle-line"></i>
                    <span>{{ session('success') }}</span>
                </div>
                @endif

                <div class="input-group">
                    <label for="login">Nama Pengguna</label>
                    <div class="input-icon-wrapper">
                        <input type="text" name="login" id="login" value="{{ old('login', old('email')) }}" required
                            autofocus placeholder="Masukkan nama pengguna"
                            class="@error('login') border-red-400 @enderror @error('email') border-red-400 @enderror">
                        <i class="ri-user-line input-icon"></i>
                    </div>
                    @error('login')
                    <p class="mt-1 text-red-500 text-sm">{{ $message }}</p>
                    @enderror
                </div>

                <div class="input-group">
                    <label for="password">Kata Sandi</label>
                    <div class="input-icon-wrapper">
                        <input type="password" name="password" id="password" required placeholder="Masukkan kata sandi"
                            @error('password') class="border-red-400" @enderror>
                        <i class="ri-lock-line input-icon toggle-password"></i>
                    </div>
                    @error('password')
                    <p class="mt-1 text-red-500 text-sm">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex items-center justify-between mb-5">
                    <label class="flex items-center text-sm text-white/80 cursor-pointer">
                        <input type="checkbox" name="remember" id="remember"
                            class="w-4 h-4 text-teal-600 border-gray-300 rounded focus:ring-teal-500">
                        <span class="ml-2">Ingat saya</span>
                    </label>
                </div>

                <button type="submit" class="login-btn">
                    <i class="ri-login-circle-line"></i>
                    Masuk
                </button>

                <a href="{{ route('auth.sso.redirect') }}" class="login-btn" style="margin-top:10px;display:inline-flex;justify-content:center;text-decoration:none;background:#0f766e;">
                    <i class="ri-shield-keyhole-line"></i>
                    Login via SSO
                </a>

                
            </form>
        </div>
    </div>

    <script>
        document.querySelector('.toggle-password').addEventListener('click', function() {
            const input = this.parentElement.querySelector('input');
            if (input.type === 'password') {
                input.type = 'text';
                this.classList.remove('ri-lock-line');
                this.classList.add('ri-lock-unlock-line');
            } else {
                input.type = 'password';
                this.classList.remove('ri-lock-unlock-line');
                this.classList.add('ri-lock-line');
            }
        });
    </script>
</body>

</html>
