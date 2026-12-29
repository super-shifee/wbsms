<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#1F527F">
    <title>@yield('title', config('app.name'))</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {
            --campus-blue: #1F527F;
            --campus-blue-dark: #174268;
            --campus-background: #F5F6FA;
            --campus-text: #212529;
        }
        body {
            min-height: 100vh;
            background: var(--campus-background);
            color: var(--campus-text);
            font-family: Arial, Inter, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            font-size: 15px;
        }
        .campus-navbar {
            width: 100%;
            min-height: 64px;
            background-color: var(--campus-blue);
            box-shadow: 0 1px 3px rgba(27, 52, 75, 0.14);
            padding: 0;
        }
        .campus-navbar .container-fluid {
            width: 100%;
            max-width: none;
            min-height: 64px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            padding: 10px 16px;
        }
        .campus-navbar .navbar-brand {
            color: #fff;
            font-size: 17px;
            font-weight: 700;
            line-height: 1.2;
            white-space: normal;
            margin: 0;
        }
        .campus-toggler {
            width: 44px;
            height: 44px;
            display: inline-flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 5px;
            color: #fff;
            background: transparent;
            border: 1px solid rgba(255, 255, 255, 0.75);
            border-radius: 4px;
            padding: 0;
            margin-left: auto;
        }
        .campus-toggler:focus { box-shadow: 0 0 0 2px rgba(255, 255, 255, 0.22); }
        .campus-toggler-lines,
        .campus-toggler-lines::before,
        .campus-toggler-lines::after {
            width: 20px;
            height: 2px;
            display: block;
            background: #fff;
            content: '';
        }
        .campus-toggler-lines { position: relative; }
        .campus-toggler-lines::before,
        .campus-toggler-lines::after { position: absolute; left: 0; }
        .campus-toggler-lines::before { top: -7px; }
        .campus-toggler-lines::after { top: 7px; }
        .campus-navbar .navbar-collapse {
            flex-basis: 100%;
            width: 100%;
            max-height: calc(100vh - 64px);
            overflow-y: auto;
            overflow-x: hidden;
            background: var(--campus-blue);
            border-top: 1px solid rgba(255, 255, 255, 0.16);
            margin-top: 10px;
        }
        .campus-navbar .navbar-collapse.collapsing {
            transition: height 0.25s ease;
        }
        .campus-nav {
            width: 100%;
            display: flex;
            flex-direction: column;
            align-items: stretch;
            gap: 3px;
            margin: 8px 0 0 !important;
        }
        .campus-nav .nav-link {
            display: block;
            width: 100%;
            color: #fff;
            border-radius: 4px;
            font-size: 14px;
            line-height: 1.2;
            padding: 11px 12px;
            white-space: normal;
            text-align: left;
        }
        .campus-nav .nav-link:hover,
        .campus-nav .nav-link.active { color: #fff; background: #2E668F; }
        .campus-user {
            width: 100%;
            min-width: 0;
            margin: 8px 0 4px;
            padding-top: 10px;
            border-top: 1px solid rgba(255, 255, 255, 0.16);
        }
        .campus-user-name { color: #fff; font-size: 13px; line-height: 1.25; max-width: 170px; }
        .campus-user-role { color: rgba(255, 255, 255, 0.72); font-size: 11px; text-transform: uppercase; }
        .btn-primary { background-color: var(--campus-blue); border-color: var(--campus-blue); }
        .btn-primary:hover, .btn-primary:focus { background-color: var(--campus-blue-dark); border-color: var(--campus-blue-dark); }
        .btn-outline-primary { color: var(--campus-blue); border-color: var(--campus-blue); }
        .btn-outline-primary:hover { background-color: var(--campus-blue); border-color: var(--campus-blue); }
        .card { border-radius: 6px; }
        .card, .table-responsive { box-shadow: 0 2px 8px rgba(32, 50, 68, 0.06); }
        .form-control, .form-select { border-radius: 4px; border-color: #d7dde5; }
        .form-control:focus, .form-select:focus { border-color: #7ba0c2; box-shadow: 0 0 0 0.2rem rgba(31, 82, 127, 0.12); }
        .table { margin-bottom: 0; }
        .table thead th { background: #f8f9fb; color: #4a5562; font-size: 13px; font-weight: 700; border-bottom-width: 1px; }
        .table td { font-size: 14px; }
        .text-primary, .page-heading, .section-title { color: var(--campus-blue) !important; }
        .auth-card { max-width: 28rem; }
        .app-content { max-width: 1320px; }
        @media (max-width: 575.98px) {
            .campus-navbar .container-fluid { padding-inline: 12px; }
            .campus-navbar .navbar-brand { max-width: calc(100% - 56px); }
        }
    </style>
</head>
<body>
    @php
        $roleLabels = [
            \App\Models\User::ROLE_ADMINISTRATOR => 'Administrator',
            \App\Models\User::ROLE_DEPARTMENT_HEAD => 'Department Head',
            \App\Models\User::ROLE_INSTRUCTOR => 'Lecturer',
            \App\Models\User::ROLE_STUDENT => 'Student',
        ];
    @endphp
    <nav class="navbar navbar-dark campus-navbar">
        <div class="container-fluid">
            <a class="navbar-brand" href="{{ route('home') }}">Ambo University · Woliso Campus</a>
            @auth
                <button class="navbar-toggler campus-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#campusNavigation" aria-controls="campusNavigation" aria-expanded="false" aria-label="Toggle navigation">
                    <span class="campus-toggler-lines" aria-hidden="true"></span>
                </button>
                <div class="collapse navbar-collapse" id="campusNavigation">
                    <div class="navbar-nav campus-nav">
                        @if(auth()->user()->role === \App\Models\User::ROLE_ADMINISTRATOR)
                            <a class="nav-link {{ request()->routeIs('dashboard.administrator') ? 'active' : '' }}" href="{{ route('dashboard.administrator') }}">Dashboard</a>
                            <a class="nav-link {{ request()->routeIs('dashboard.administrator.users.*') ? 'active' : '' }}" href="{{ route('dashboard.administrator.users.index') }}">Users</a>
                            <a class="nav-link {{ request()->routeIs('dashboard.administrator.academic-years.*') ? 'active' : '' }}" href="{{ route('dashboard.administrator.academic-years.index') }}">Academic Years</a>
                            <a class="nav-link {{ request()->routeIs('dashboard.administrator.semesters.*') ? 'active' : '' }}" href="{{ route('dashboard.administrator.semesters.index') }}">Semesters</a>
                            <a class="nav-link {{ request()->routeIs('dashboard.administrator.departments.*') ? 'active' : '' }}" href="{{ route('dashboard.administrator.departments.index') }}">Departments</a>
                            <a class="nav-link {{ request()->routeIs('dashboard.administrator.sections.*') ? 'active' : '' }}" href="{{ route('dashboard.administrator.sections.index') }}">Sections</a>
                            <a class="nav-link {{ request()->routeIs('dashboard.administrator.rooms.*') ? 'active' : '' }}" href="{{ route('dashboard.administrator.rooms.index') }}">Rooms</a>
                            <a class="nav-link {{ request()->routeIs('dashboard.administrator.courses.*') ? 'active' : '' }}" href="{{ route('dashboard.administrator.courses.index') }}">Courses</a>
                            <a class="nav-link {{ request()->routeIs('dashboard.administrator.availability.*') ? 'active' : '' }}" href="{{ route('dashboard.administrator.availability.index') }}">Lecturer Availability</a>
                            <a class="nav-link {{ request()->routeIs('dashboard.administrator.schedules.create') ? 'active' : '' }}" href="{{ route('dashboard.administrator.schedules.create') }}">Create Schedule</a>
                            <a class="nav-link {{ request()->routeIs('dashboard.administrator.schedule-generation.*') ? 'active' : '' }}" href="{{ route('dashboard.administrator.schedule-generation.create') }}">Generate Schedule</a>
                            <a class="nav-link {{ request()->routeIs('dashboard.administrator.schedules.*') && !request()->routeIs('dashboard.administrator.schedules.create') ? 'active' : '' }}" href="{{ route('dashboard.administrator.schedules.index') }}">Manage Schedules</a>
                            <a class="nav-link {{ request()->routeIs('dashboard.administrator.change-requests.*') ? 'active' : '' }}" href="{{ route('dashboard.administrator.change-requests.index') }}">Change Requests</a>
                            <a class="nav-link {{ request()->routeIs('dashboard.administrator.announcements.*') ? 'active' : '' }}" href="{{ route('dashboard.administrator.announcements.index') }}">Announcements</a>
                            <a class="nav-link {{ request()->routeIs('dashboard.administrator.reports.*') ? 'active' : '' }}" href="{{ route('dashboard.administrator.reports.index') }}">Reports</a>
                        @elseif(auth()->user()->role === \App\Models\User::ROLE_DEPARTMENT_HEAD)
                            <a class="nav-link {{ request()->routeIs('dashboard.department-head') ? 'active' : '' }}" href="{{ route('dashboard.department-head') }}">Dashboard</a>
                        @elseif(auth()->user()->role === \App\Models\User::ROLE_INSTRUCTOR)
                            <a class="nav-link {{ request()->routeIs('dashboard.instructor') ? 'active' : '' }}" href="{{ route('dashboard.instructor') }}">Dashboard</a>
                            <a class="nav-link {{ request()->routeIs('dashboard.instructor.schedules.*') ? 'active' : '' }}" href="{{ route('dashboard.instructor.schedules.index') }}">My Schedules</a>
                            <a class="nav-link {{ request()->routeIs('dashboard.instructor.availability.*') ? 'active' : '' }}" href="{{ route('dashboard.instructor.availability.index') }}">Availability</a>
                            <a class="nav-link {{ request()->routeIs('dashboard.instructor.change-requests.*') ? 'active' : '' }}" href="{{ route('dashboard.instructor.change-requests.index') }}">Change Requests</a>
                        @elseif(auth()->user()->role === \App\Models\User::ROLE_STUDENT)
                            @php($studentUnreadCount = auth()->user()->unreadNotifications()->count())
                            <a class="nav-link {{ request()->routeIs('dashboard.student') ? 'active' : '' }}" href="{{ route('dashboard.student') }}">Dashboard</a>
                            <a class="nav-link {{ request()->routeIs('dashboard.student.schedule.*') ? 'active' : '' }}" href="{{ route('dashboard.student.schedule.index') }}">My Schedule</a>
                            <a class="nav-link {{ request()->routeIs('dashboard.student.notifications.*') ? 'active' : '' }}" href="{{ route('dashboard.student.notifications.index') }}">
                                Notifications
                                @if($studentUnreadCount > 0)
                                    <span class="badge text-bg-light ms-1">{{ $studentUnreadCount }}</span>
                                @endif
                            </a>
                            <a class="nav-link {{ request()->routeIs('dashboard.student.announcements.*') ? 'active' : '' }}" href="{{ route('dashboard.student.announcements.index') }}">Announcements</a>
                        @endif
                    </div>
                    <div class="campus-user d-flex align-items-center gap-3">
                        <div class="text-lg-end d-none d-sm-block">
                            <div class="campus-user-name text-truncate">{{ auth()->user()->name }}</div>
                            <div class="campus-user-role">{{ $roleLabels[auth()->user()->role] }}</div>
                        </div>
                        <form method="post" action="{{ route('logout') }}" class="ms-auto">
                            @csrf
                            <button class="btn btn-outline-light btn-sm" type="submit">Logout</button>
                        </form>
                    </div>
                </div>
            @endauth
        </div>
    </nav>

    <main class="container-fluid app-content px-3 px-md-4 py-4">
        @yield('content')
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const navigation = document.getElementById('campusNavigation');
            if (!navigation || !window.bootstrap) return;

            navigation.querySelectorAll('a.nav-link').forEach(function (link) {
                link.addEventListener('click', function () {
                    const collapse = bootstrap.Collapse.getOrCreateInstance(navigation, { toggle: false });
                    collapse.hide();
                });
            });
        });
    </script>
</body>
</html>
