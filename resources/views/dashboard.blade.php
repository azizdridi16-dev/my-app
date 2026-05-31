<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Academic Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .main-container {
            width: 100%;
            max-width: 900px;
            padding: 20px;
        }
        .content-wrapper {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            align-items: center;
        }
        .welcome-section {
            color: white;
        }
        .welcome-section h1 {
            font-size: 48px;
            font-weight: bold;
            margin-bottom: 20px;
            line-height: 1.2;
        }
        .welcome-section p {
            font-size: 18px;
            opacity: 0.95;
            margin-bottom: 15px;
            line-height: 1.6;
        }
        .features-list {
            list-style: none;
            margin-top: 30px;
        }
        .features-list li {
            padding: 10px 0;
            font-size: 16px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .features-list li:before {
            content: "✓";
            color: #fff;
            font-weight: bold;
            font-size: 20px;
        }
        .auth-container {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        .auth-card {
            background: white;
            border-radius: 15px;
            padding: 40px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
            text-align: center;
        }
        .auth-card h3 {
            color: #333;
            margin-bottom: 10px;
            font-weight: bold;
            font-size: 24px;
        }
        .auth-card p {
            color: #666;
            margin-bottom: 25px;
            font-size: 14px;
        }
        .btn-auth {
            padding: 15px 40px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            width: 100%;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s ease;
            cursor: pointer;
        }
        .btn-signup {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .btn-signup:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
            color: white;
            text-decoration: none;
        }
        .btn-signin {
            background: white;
            color: #667eea;
            border: 2px solid #667eea;
        }
        .btn-signin:hover {
            background: #667eea;
            color: white;
            text-decoration: none;
        }
        .credentials-box {
            background: rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.3);
            border-radius: 10px;
            padding: 20px;
            margin-top: 30px;
            color: white;
        }
        .credentials-box h5 {
            font-size: 14px;
            margin-bottom: 15px;
            opacity: 0.9;
        }
        .credential-item {
            font-size: 12px;
            line-height: 1.8;
            font-family: monospace;
            background: rgba(0, 0, 0, 0.2);
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 10px;
        }
        .credential-item:last-child {
            margin-bottom: 0;
        }
        @media (max-width: 768px) {
            .content-wrapper {
                grid-template-columns: 1fr;
            }
            .welcome-section h1 {
                font-size: 32px;
            }
            .welcome-section p {
                font-size: 16px;
            }
        }
    </style>
</head>
<body>
    <div class="main-container">
        <div class="content-wrapper">
            <!-- Welcome Section -->
            <div class="welcome-section">
                <h1>🎓 Academic Management System</h1>
                <p>Welcome to the complete academic platform for managing courses, grades, and student progress.</p>
                
                <ul class="features-list">
                    <li>Manage courses and assignments</li>
                    <li>Track grades and GPA</li>
                    <li>AI-powered chatbot assistance</li>
                    <li>Role-based access control</li>
                    <li>Real-time notifications</li>
                </ul>

                <div class="credentials-box">
                    <h5>📌 Demo Credentials:</h5>
                    <div class="credential-item">
                        <strong>Admin:</strong> admin@academic.com / password
                    </div>
                    <div class="credential-item">
                        <strong>Teacher:</strong> teacher1@academic.com / password
                    </div>
                    <div class="credential-item">
                        <strong>Student:</strong> student1@academic.com / password
                    </div>
                </div>
            </div>

            <!-- Authentication Section -->
            <div class="auth-container">
                <!-- Sign Up Card -->
                <div class="auth-card">
                    <h3>New Here?</h3>
                    <p>Create your account and start managing your academic journey.</p>
                    <a href="{{ route('register') }}" class="btn-auth btn-signup">
                        Sign Up Now
                    </a>
                </div>

                <!-- Sign In Card -->
                <div class="auth-card">
                    <h3>Welcome Back</h3>
                    <p>Sign in to access your dashboard and all features.</p>
                    <a href="{{ route('login') }}" class="btn-auth btn-signin">
                        Sign In
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
