<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>@yield('title') - VibEco Admin</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-primary: #020904;
            --bg-secondary: #051207;
            --bg-card: rgba(9, 24, 15, 0.45);
            --border-color: rgba(5, 46, 22, 0.4);
            --text-primary: #f3f4f6;
            --text-secondary: #9ca3af;
            --primary-accent: #22c55e;
            --primary-glow: rgba(34, 197, 94, 0.15);
            --bg-input: rgba(9, 24, 15, 0.5);
            --success: #22c55e;
            --danger: #ef4444;
            --sidebar-width: 260px;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Plus Jakarta Sans', sans-serif;
        }

        body {
            background-color: var(--bg-primary);
            color: var(--text-primary);
            min-height: 100vh;
            display: flex;
            overflow-x: hidden;
        }

        h1, h2, h3, h4, h5, h6, .logo {
            font-family: 'Outfit', sans-serif;
        }

        /* Sidebar */
        aside {
            width: var(--sidebar-width);
            background-color: var(--bg-secondary);
            border-right: 1px solid var(--border-color);
            display: flex;
            flex-direction: column;
            position: fixed;
            top: 0;
            bottom: 0;
            left: 0;
            z-index: 100;
            transition: transform 0.3s ease;
        }

        .logo {
            padding: 24px;
            font-size: 20px;
            font-weight: 800;
            letter-spacing: 0.5px;
            border-bottom: 1px solid var(--border-color);
        }

        .menu {
            display: flex;
            flex-direction: column;
            gap: 8px;
            padding: 24px 16px;
            flex-grow: 1;
        }

        .menu-item {
            display: flex;
            align-items: center;
            padding: 12px 16px;
            color: var(--text-secondary);
            text-decoration: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .menu-item:hover {
            color: var(--text-primary);
            background-color: rgba(255, 255, 255, 0.05);
        }

        .menu-item.active {
            color: #ffffff;
            background-color: var(--primary-accent);
        }

        .sidebar-footer {
            padding: 16px;
            border-top: 1px solid var(--border-color);
        }

        .logout-btn {
            width: 100%;
            padding: 12px;
            background-color: transparent;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            color: var(--text-secondary);
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .logout-btn:hover {
            background-color: rgba(239, 68, 68, 0.1);
            border-color: var(--danger);
            color: var(--danger);
        }

        /* Main Content */
        main {
            margin-left: var(--sidebar-width);
            flex-grow: 1;
            padding: 40px;
            min-height: 100vh;
            width: calc(100% - var(--sidebar-width));
        }

        header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 32px;
        }

        h1 {
            font-size: 24px;
            font-weight: 600;
        }

        .admin-profile {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .profile-name {
            font-size: 14px;
            font-weight: 500;
        }

        .profile-role {
            font-size: 11px;
            color: var(--text-secondary);
            background-color: var(--primary-glow);
            color: var(--primary-accent);
            padding: 2px 8px;
            border-radius: 9999px;
            font-weight: 600;
        }

        /* Common Components */
        .glass-card {
            background: var(--bg-card);
            backdrop-filter: blur(12px);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 24px;
            box-shadow: none; /* No shadow */
        }

        .btn {
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: 500;
            font-size: 14px;
            cursor: pointer;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: none;
            box-shadow: none;
        }

        .btn-primary {
            background-color: var(--primary-accent);
            color: #ffffff;
        }

        .btn-primary:hover {
            opacity: 0.9;
        }

        .btn-danger {
            background-color: var(--danger);
            color: #ffffff;
        }

        .btn-danger:hover {
            opacity: 0.9;
        }

        /* Alert notifications */
        .alert {
            padding: 16px;
            border-radius: 8px;
            margin-bottom: 24px;
            font-size: 14px;
        }

        .alert-success {
            background-color: rgba(34, 197, 94, 0.1);
            border: 1px solid var(--success);
            color: var(--success);
        }

        .alert-error {
            background-color: rgba(239, 68, 68, 0.1);
            border: 1px solid var(--danger);
            color: var(--danger);
        }

        /* Responsive */
        @media (max-width: 768px) {
            aside {
                transform: translateX(-100%);
            }
            main {
                margin-left: 0;
                width: 100%;
                padding: 20px;
            }
        }
    </style>
    @yield('styles')
</head>
<body>
    <!-- Sidebar -->
    <aside>
        <div class="logo"><span style="color: var(--primary-accent);">VibEco</span> Admin</div>
        <nav class="menu">
            <a href="{{ route('admin.dashboard') }}" class="menu-item {{ Request::routeIs('admin.dashboard') ? 'active' : '' }}">Dashboard</a>
            <a href="{{ route('admin.classes') }}" class="menu-item {{ Request::routeIs('admin.classes') ? 'active' : '' }}">Manajemen Kelas</a>
            <a href="{{ route('admin.teachers') }}" class="menu-item {{ Request::routeIs('admin.teachers') ? 'active' : '' }}">Manajemen Guru</a>
            <a href="{{ route('admin.students') }}" class="menu-item {{ Request::routeIs('admin.students') ? 'active' : '' }}">Manajemen Siswa</a>
            <a href="{{ route('admin.settings') }}" class="menu-item {{ Request::routeIs('admin.settings') ? 'active' : '' }}">Pengaturan</a>
        </nav>
        <div class="sidebar-footer">
            <form action="{{ route('admin.logout') }}" method="POST">
                @csrf
                <button type="submit" class="logout-btn">Log Out</button>
            </form>
        </div>
    </aside>

    <!-- Content -->
    <main>
        <header>
            <div>
                <h1>@yield('title')</h1>
            </div>
            <div class="admin-profile">
                <div style="text-align: right;">
                    <div class="profile-name">{{ Auth::user()->userable->name }}</div>
                    <div class="profile-role">ADMINISTRATOR</div>
                </div>
            </div>
        </header>

        @if(session('success'))
            <div class="alert alert-success">
                {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-error">
                <ul>
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>
</body>
</html>
