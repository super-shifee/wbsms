<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#174a7e">
    <title>@yield('title', config('app.name'))</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root { --campus-blue: #174a7e; }
        body { min-height: 100vh; background: #f5f7fa; }
        .campus-navbar, .btn-primary { background-color: var(--campus-blue); }
        .btn-primary { border-color: var(--campus-blue); }
        .btn-primary:hover, .btn-primary:focus { background-color: #10385f; border-color: #10385f; }
        .auth-card { max-width: 28rem; }
    </style>
</head>
<body>
    <nav class="navbar navbar-dark campus-navbar">
        <div class="container">
            <a class="navbar-brand fw-semibold" href="{{ route('home') }}">
                Ambo University · Woliso Campus
            </a>
            @auth
                <div class="d-flex align-items-center gap-3">
                    <span class="text-white small d-none d-sm-inline">{{ auth()->user()->name }}</span>
                    <form method="post" action="{{ route('logout') }}">
                        @csrf
                        <button class="btn btn-outline-light btn-sm" type="submit">Log out</button>
                    </form>
                </div>
            @endauth
        </div>
    </nav>

    <main class="container py-4 py-md-5">
        @yield('content')
    </main>
</body>
</html>
