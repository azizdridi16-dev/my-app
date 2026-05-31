<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Admin Dashboard - Academic System</title>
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
            justify-content: space-between;
        }
        .badge-custom {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .action-buttons {
            display: flex;
            gap: 8px;
        }
        .btn-sm-custom {
            padding: 6px 12px;
            border-radius: 5px;
            border: none;
            cursor: pointer;
            font-size: 12px;
            font-weight: 600;
            transition: all 0.3s;
        }
        .btn-edit {
            background: #e3f2fd;
            color: #1976d2;
        }
        .btn-edit:hover {
            background: #1976d2;
            color: white;
        }
        .btn-delete {
            background: #ffebee;
            color: #d32f2f;
        }
        .btn-delete:hover {
            background: #d32f2f;
            color: white;
        }
        .btn-activate {
            background: #e8f5e9;
            color: #388e3c;
        }
        .btn-activate:hover {
            background: #388e3c;
            color: white;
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
        .status-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        .status-active {
            background: #e8f5e9;
            color: #388e3c;
        }
        .status-inactive {
            background: #ffebee;
            color: #d32f2f;
        }
        .status-pending {
            background: #fff3e0;
            color: #f57c00;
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
                        <span class="navbar-text" style="color: white; margin-right: 15px;">👨‍💼 {{ Auth::user()->name }}</span>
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
                <a href="/admin-dashboard" class="sidebar-item active">
                    <i class="bi bi-speedometer2"></i>
                    <span>Dashboard</span>
                </a>
                <a href="/admin/users" class="sidebar-item">
                    <i class="bi bi-people"></i>
                    <span>Users</span>
                </a>
                <a href="/admin/courses" class="sidebar-item">
                    <i class="bi bi-book"></i>
                    <span>Courses</span>
                </a>
                <a href="/admin/statistics" class="sidebar-item">
                    <i class="bi bi-graph-up"></i>
                    <span>Statistics</span>
                </a>
            </div>
        </div>

        <!-- Main Content -->
        <div class="col-md-10">
            <div class="main-content">
                <!-- Welcome Section -->
                <h1 style="margin-bottom: 30px;">Admin Dashboard 👋</h1>

                <!-- Statistics -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="stat-value">156</div>
                            <div class="stat-label">Total Users</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="stat-value">24</div>
                            <div class="stat-label">Active Courses</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="stat-value">48</div>
                            <div class="stat-label">Teachers</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="stat-value">85</div>
                            <div class="stat-label">Students</div>
                        </div>
                    </div>
                </div>

                <!-- User Management -->
                <div class="card-section">
                    <div class="card-title">
                        <span>
                            <i class="bi bi-people" style="color: #667eea;"></i>
                            User Management
                        </span>
                        <button class="btn btn-sm btn-primary">+ Add User</button>
                    </div>
                    
                    <table class="table table-hover">
                        <thead style="background: #f8f9fa;">
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Joined</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>Admin User</td>
                                <td>admin@academic.com</td>
                                <td><span class="badge badge-custom">Admin</span></td>
                                <td><span class="status-badge status-active">Active</span></td>
                                <td>Jan 1, 2025</td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="btn-sm-custom btn-edit">Edit</button>
                                        <button class="btn-sm-custom btn-delete">Delete</button>
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td>Dr. Sarah Johnson</td>
                                <td>teacher1@academic.com</td>
                                <td><span class="badge badge-custom">Teacher</span></td>
                                <td><span class="status-badge status-active">Active</span></td>
                                <td>Jan 15, 2025</td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="btn-sm-custom btn-edit">Edit</button>
                                        <button class="btn-sm-custom btn-delete">Delete</button>
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td>John Doe</td>
                                <td>student1@academic.com</td>
                                <td><span class="badge badge-custom">Student</span></td>
                                <td><span class="status-badge status-active">Active</span></td>
                                <td>Jan 20, 2025</td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="btn-sm-custom btn-edit">Edit</button>
                                        <button class="btn-sm-custom btn-delete">Delete</button>
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td>Jane Smith</td>
                                <td>jane@academic.com</td>
                                <td><span class="badge badge-custom">Student</span></td>
                                <td><span class="status-badge status-pending">Pending</span></td>
                                <td>Mar 1, 2025</td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="btn-sm-custom btn-activate">Activate</button>
                                        <button class="btn-sm-custom btn-delete">Reject</button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- System Statistics -->
                <div class="row mb-4">
                    <div class="col-md-6">
                        <div class="card-section">
                            <div class="card-title">
                                <i class="bi bi-book" style="color: #667eea;"></i>
                                Active Courses
                            </div>
                            
                            <div style="font-size: 14px;">
                                <div style="padding: 12px; border-bottom: 1px solid #e0e0e0; display: flex; justify-content: space-between;">
                                    <span><strong>Data Analysis Fundamentals</strong></span>
                                    <span style="background: #e8f5e9; color: #388e3c; padding: 4px 8px; border-radius: 5px;">28 students</span>
                                </div>
                                <div style="padding: 12px; border-bottom: 1px solid #e0e0e0; display: flex; justify-content: space-between;">
                                    <span><strong>Advanced Web Development</strong></span>
                                    <span style="background: #e8f5e9; color: #388e3c; padding: 4px 8px; border-radius: 5px;">31 students</span>
                                </div>
                                <div style="padding: 12px; border-bottom: 1px solid #e0e0e0; display: flex; justify-content: space-between;">
                                    <span><strong>Cybersecurity Essentials</strong></span>
                                    <span style="background: #e8f5e9; color: #388e3c; padding: 4px 8px; border-radius: 5px;">22 students</span>
                                </div>
                                <div style="padding: 12px; display: flex; justify-content: space-between;">
                                    <span><strong>Machine Learning Basics</strong></span>
                                    <span style="background: #e8f5e9; color: #388e3c; padding: 4px 8px; border-radius: 5px;">18 students</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="card-section">
                            <div class="card-title">
                                <i class="bi bi-clock-history" style="color: #667eea;"></i>
                                System Activity
                            </div>
                            
                            <div style="font-size: 13px; line-height: 2;">
                                <div style="padding: 8px 0; border-bottom: 1px solid #e0e0e0;">
                                    ✅ 15 new users registered (Last 24 hours)
                                </div>
                                <div style="padding: 8px 0; border-bottom: 1px solid #e0e0e0;">
                                    ✅ 48 assignments submitted (Last 24 hours)
                                </div>
                                <div style="padding: 8px 0; border-bottom: 1px solid #e0e0e0;">
                                    ✅ 32 grades entered (Last 24 hours)
                                </div>
                                <div style="padding: 8px 0; border-bottom: 1px solid #e0e0e0;">
                                    ⚠️ 5 pending user approvals
                                </div>
                                <div style="padding: 8px 0;">
                                    📊 System uptime: 99.8%
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="card-section">
                    <div class="card-title">
                        <i class="bi bi-lightning" style="color: #667eea;"></i>
                        Administrative Actions
                    </div>
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
                        <a href="{{ route('admin.users') }}" style="padding: 15px; background: #f0f0f0; border-radius: 8px; text-decoration: none; color: #333; text-align: center; font-weight: 600; transition: all 0.3s;" onmouseover="this.style.background='#667eea'; this.style.color='white';" onmouseout="this.style.background='#f0f0f0'; this.style.color='#333';">
                            ➕ Add New User
                        </a>
                        <a href="{{ route('admin.courses') }}" style="padding: 15px; background: #f0f0f0; border-radius: 8px; text-decoration: none; color: #333; text-align: center; font-weight: 600; transition: all 0.3s;" onmouseover="this.style.background='#667eea'; this.style.color='white';" onmouseout="this.style.background='#f0f0f0'; this.style.color='#333';">
                            📚 Create Course
                        </a>
                        <a href="javascript:alert('Manage Permissions feature coming soon!')" style="padding: 15px; background: #f0f0f0; border-radius: 8px; text-decoration: none; color: #333; text-align: center; font-weight: 600; transition: all 0.3s;" onmouseover="this.style.background='#667eea'; this.style.color='white';" onmouseout="this.style.background='#f0f0f0'; this.style.color='#333';">
                            🔐 Manage Permissions
                        </a>
                        <a href="{{ route('admin.statistics') }}" style="padding: 15px; background: #f0f0f0; border-radius: 8px; text-decoration: none; color: #333; text-align: center; font-weight: 600; transition: all 0.3s;" onmouseover="this.style.background='#667eea'; this.style.color='white';" onmouseout="this.style.background='#f0f0f0'; this.style.color='#333';">
                            📊 Generate Reports
                        </a>
                        <a href="javascript:alert('System Settings feature coming soon!')" style="padding: 15px; background: #f0f0f0; border-radius: 8px; text-decoration: none; color: #333; text-align: center; font-weight: 600; transition: all 0.3s;" onmouseover="this.style.background='#667eea'; this.style.color='white';" onmouseout="this.style.background='#f0f0f0'; this.style.color='#333';">
                            ⚙️ System Settings
                        </a>
                        <a href="javascript:alert('Send Notifications feature coming soon!')" style="padding: 15px; background: #f0f0f0; border-radius: 8px; text-decoration: none; color: #333; text-align: center; font-weight: 600; transition: all 0.3s;" onmouseover="this.style.background='#667eea'; this.style.color='white';" onmouseout="this.style.background='#f0f0f0'; this.style.color='#333';">
                            📧 Send Notifications
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
