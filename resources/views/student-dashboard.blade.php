<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Student Dashboard - Academic System</title>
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
        .course-teacher {
            color: #667eea;
            font-size: 13px;
            margin-bottom: 10px;
        }
        .course-info {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 13px;
        }
        .badge-custom {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .chat-widget {
            position: fixed;
            bottom: 30px;
            right: 30px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 5px 40px rgba(0, 0, 0, 0.2);
            width: 350px;
            max-width: 100%;
            z-index: 1000;
        }
        .chat-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px;
            border-radius: 10px 10px 0 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .chat-header h5 { margin: 0; font-size: 16px; }
        .chat-messages {
            height: 300px;
            overflow-y: auto;
            padding: 15px;
            border-bottom: 1px solid #e0e0e0;
        }
        .chat-message {
            margin-bottom: 12px;
            padding: 10px;
            border-radius: 8px;
            font-size: 13px;
            word-wrap: break-word;
        }
        .chat-message.user {
            background: #667eea;
            color: white;
            margin-left: 30px;
            text-align: right;
        }
        .chat-message.ai {
            background: #f0f0f0;
            color: #333;
            margin-right: 30px;
        }
        .chat-input {
            padding: 15px;
            display: flex;
            gap: 10px;
        }
        .chat-input input {
            flex: 1;
            border: 1px solid #e0e0e0;
            border-radius: 20px;
            padding: 8px 15px;
            font-size: 13px;
        }
        .chat-input button {
            background: #667eea;
            color: white;
            border: none;
            border-radius: 50%;
            width: 35px;
            height: 35px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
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
            .chat-widget { width: 90vw; right: 5vw; bottom: 20px; }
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
                        <span class="navbar-text" style="color: white; margin-right: 15px;">👤 {{ Auth::user()->name }}</span>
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
                <a href="/student-dashboard" class="sidebar-item active">
                    <i class="bi bi-speedometer2"></i>
                    <span>Dashboard</span>
                </a>
                <a href="/student/courses" class="sidebar-item">
                    <i class="bi bi-book"></i>
                    <span>My Courses</span>
                </a>
                <a href="/student/grades" class="sidebar-item">
                    <i class="bi bi-graph-up"></i>
                    <span>Grades</span>
                </a>
                <a href="/student/assignments" class="sidebar-item">
                    <i class="bi bi-clipboard-check"></i>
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
                <!-- Welcome Section -->
                <h1 style="margin-bottom: 30px;">Welcome back, {{ Auth::user()->name }}! 👋</h1>

                <!-- Statistics -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="stat-value">3</div>
                            <div class="stat-label">Enrolled Courses</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="stat-value">3.8</div>
                            <div class="stat-label">Current GPA</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="stat-value">12</div>
                            <div class="stat-label">Pending Assignments</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="stat-value">92%</div>
                            <div class="stat-label">Attendance</div>
                        </div>
                    </div>
                </div>

                <!-- My Courses -->
                <div class="card-section">
                    <div class="card-title">
                        <i class="bi bi-book" style="color: #667eea;"></i>
                        My Enrolled Courses
                    </div>
                    
                    <div class="course-card">
                        <div class="course-name">📊 Data Analysis Fundamentals</div>
                        <div class="course-teacher">Taught by: Dr. Sarah Johnson</div>
                        <div class="course-info">
                            <span>Enrollment: Jan 15, 2025</span>
                            <span class="badge badge-custom">In Progress</span>
                        </div>
                    </div>

                    <div class="course-card">
                        <div class="course-name">💻 Advanced Web Development</div>
                        <div class="course-teacher">Taught by: Prof. Mike Chen</div>
                        <div class="course-info">
                            <span>Enrollment: Jan 15, 2025</span>
                            <span class="badge badge-custom">In Progress</span>
                        </div>
                    </div>

                    <div class="course-card">
                        <div class="course-name">🔐 Cybersecurity Essentials</div>
                        <div class="course-teacher">Taught by: Emily Rodriguez</div>
                        <div class="course-info">
                            <span>Enrollment: Jan 15, 2025</span>
                            <span class="badge badge-custom">In Progress</span>
                        </div>
                    </div>
                </div>

                <!-- Recent Grades -->
                <div class="card-section">
                    <div class="card-title">
                        <i class="bi bi-graph-up" style="color: #667eea;"></i>
                        Recent Grades
                    </div>
                    
                    <table class="table table-hover">
                        <thead style="background: #f8f9fa;">
                            <tr>
                                <th>Assignment</th>
                                <th>Course</th>
                                <th>Grade</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>Midterm Exam</td>
                                <td>Data Analysis Fundamentals</td>
                                <td><span class="badge badge-custom">A (92%)</span></td>
                                <td>Mar 10, 2025</td>
                            </tr>
                            <tr>
                                <td>Project Phase 1</td>
                                <td>Advanced Web Development</td>
                                <td><span class="badge badge-custom">A- (88%)</span></td>
                                <td>Mar 08, 2025</td>
                            </tr>
                            <tr>
                                <td>Quiz 3</td>
                                <td>Cybersecurity Essentials</td>
                                <td><span class="badge badge-custom">B+ (85%)</span></td>
                                <td>Mar 05, 2025</td>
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
                        <a href="{{ route('student.assignments') }}" style="padding: 15px; background: #f0f0f0; border-radius: 8px; text-decoration: none; color: #333; text-align: center; font-weight: 600; transition: all 0.3s;" onmouseover="this.style.background='#667eea'; this.style.color='white';" onmouseout="this.style.background='#f0f0f0'; this.style.color='#333';">
                            📝 Submit Assignment
                        </a>
                        <a href="{{ route('student.courses') }}" style="padding: 15px; background: #f0f0f0; border-radius: 8px; text-decoration: none; color: #333; text-align: center; font-weight: 600; transition: all 0.3s;" onmouseover="this.style.background='#667eea'; this.style.color='white';" onmouseout="this.style.background='#f0f0f0'; this.style.color='#333';">
                            📋 View Syllabus
                        </a>
                        <a href="{{ route('student.courses') }}" style="padding: 15px; background: #f0f0f0; border-radius: 8px; text-decoration: none; color: #333; text-align: center; font-weight: 600; transition: all 0.3s;" onmouseover="this.style.background='#667eea'; this.style.color='white';" onmouseout="this.style.background='#f0f0f0'; this.style.color='#333';">
                            💬 Message Instructor
                        </a>
                        <a href="javascript:alert('Schedule Appointment feature coming soon!')" style="padding: 15px; background: #f0f0f0; border-radius: 8px; text-decoration: none; color: #333; text-align: center; font-weight: 600; transition: all 0.3s;" onmouseover="this.style.background='#667eea'; this.style.color='white';" onmouseout="this.style.background='#f0f0f0'; this.style.color='#333';">
                            📅 Schedule Appointment
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Chat Widget -->
    <div class="chat-widget">
        <div class="chat-header">
            <h5>🤖 Ask AI Assistant</h5>
            <button onclick="this.closest('.chat-widget').style.display='none'" style="background: none; border: none; color: white; cursor: pointer;">✕</button>
        </div>
        <div class="chat-messages" id="chatMessages">
            <div class="chat-message ai">Hello! 👋 I'm your AI assistant. Ask me anything about your courses, grades, or assignments!</div>
        </div>
        <div class="chat-input">
            <input type="text" placeholder="Ask a question..." id="chatInput">
            <button onclick="sendMessage()">➤</button>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function sendMessage() {
            const input = document.getElementById('chatInput');
            const message = input.value.trim();
            if (!message) return;

            const messagesDiv = document.getElementById('chatMessages');
            
            // User message
            const userMsg = document.createElement('div');
            userMsg.className = 'chat-message user';
            userMsg.textContent = message;
            messagesDiv.appendChild(userMsg);

            input.value = '';
            messagesDiv.scrollTop = messagesDiv.scrollHeight;

            // Call simple web route endpoint
            fetch('/chat', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify({
                    message: message
                })
            })
            .then(response => response.json())
            .then(data => {
                if (!data.success) {
                    throw new Error(data.reply || 'Error');
                }
                
                const aiMsg = document.createElement('div');
                aiMsg.className = 'chat-message ai';
                aiMsg.textContent = data.reply;
                messagesDiv.appendChild(aiMsg);
                messagesDiv.scrollTop = messagesDiv.scrollHeight;
            })
            .catch(error => {
                const aiMsg = document.createElement('div');
                aiMsg.className = 'chat-message ai error';
                aiMsg.textContent = 'Error: ' + error.message;
                messagesDiv.appendChild(aiMsg);
                messagesDiv.scrollTop = messagesDiv.scrollHeight;
            });
        }

        document.getElementById('chatInput').addEventListener('keypress', (e) => {
            if (e.key === 'Enter') sendMessage();
        });
    </script>
</body>
</html>
