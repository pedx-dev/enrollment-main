<?php
require_once 'includes/config.php';

$error = '';
$success = '';

if (isset($_GET['registered'])) {
    $success = 'Registration successful! Please wait for admin approval before logging in.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Please fill in all fields';
    } else {
        $result = loginUser($email, $password);
        if ($result['success']) {
            if ($result['role'] === 'admin') {
                header('Location: admin/dashboard.php');
            } else {
                header('Location: teacher/dashboard.php');
            }
            exit;
        } else {
            $error = $result['message'];
        }
    }
}

if (isLoggedIn()) {
    if (getUserType() === 'admin') {
        header('Location: admin/dashboard.php');
    } else {
        header('Location: teacher/dashboard.php');
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Holy Cross College - Login</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdn.jsdelivr.net/npm/daisyui@latest/dist/full.min.css" rel="stylesheet" type="text/css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap');
        
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            margin: 0;
            padding: 0;
        }

        .brand-side {
            background-color: #002D4C; 
            position: relative;
        }

        .form-side {
            background-color: #ffffff;
            position: relative;
        }

        .btn-brand {
            background-color: #002D4C;
            border: none;
            color: white;
            border-radius: 8px;
            height: 50px;
            transition: all 0.3s ease;
        }

        .btn-brand:hover {
            background-color: #001b2e;
            transform: translateY(-2px);
        }

        .input-custom {
            background-color: #F8FAFC;
            border: 1px solid #E2E8F0;
            border-radius: 8px;
            transition: all 0.2s ease;
        }

        .input-custom:focus {
            background-color: #ffffff;
            border-color: #002D4C;
            outline: none;
            box-shadow: 0 0 0 2px rgba(0, 45, 76, 0.05);
        }

        .campus-bg {
            position: absolute;
            inset: 0;
            opacity: 0.3;
            z-index: 0;
            object-fit: cover;
        }

        /* Simple container for login form */
        .login-container {
            position: relative;
            width: 100%;
            max-width: 28rem;
        }

        /* Slide In Animation */
        .slide-in {
            animation: slideIn 0.5s ease;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Registration link styling */
        .register-link {
            text-align: center;
            margin-top: 1.5rem;
            padding-top: 1.5rem;
            border-top: 1px solid #e2e8f0;
        }

        .register-link a {
            color: #002D4C;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .register-link a:hover {
            color: #001b2e;
            text-decoration: underline;
        }
    </style>
</head>
<body class="min-h-screen">

    <div class="flex flex-col md:flex-row min-h-screen">
        
        <div class="md:w-1/2 flex flex-col brand-side text-white p-12 justify-center items-center text-center overflow-hidden">
            <img src="https://hccp-sms.holycrosscollegepampanga.edu.ph/public/assets/images/hcc_campus.jpg" alt="Campus" class="campus-bg w-full h-full">
            
            <div class="relative z-10">
                <img src="https://hccp-sms.holycrosscollegepampanga.edu.ph/public/assets/images/logo4.png" alt="HCC Logo" class="w-40 h-40 mx-auto mb-6">
                <p class="italic tracking-widest text-xs mb-4 opacity-90">Fides • Caritas • Libertas</p>
                <h1 class="text-3xl md:text-4xl font-extrabold tracking-tight mb-2">HOLY CROSS COLLEGE</h1>
                <p class="text-blue-100/70 font-medium">Enrollment Management System</p>
            </div>
        </div>

        <div class="md:w-1/2 flex items-center justify-center p-8 md:p-20 form-side">
            <div class="login-container slide-in">
                <div class="mb-10">
                    <h2 class="text-3xl font-bold text-slate-800 tracking-tight">Sign In</h2>
                    <p class="text-slate-500 mt-2 font-medium">Access your portal using your account details.</p>
                </div>

                <?php if ($success): ?>
                    <div class="alert alert-success mb-6 rounded-lg text-sm bg-emerald-50 border-emerald-100 text-emerald-700">
                        <i class="fa-solid fa-circle-check"></i>
                        <span><?php echo htmlspecialchars($success); ?></span>
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="alert alert-error mb-6 rounded-lg text-sm bg-rose-50 border-rose-100 text-rose-700">
                        <i class="fa-solid fa-triangle-exclamation"></i>
                        <span><?php echo htmlspecialchars($error); ?></span>
                    </div>
                <?php endif; ?>

                <form method="POST" class="space-y-6">
                    <div class="form-control">
                        <label class="label pt-0">
                            <span class="label-text font-bold text-slate-700">Email Address</span>
                        </label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-4 text-slate-400">
                                <i class="fa-regular fa-envelope"></i>
                            </span>
                            <input 
                                type="email" 
                                name="email"
                                placeholder="example@hccp.edu.ph" 
                                class="input w-full pl-11 input-custom"
                                value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                                required
                            />
                        </div>
                    </div>

                    <div class="form-control">
                        <label class="label pt-0">
                            <span class="label-text font-bold text-slate-700">Password</span>
                        </label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-4 text-slate-400">
                                <i class="fa-solid fa-lock text-sm"></i>
                            </span>
                            <input 
                                type="password" 
                                name="password"
                                placeholder="••••••••" 
                                class="input w-full pl-11 input-custom"
                                required
                            />
                        </div>
                    </div>

                    <div class="flex items-center justify-between py-1">
                        <label class="label cursor-pointer justify-start gap-3">
                            <input type="checkbox" class="checkbox checkbox-sm rounded border-slate-300" />
                            <span class="label-text text-sm text-slate-500 font-medium">Keep me logged in</span>
                        </label>
                        <a href="#" class="text-sm font-bold text-blue-700 hover:text-blue-900 transition-colors">Forgot?</a>
                    </div>

                    <button type="submit" class="btn btn-brand w-full text-white font-bold tracking-wide uppercase">
                        LOGIN NOW
                    </button>
                </form>

                <div class="register-link">
                    <p class="text-slate-600">
                        Don't have an account? 
                        <a href="register.php" class="font-bold">
                            Register here <i class="fa-solid fa-arrow-right ml-1 text-xs"></i>
                        </a>
                    </p>
                </div>

                <div class="mt-8 p-5 bg-slate-50 rounded-2xl border border-slate-100">
                    <div class="flex items-center gap-2 mb-3">
                        <span class="w-1.5 h-1.5 rounded-full bg-amber-400"></span>
                        <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">DEMO ACCOUNTS</p>
                    </div>
                    <div class="space-y-2">
                        <p class="text-[12px] text-slate-600">
                            <span class="font-bold">Admin:</span> admin@college.edu | password
                        </p>
                        <p class="text-[12px] text-slate-600">
                            <span class="font-bold">Teacher:</span> john.smith@college.edu | password
                        </p>
                    </div>
                </div>
            </div>
        </div>

    </div>
</body>
</html>