<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Teacher Dashboard - Academic System</title>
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
        .navbar-brand { font-weight: bold; font-size: 20px; }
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
        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
            margin-bottom: 20px;
            border-left: 5px solid #667eea;
        }
        .stat-value {
            font-size: 32px;
            font-weight: bold;
            color: #667eea;
        }
        .stat-label {
            color: #999;
            font-size: 14px;
            margin-top: 5px;
        }
        .card-section {
            background: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
            margin-bottom: 25px;
        }
        .card-title {
            font-size: 20px;
            font-weight: bold;
            color: #333;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .course-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            border: 1px solid #e0e0e0;
            margin-bottom: 15px;
            transition: all 0.3s;
        }
        .course-card:hover {
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            transform: translateY(-2px);
        }
        .course-name {
            font-weight: 600;
            color: #333;
            margin-bottom: 8px;
        }
        .course-info {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 13px;
            margin-bottom: 10px;
        }
        .badge-custom {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .student-item {
            padding: 12px;
            border-bottom: 1px solid #e0e0e0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .student-item:last-child {
            border-bottom: none;
        }
        .grade-input {
            width: 80px;
            padding: 6px 10px;
            border: 1px solid #e0e0e0;
            border-radius: 5px;
            font-size: 13px;
        }
        .logout-btn {
            color: white;
            text-decoration: none;
            padding: 8px 15px;
            border-radius: 5px;
            background: rgba(255, 255, 255, 0.2);
            transition: all 0.3s;
        }
        .logout-btn:hover {
            background: rgba(255, 255, 255, 0.3);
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
                        <span class="navbar-text" style="color: white; margin-right: 15px;">👨‍🏫 {{ Auth::user()->name }}</span>
                    </li>
                    <li class="nav-item">
                        <a class="logout-btn" href="{{ route('logout') }}" onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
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
                <a href="/teacher-dashboard" class="sidebar-item active">
                    <i class="bi bi-speedometer2"></i>
                    <span>Dashboard</span>
                </a>
                <a href="/teacher/courses" class="sidebar-item">
                    <i class="bi bi-book"></i>
                    <span>My Courses</span>
                </a>
                <a href="/teacher/students" class="sidebar-item">
                    <i class="bi bi-people"></i>
                    <span>Students</span>
                </a>
                <a href="/teacher/grades" class="sidebar-item">
                    <i class="bi bi-pencil-square"></i>
                    <span>Grading</span>
                </a>
                <a href="/teacher/analytics" class="sidebar-item">
                    <i class="bi bi-bar-chart"></i>
                    <span>Analytics</span>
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
                <!-- Welcome Section -->
                <h1 style="margin-bottom: 30px;">Welcome back, Prof. {{ Auth::user()->name }}! 👋</h1>

                <!-- Statistics -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="stat-value">4</div>
                            <div class="stat-label">Total Courses</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="stat-value">87</div>
                            <div class="stat-label">Total Students</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="stat-value">23</div>
                            <div class="stat-label">Pending Grades</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="stat-value">15</div>
                            <div class="stat-label">Pending Submissions</div>
                        </div>
                    </div>
                </div>

                <!-- My Courses -->
                <div class="card-section">
                    <div class="card-title">
                        <i class="bi bi-book" style="color: #667eea;"></i>
                        My Courses
                    </div>
                    
                    <div class="course-card">
                        <div class="course-name">📊 Data Analysis Fundamentals</div>
                        <div class="course-info">
                            <span>👥 28 Students</span>
                            <span>📚 12 Weeks</span>
                            <span class="badge badge-custom">Active</span>
                        </div>
                    </div>

                    <div class="course-card">
                        <div class="course-name">💻 Advanced Web Development</div>
                        <div class="course-info">
                            <span>👥 31 Students</span>
                            <span>📚 14 Weeks</span>
                            <span class="badge badge-custom">Active</span>
                        </div>
                    </div>

                    <div class="course-card">
                        <div class="course-name">🔐 Cybersecurity Essentials</div>
                        <div class="course-info">
                            <span>👥 22 Students</span>
                            <span>📚 10 Weeks</span>
                            <span class="badge badge-custom">Active</span>
                        </div>
                    </div>

                    <div class="course-card">
                        <div class="course-name">🤖 Machine Learning Basics</div>
                        <div class="course-info">
                            <span>👥 18 Students</span>
                            <span>📚 12 Weeks</span>
                            <span class="badge badge-custom">Active</span>
                        </div>
                    </div>
                </div>

                <!-- Pending Grading -->
                <div class="card-section">
                    <div class="card-title">
                        <i class="bi bi-pencil-square" style="color: #667eea;"></i>
                        Pending Grading
                    </div>
                    
                    <table class="table table-hover">
                        <thead style="background: #f8f9fa;">
                            <tr>
                                <th>Student</th>
                                <th>Course</th>
                                <th>Assignment</th>
                                <th>Submitted</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>John Doe</td>
                                <td>Data Analysis Fundamentals</td>
                                <td>Midterm Project</td>
                                <td>3 hours ago</td>
                                <td><button class="btn btn-sm btn-primary">Grade</button></td>
                            </tr>
                            <tr>
                                <td>Jane Smith</td>
                                <td>Advanced Web Development</td>
                                <td>Web App Assignment</td>
                                <td>5 hours ago</td>
                                <td><button class="btn btn-sm btn-primary">Grade</button></td>
                            </tr>
                            <tr>
                                <td>Mike Johnson</td>
                                <td>Cybersecurity Essentials</td>
                                <td>Security Report</td>
                                <td>1 day ago</td>
                                <td><button class="btn btn-sm btn-primary">Grade</button></td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Quick Actions -->
                <div class="card-section">
                    <div class="card-title">
                        <i class="bi bi-lightning" style="color: #667eea;"></i>
                        Quick Actions
                    </div>
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
                        <a href="javascript:alert('Create Assignment feature coming soon!')" style="padding: 15px; background: #f0f0f0; border-radius: 8px; text-decoration: none; color: #333; text-align: center; font-weight: 600; transition: all 0.3s;" onmouseover="this.style.background='#667eea'; this.style.color='white';" onmouseout="this.style.background='#f0f0f0'; this.style.color='#333';">
                            ➕ Create Assignment
                        </a>
                        <a href="javascript:alert('Send Announcement feature coming soon!')" style="padding: 15px; background: #f0f0f0; border-radius: 8px; text-decoration: none; color: #333; text-align: center; font-weight: 600; transition: all 0.3s;" onmouseover="this.style.background='#667eea'; this.style.color='white';" onmouseout="this.style.background='#f0f0f0'; this.style.color='#333';">
                            📢 Send Announcement
                        </a>
                        <a href="{{ route('teacher.analytics') }}" style="padding: 15px; background: #f0f0f0; border-radius: 8px; text-decoration: none; color: #333; text-align: center; font-weight: 600; transition: all 0.3s;" onmouseover="this.style.background='#667eea'; this.style.color='white';" onmouseout="this.style.background='#f0f0f0'; this.style.color='#333';">
                            📊 View Class Performance
                        </a>
                        <a href="{{ route('teacher.students') }}" style="padding: 15px; background: #f0f0f0; border-radius: 8px; text-decoration: none; color: #333; text-align: center; font-weight: 600; transition: all 0.3s;" onmouseover="this.style.background='#667eea'; this.style.color='white';" onmouseout="this.style.background='#f0f0f0'; this.style.color='#333';">
                            💬 Message Students
                        </a>
                    </div>
                </div>

                <!-- Recent Activity -->
                <div class="card-section">
                    <div class="card-title">
                        <i class="bi bi-clock-history" style="color: #667eea;"></i>
                        Recent Activity
                    </div>
                    
                    <div style="font-size: 14px; line-height: 2;">
                        <div style="padding: 12px; border-bottom: 1px solid #e0e0e0;">
                            <strong>John Doe</strong> submitted assignment: <strong>Midterm Project</strong> in Data Analysis (3 hours ago)
                        </div>
                        <div style="padding: 12px; border-bottom: 1px solid #e0e0e0;">
                            <strong>Jane Smith</strong> asked a question in Advanced Web Development (2 hours ago)
                        </div>
                        <div style="padding: 12px; border-bottom: 1px solid #e0e0e0;">
                            <strong>Mike Johnson</strong> submitted assignment: <strong>Security Report</strong> in Cybersecurity (1 day ago)
                        </div>
                        <div style="padding: 12px;">
                            You graded assignment: <strong>Quiz 2</strong> for 28 students in Data Analysis (1 day ago)
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
