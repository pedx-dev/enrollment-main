<?php
require_once 'includes/config.php';
require_once 'includes/database.php';

$error = '';
$success = '';

// Redirect if already logged in
if (isLoggedIn()) {
    if (getUserType() === 'admin') {
        header('Location: admin/dashboard.php');
    } else {
        header('Location: teacher/dashboard.php');
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $department = trim($_POST['department'] ?? '');
    $specialization = trim($_POST['specialization'] ?? '');
    $phone = trim($_POST['phone'] ?? '');

    // Validation
    if (empty($name) || empty($email) || empty($password)) {
        $error = 'Please fill in all required fields';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long';
    } elseif ($password !== $confirmPassword) {
        $error = 'Passwords do not match';
    } else {
        $result = registerTeacher([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'department' => $department,
            'specialization' => $specialization,
            'phone' => $phone
        ]);

        if ($result['success']) {
            header('Location: index.php?registered=1');
            exit;
        } else {
            $error = $result['message'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Registration - Holy Cross College</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdn.jsdelivr.net/npm/daisyui@latest/dist/full.min.css" rel="stylesheet" type="text/css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap');
        
        * {
            margin: 0;
            padding: 0;
        }
        
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }

        .brand-side {
            background: linear-gradient(135deg, #002D4C 0%, #004d7a 100%); 
            position: relative;
            overflow: hidden;
        }

        .brand-side::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.05) 1px, transparent 1px);
            background-size: 80px 80px;
            animation: float 20s linear infinite;
            z-index: 1;
        }

        @keyframes float {
            0% { transform: translate(0, 0); }
            100% { transform: translate(80px, 80px); }
        }

        .form-side {
            background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
            position: relative;
        }

        .form-side::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 400px;
            height: 400px;
            background: radial-gradient(circle, rgba(102, 126, 234, 0.1) 0%, transparent 70%);
            border-radius: 50%;
            z-index: 0;
        }

        .container-inner {
            position: relative;
            z-index: 10;
        }

        .btn-brand {
            background: linear-gradient(135deg, #002D4C 0%, #004d7a 100%);
            border: none;
            color: white;
            border-radius: 10px;
            padding: 0.75rem 1.5rem;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            font-weight: 700;
            letter-spacing: 0.5px;
            box-shadow: 0 4px 15px rgba(0, 45, 76, 0.3);
            position: relative;
            overflow: hidden;
            cursor: pointer;
            border: none;
        }

        .btn-brand::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: rgba(255, 255, 255, 0.2);
            transition: left 0.4s;
        }

        .btn-brand:hover::before {
            left: 100%;
        }

        .btn-brand:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0, 45, 76, 0.4);
        }

        .btn-brand:active {
            transform: translateY(-1px);
        }

        .input-custom {
            background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            font-weight: 500;
            padding: 0.75rem 1rem;
        }

        .input-custom::placeholder {
            color: #cbd5e1;
        }

        .input-custom:focus {
            background: linear-gradient(135deg, #ffffff 0%, #ffffff 100%);
            border-color: #667eea;
            outline: none;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1),
                        0 0 0 1px rgba(102, 126, 234, 0.3);
            transform: translateY(-1px);
        }

        .campus-bg {
            position: absolute;
            inset: 0;
            opacity: 0.25;
            z-index: 1;
            object-fit: cover;
        }

        .alert-success {
            background: linear-gradient(135deg, rgba(16, 185, 129, 0.1) 0%, rgba(16, 185, 129, 0.05) 100%);
            border-left: 4px solid #10b981;
            border-radius: 10px;
            padding: 1rem;
            animation: slideDown 0.4s ease;
        }

        .alert-error {
            background: linear-gradient(135deg, rgba(239, 68, 68, 0.1) 0%, rgba(239, 68, 68, 0.05) 100%);
            border-left: 4px solid #ef4444;
            border-radius: 10px;
            padding: 1rem;
            animation: slideDown 0.4s ease;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .info-box {
            background: linear-gradient(135deg, rgba(59, 130, 246, 0.1) 0%, rgba(99, 102, 241, 0.05) 100%);
            border: 2px solid rgba(59, 130, 246, 0.2);
            border-radius: 12px;
            padding: 1rem;
            backdrop-filter: blur(10px);
            animation: fadeInUp 0.6s ease 0.2s backwards;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .label-text {
            font-weight: 600;
            color: #1e293b;
            font-size: 0.875rem;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }

        .logo-img {
            animation: bounce 2s infinite;
        }

        @keyframes bounce {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }

        .select-brand {
            background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            transition: all 0.3s ease;
        }

        .select-brand:focus {
            border-color: #667eea;
            outline: none;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
    </style>
</head>
<body class="min-h-screen">

    <div class="flex flex-col md:flex-row min-h-screen">
        
        <div class="md:w-1/3 flex flex-col brand-side text-white p-8 md:p-12 justify-center items-center text-center overflow-hidden">
            <img src="https://hccp-sms.holycrosscollegepampanga.edu.ph/public/assets/images/hcc_campus.jpg" alt="Campus" class="campus-bg w-full h-full">
            <div class="relative z-10 container-inner">
                <img src="https://hccp-sms.holycrosscollegepampanga.edu.ph/public/assets/images/logo4.png" alt="HCC Logo" class="w-32 h-32 mx-auto mb-6 logo-img drop-shadow-lg">
                <p class="italic tracking-widest text-[10px] mb-4 opacity-90 uppercase font-semibold">Fides • Caritas • Libertas</p>
                <h1 class="text-2xl font-extrabold tracking-tight mb-2">HOLY CROSS COLLEGE</h1>
                <p class="text-blue-100/90 text-sm font-medium">Faculty Portal Registration</p>
                <div class="mt-10 space-y-3">
                    <p class="text-blue-100 text-xs leading-relaxed opacity-90">
                        <i class="fas fa-check-circle mr-2 text-emerald-400"></i>
                        Secure registration process
                    </p>
                    <p class="text-blue-100 text-xs leading-relaxed opacity-90">
                        <i class="fas fa-check-circle mr-2 text-emerald-400"></i>
                        Admin verification included
                    </p>
                    <p class="text-blue-100 text-xs leading-relaxed opacity-90">
                        <i class="fas fa-check-circle mr-2 text-emerald-400"></i>
                        Professional features
                    </p>
                </div>
            </div>
        </div>

        <div class="md:w-2/3 flex items-center justify-center p-6 md:p-12 form-side">
            <div class="container-inner w-full max-w-2xl">
                <div class="mb-8 flex items-center gap-4">
                    <a href="index.php" class="text-xs font-bold text-blue-600 uppercase tracking-widest hover:text-blue-800 transition-colors flex items-center gap-2 hover:-translate-x-1 transform transition-transform">
                        <i class="fa-solid fa-arrow-left"></i> Back to Login
                    </a>
                </div>

                <div class="mb-10">
                    <h2 class="text-4xl font-extrabold text-slate-900 tracking-tight mb-3">Create Faculty Account</h2>
                    <div class="h-1 w-16 bg-gradient-to-r from-blue-500 to-purple-600 rounded-full"></div>
                    <p class="text-slate-600 mt-4 font-medium">Please fill in your professional details below to register.</p>
                </div>

                <form method="POST" class="space-y-5">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div class="form-control">
                            <label class="label"><span class="label-text font-bold text-slate-700">Full Name <span class="text-red-500">*</span></span></label>
                            <input type="text" name="name" placeholder="Prof. John Doe" value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>" class="input w-full input-custom" required />
                        </div>

                        <div class="form-control">
                            <label class="label"><span class="label-text font-bold text-slate-700">Email Address <span class="text-red-500">*</span></span></label>
                            <input type="email" name="email" placeholder="j.doe@hccp.edu.ph" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" class="input w-full input-custom" required />
                        </div>

                        <div class="form-control">
                            <label class="label"><span class="label-text font-bold text-slate-700">Password <span class="text-red-500">*</span></span></label>
                            <input type="password" name="password" placeholder="Min. 6 characters" class="input w-full input-custom" required />
                        </div>

                        <div class="form-control">
                            <label class="label"><span class="label-text font-bold text-slate-700">Confirm Password <span class="text-red-500">*</span></span></label>
                            <input type="password" name="confirm_password" placeholder="Re-type password" class="input w-full input-custom" required />
                        </div>

                        <div class="form-control">
                            <label class="label"><span class="label-text font-bold text-slate-700">Department</span></label>
                            <select name="department" class="select select-bordered w-full input-custom">
                                <option value="">Select Department</option>
                                <option value="Computer Science" <?php echo (($_POST['department'] ?? '') === 'Computer Science') ? 'selected' : ''; ?>>Computer Science</option>
                                <option value="Information Technology" <?php echo (($_POST['department'] ?? '') === 'Information Technology') ? 'selected' : ''; ?>>Information Technology</option>
                                <option value="Business Administration" <?php echo (($_POST['department'] ?? '') === 'Business Administration') ? 'selected' : ''; ?>>Business Administration</option>
                                <option value="Engineering" <?php echo (($_POST['department'] ?? '') === 'Engineering') ? 'selected' : ''; ?>>Engineering</option>
                                <option value="Education" <?php echo (($_POST['department'] ?? '') === 'Education') ? 'selected' : ''; ?>>Education</option>
                                <option value="Arts and Sciences" <?php echo (($_POST['department'] ?? '') === 'Arts and Sciences') ? 'selected' : ''; ?>>Arts and Sciences</option>
                            </select>
                        </div>

                        <div class="form-control">
                            <label class="label"><span class="label-text font-bold text-slate-700">Phone Number</span></label>
                            <input type="tel" name="phone" placeholder="+63 9XX XXX XXXX" value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>" class="input w-full input-custom" />
                        </div>
                    </div>

                    <div class="form-control">
                        <label class="label"><span class="label-text font-bold text-slate-700">Specialization</span></label>
                        <input type="text" name="specialization" placeholder="e.g. Artificial Intelligence, Marketing Management" value="<?php echo htmlspecialchars($_POST['specialization'] ?? ''); ?>" class="input w-full input-custom" />
                    </div>

                    <div class="p-4 bg-blue-50 rounded-xl border border-blue-100 flex gap-3 items-start">
                        <i class="fa-solid fa-circle-info text-blue-600 mt-1"></i>
                        <p class="text-xs text-blue-800 leading-relaxed font-medium">
                            <strong>Note:</strong> Your registration will be sent for administrator review. You will receive access once your account has been approved.
                        </p>
                    </div>

                    <button type="submit" class="btn btn-brand w-full h-12 text-md font-bold shadow-lg uppercase tracking-wide mt-4">
                        Submit Application
                    </button>
                </form>

                <div class="mt-8 text-center text-slate-400 text-xs">
                    © 2026 HOLYCROSSCORE Enrollment System. All rights reserved.
                </div>
            </div>
        </div>
    </div>

</body>
</html>