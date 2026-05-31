<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assignments - Academic System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .navbar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }
        .sidebar {
            background: white;
            min-height: 100vh;
            box-shadow: 2px 0 5px rgba(0, 0, 0, 0.05);
            padding: 20px 0;
        }
        .sidebar-item {
            padding: 15px 20px;
            color: #666;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 10px;
            border-left: 4px solid transparent;
            transition: all 0.3s;
        }
        .sidebar-item:hover {
            background: #f0f0f0;
            color: #667eea;
            border-left-color: #667eea;
        }
        .sidebar-item.active {
            background: #f0f0f0;
            color: #667eea;
            border-left-color: #667eea;
            font-weight: 600;
        }
        .main-content {
            padding: 30px;
        }
        @media (max-width: 768px) {
            .sidebar { display: none; }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-dark navbar-expand-lg">
        <div class="container-fluid">
            <a class="navbar-brand" href="/dashboard">🎓 Academic System</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <span class="navbar-text" style="color: white; margin-right: 15px;">👨‍🎓 {{ Auth::user()->name }}</span>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('logout') }}" onclick="event.preventDefault(); document.getElementById('logout-form').submit();" style="color: white; text-decoration: none; padding: 8px 15px; border-radius: 5px; background: rgba(255, 255, 255, 0.2); transition: all 0.3s;" onmouseover="this.style.background='rgba(255, 255, 255, 0.3)'" onmouseout="this.style.background='rgba(255, 255, 255, 0.2)'">
                            Logout
                        </a>
                        <form id="logout-form" action="{{ route('logout') }}" method="POST" style="display: none;">
                            @csrf
                        </form>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="row g-0">
        <!-- Sidebar -->
        <div class="col-md-2">
            <div class="sidebar">
                <a href="/student-dashboard" class="sidebar-item">
                    <i class="bi bi-speedometer2"></i>
                    <span>Dashboard</span>
                </a>
                <a href="/student/courses" class="sidebar-item">
                    <i class="bi bi-book"></i>
                    <span>My Courses</span>
                </a>
                <a href="/student/grades" class="sidebar-item">
                    <i class="bi bi-star"></i>
                    <span>Grades</span>
                </a>
                <a href="/student/assignments" class="sidebar-item active">
                    <i class="bi bi-file-text"></i>
                    <span>Assignments</span>
                </a>
                <a href="#profile" class="sidebar-item">
                    <i class="bi bi-person"></i>
                    <span>Profile</span>
                </a>
            </div>
        </div>

        <!-- Main Content -->
        <div class="col-md-10">
            <div class="main-content">
                <h1 class="mb-4">Assignments</h1>

                @if($assignments->count() > 0)
                    <div class="row">
                        @foreach($assignments as $assignment)
                            <div class="col-md-6 mb-4">
                                <div class="card border-start border-primary" style="border-left-width: 4px;">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between">
                                            <h5 class="card-title">{{ $assignment->title ?? 'Assignment' }}</h5>
                                            @if($assignment->due_date && \Carbon\Carbon::parse($assignment->due_date)->isFuture())
                                                <span class="badge bg-warning">Pending</span>
                                            @else
                                                <span class="badge bg-danger">Due</span>
                                            @endif
                                        </div>
                                        <p class="card-text text-muted">{{ $assignment->course->title }}</p>
                                        @if($assignment->description)
                                            <p class="card-text">{{ $assignment->description }}</p>
                                        @endif
                                        @if($assignment->due_date)
                                            <small class="text-muted">
                                                <strong>Due:</strong> {{ \Carbon\Carbon::parse($assignment->due_date)->format('M d, Y h:i A') }}
                                            </small>
                                        @endif
                                        <div class="mt-3">
                                            <button class="btn btn-primary btn-sm">Submit Assignment</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="alert alert-info text-center py-5">No assignments at this time.</div>
                @endif
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
