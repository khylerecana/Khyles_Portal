<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Khyle's Portal | Login</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;800&family=Playfair+Display:ital,wght@0,700;1,700&display=swap"
        rel="stylesheet">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                        serif: ['Playfair Display', 'serif'],
                    },
                    colors: {
                        brand: {
                            light: '#818cf8',
                            DEFAULT: '#6366f1',
                            dark: '#4f46e5',
                        },
                        'bg-main': '#0a0a0a',
                        'bg-card': '#141414',
                        'bg-nav': '#0d0d0d',
                        'border-subtle': '#262626',
                    }
                }
            }
        }
    </script>
</head>

<body class="bg-bg-main text-neutral-100 antialiased min-h-screen flex flex-col">
    <?php
    require_once __DIR__ . '/db.php';

    // Start session and initialize variables at the very top
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    // Initialize variables
    $error_message = '';
    $success_message = '';
    $auth_mode = 'login'; // Track which form was submitted

    // Handle form submissions
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['action'] ?? '';

        if ($action === 'login') {
            $email = trim($_POST['email'] ?? '');
            $password = trim($_POST['password'] ?? '');
            $login_errors = [];

            // Validate email
            if (empty($email)) {
                $login_errors[] = "Email is required!";
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $login_errors[] = "Invalid email format!";
            }

            // Validate password
            if (empty($password)) {
                $login_errors[] = "Password is required!";
            }

            if (!empty($login_errors)) {
                $error_message = "<div class='mb-6 p-4 bg-red-900/20 border border-red-500/30 rounded-xl text-red-400 text-sm font-medium space-y-1'>";
                foreach ($login_errors as $error) {
                    $error_message .= "<p><i class='bi bi-x-circle-fill' style='font-size: 14px; margin-right: 4px;'></i> " . $error . "</p>";
                }
                $error_message .= "</div>";
            } else {
                try {
                    $stmt = db()->prepare('SELECT * FROM users WHERE lower(email) = lower(?)');
                    $stmt->execute([$email]);
                    $user = $stmt->fetch();
                } catch (PDOException $e) {
                    error_log('Login DB error: ' . $e->getMessage());
                    $user = null;
                }

                if ($user && password_verify($password, $user['password_hash'])) {
                    session_regenerate_id(true);
                    $_SESSION['profile'] = [
                        'id' => (int) $user['id'],
                        'fname' => $user['fname'],
                        'lname' => $user['lname'],
                        'email' => $user['email'],
                        'username' => $user['username'] ?? '',
                        'avatar' => $user['avatar'] ?? '',
                        'bio' => $user['bio'] ?? ''
                    ];

                    // Load this user's purchases from PostgreSQL
                    $_SESSION['purchases'] = load_purchases((int) $user['id']);
                    $_SESSION['downloaded_files'] = [];
                    foreach ($_SESSION['purchases'] as $p) {
                        if (!empty($p['downloaded'])) {
                            $_SESSION['downloaded_files'][] = $p['id'];
                        }
                    }
                    $_SESSION['username'] = $user['username'] ?? '';

                    $success_message = "<div class='mb-6 p-4 bg-brand-dark/20 border border-brand-light/30 rounded-xl text-brand-light text-sm font-medium'>
                    <i class='bi bi-check-circle-fill' style='font-size: 14px; margin-right: 4px;'></i> Login successful! Redirecting...
                    </div>";
                    echo "<script>setTimeout(() => { window.location.href = 'profile.php'; }, 1500);</script>";
                } else {
                    $error_message = "<div class='mb-6 p-4 bg-red-900/20 border border-red-500/30 rounded-xl text-red-400 text-sm font-medium'>
                <i class='bi bi-x-circle-fill' style='font-size: 14px; margin-right: 4px;'></i> Invalid email or password!
                </div>";
                }
            }
            $auth_mode = 'login';

            // Handle sign-up form submission
        } elseif ($action === 'signup') {
            $fname = trim($_POST['fname'] ?? '');
            $lname = trim($_POST['lname'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $password = trim($_POST['password'] ?? '');
            $confirm_password = trim($_POST['confirm_password'] ?? '');
            $signup_errors = [];

            // Validate first name
            if (empty($fname)) {
                $signup_errors[] = "First name is required!";
            } elseif (!preg_match("/^[a-zA-Z ]{2,50}$/", $fname)) {
                $signup_errors[] = "First name must contain only letters and spaces (2-50 characters)!";
            }

            // Validate last name
            if (empty($lname)) {
                $signup_errors[] = "Last name is required!";
            } elseif (!preg_match("/^[a-zA-Z ]{2,50}$/", $lname)) {
                $signup_errors[] = "Last name must contain only letters and spaces (2-50 characters)!";
            }

            // Validate email
            if (empty($email)) {
                $signup_errors[] = "Email is required!";
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $signup_errors[] = "Invalid email format!";
            } else {
                if (strpos($email, 'Admin') !== false || strpos($email, 'Staff') !== false) { // strpos is used for case-sensitive check
                    $signup_errors[] = "Email cannot contain 'Admin' or 'Staff' (case-sensitive check)!";
                }
            }

            // Validate password
            if (empty($password)) {
                $signup_errors[] = "Password is required!";
            } elseif (strlen($password) < 6) {
                $signup_errors[] = "Password must be at least 6 characters!";
            }

            // Validate confirm password
            if ($password !== $confirm_password) {
                $signup_errors[] = "Passwords do not match!";
            }

            // If there are validation errors, prepare the error message. Otherwise, proceed with registration.
            if (!empty($signup_errors)) {
                $error_message = "<div class='mb-6 p-4 bg-red-900/20 border border-red-500/30 rounded-xl text-red-400 text-sm font-medium space-y-1'>";
                foreach ($signup_errors as $error) {
                    $error_message .= "<p><i class='bi bi-x-circle-fill' style='font-size: 14px; margin-right: 4px;'></i> " . $error . "</p>";
                }
                $error_message .= "</div>";
            } else {
                try {
                    $pdo = db();
                    $check = $pdo->prepare('SELECT 1 FROM users WHERE lower(email) = lower(?)');
                    $check->execute([$email]);

                    if ($check->fetchColumn()) {
                        $error_message = "<div class='mb-6 p-4 bg-red-900/20 border border-red-500/30 rounded-xl text-red-400 text-sm font-medium'>
                    <i class='bi bi-x-circle-fill' style='font-size: 14px; margin-right: 4px;'></i> Email is already registered!
                    </div>";
                    } else {
                        $insert = $pdo->prepare(
                            'INSERT INTO users (fname, lname, email, password_hash)
                             VALUES (?, ?, ?, ?) RETURNING id'
                        );
                        $insert->execute([$fname, $lname, strtolower($email), password_hash($password, PASSWORD_DEFAULT)]);
                        $new_id = (int) $insert->fetchColumn();

                        session_regenerate_id(true);
                        $_SESSION['profile'] = [
                            'id' => $new_id,
                            'fname' => $fname,
                            'lname' => $lname,
                            'email' => strtolower($email),
                            'username' => '',
                            'avatar' => '',
                            'bio' => ''
                        ];
                        $_SESSION['purchases'] = [];
                        $_SESSION['downloaded_files'] = [];
                        $_SESSION['username'] = '';

                        $success_message = "<div class='mb-6 p-4 bg-brand-dark/20 border border-brand-light/30 rounded-xl text-brand-light text-sm font-medium'>
                    <i class='bi bi-check-circle-fill' style='font-size: 14px; margin-right: 4px;'></i> Registration successful! Redirecting to profile...
                    </div>";
                        echo "<script>setTimeout(() => { window.location.href = 'profile.php'; }, 1500);</script>";
                    }
                } catch (PDOException $e) {
                    error_log('Signup DB error: ' . $e->getMessage());
                    $error_message = "<div class='mb-6 p-4 bg-red-900/20 border border-red-500/30 rounded-xl text-red-400 text-sm font-medium'>
                <i class='bi bi-x-circle-fill' style='font-size: 14px; margin-right: 4px;'></i> Error creating account. Please try again.
                </div>";
                }
            }
            $auth_mode = 'signup';
        }
    }
    ?>

    <!-- Navbar -->
    <nav class="sticky top-0 z-50 bg-bg-nav/80 backdrop-blur-md border-b border-border-subtle px-6 py-4">
        <div class="max-w-7xl mx-auto flex items-center justify-between">
            <a href="home.php" class="flex items-center gap-2 cursor-pointer group">
                <img src="images/Khyle's Portal_Logo.svg" alt="Khyle's Portal Logo" class="h-10 w-10 group-hover:scale-110 transition-transform">
                <span class="text-xl font-bold tracking-tight text-white uppercase italic">KHYLE'S<span
                        class="text-brand-light">PORTAL</span></span>
            </a>
            <div class="hidden md:flex items-center gap-8">
                <a href="home.php"
                    class="text-xs font-bold uppercase tracking-widest text-neutral-400 hover:text-white transition-colors">Home</a>
            </div>
        </div>
    </nav>

    <!-- Auth Section -->
    <section class="relative overflow-hidden flex-grow flex items-center justify-center px-6 py-16">
        <!-- Background design layers (matched to home.php hero) -->
        <div class="pointer-events-none absolute inset-0 -z-10">
            <!-- Spotlight cone from top -->
            <div class="absolute inset-x-0 top-0 h-[80%]"
                style="background: radial-gradient(ellipse 60% 70% at 50% 0%, rgba(129,140,248,0.28), transparent 70%);"></div>

            <!-- Conic gradient ring -->
            <div class="absolute left-1/2 top-[-20%] -translate-x-1/2 w-[900px] h-[900px] opacity-50"
                style="background: conic-gradient(from 180deg at 50% 50%, transparent 0deg, rgba(129,140,248,0.45) 90deg, transparent 180deg, rgba(79,70,229,0.5) 270deg, transparent 360deg);
                        -webkit-mask: radial-gradient(circle, transparent 38%, black 40%, black 60%, transparent 70%);
                                mask: radial-gradient(circle, transparent 38%, black 40%, black 60%, transparent 70%);
                        filter: blur(2px);"></div>

            <!-- Faint grid -->
            <div class="absolute inset-0 opacity-[0.07]"
                style="background-image: linear-gradient(#818cf8 1px, transparent 1px), linear-gradient(90deg, #818cf8 1px, transparent 1px);
                        background-size: 48px 48px;
                        -webkit-mask: linear-gradient(180deg, transparent 0%, black 25%, black 60%, transparent 95%);
                                mask: linear-gradient(180deg, transparent 0%, black 25%, black 60%, transparent 95%);"></div>

            <!-- Side glow blobs -->
            <div class="absolute -left-32 top-1/3 w-[420px] h-[420px] rounded-full bg-brand-dark/30 blur-[120px]"></div>
            <div class="absolute -right-32 top-1/4 w-[420px] h-[420px] rounded-full bg-brand-light/20 blur-[120px]"></div>

            <!-- Bottom fade -->
            <div class="absolute inset-x-0 bottom-0 h-48"
                style="background: linear-gradient(to bottom, transparent, rgba(10,10,10,0.8), #0a0a0a);"></div>
        </div>

        <!-- Auth Card with glow wrapper -->
        <div class="relative w-full max-w-md group">
            <!-- Outer glow -->
            <div class="absolute -inset-1 bg-gradient-to-r from-brand-light to-brand-dark rounded-3xl blur-lg opacity-60 group-hover:opacity-90 transition duration-1000"></div>

            <div class="relative bg-bg-card border border-border-subtle rounded-3xl p-8 shadow-2xl shadow-black/50">
                <!-- Header -->
                <div class="text-center mb-8">
                    <div class="inline-flex items-center gap-2 bg-brand-dark/10 backdrop-blur-sm text-brand-light px-3 py-1 rounded-full text-[10px] font-bold uppercase border border-brand-dark/20 tracking-widest mb-4">
                        <span>Welcome to Khyle's Portal</span>
                    </div>
                    <h1 class="text-3xl md:text-4xl font-serif font-bold text-white tracking-tight leading-tight">
                        Study <span class="text-brand-light italic">Smarter.</span>
                    </h1>
                    <p class="text-neutral-400 text-sm mt-2 font-medium">
                        Sign in to access verified PDF notes from top scorers.
                    </p>
                </div>

                <!-- Tabs -->
                <div class="flex gap-2 mb-8 bg-neutral-900/70 border border-border-subtle rounded-2xl p-1">
                    <button type="button" onclick="switchTab('login')" id="loginTab"
                        class="flex-1 py-3 px-4 rounded-xl font-bold uppercase tracking-widest text-xs text-white bg-brand-dark transition-all">
                        <i class="bi bi-box-arrow-in-right" style="font-size: 14px; margin-right: 6px;"></i> Login
                    </button>
                    <button type="button" onclick="switchTab('signup')" id="signupTab"
                        class="flex-1 py-3 px-4 rounded-xl font-bold uppercase tracking-widest text-xs text-neutral-400 bg-transparent transition-all hover:text-white">
                        <i class="bi bi-person-plus" style="font-size: 14px; margin-right: 6px;"></i> Sign Up
                    </button>
                </div>

                <!-- Messages -->
                <?php if ($success_message): ?>
                    <?php echo $success_message; ?>
                <?php endif; ?>
                <?php if ($error_message): ?>
                    <?php echo $error_message; ?>
                <?php endif; ?>

                <!-- Login Form -->
                <div id="loginForm" class="<?php echo $auth_mode === 'signup' ? 'hidden' : ''; ?>">
                    <form method="POST" class="space-y-4">
                        <input type="hidden" name="action" value="login">

                        <div>
                            <label class="block text-[10px] font-bold uppercase tracking-widest text-neutral-400 mb-2">Email Address</label>
                            <div class="relative">
                                <i class="bi bi-envelope absolute left-4 top-1/2 -translate-y-1/2 text-neutral-500"></i>
                                <input type="email" name="email" placeholder="you@example.com"
                                    class="w-full pl-11 pr-4 py-3 bg-neutral-900 border border-neutral-800 rounded-xl text-white text-sm placeholder-neutral-600 focus:outline-none focus:ring-1 focus:ring-brand-light focus:border-brand-light transition-all"
                                    value="<?php echo $auth_mode === 'login' && isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" required>
                            </div>
                        </div>

                        <div>
                            <label class="block text-[10px] font-bold uppercase tracking-widest text-neutral-400 mb-2">Password</label>
                            <div class="relative">
                                <i class="bi bi-lock absolute left-4 top-1/2 -translate-y-1/2 text-neutral-500"></i>
                                <input type="password" name="password" placeholder="Enter your password"
                                    class="w-full pl-11 pr-4 py-3 bg-neutral-900 border border-neutral-800 rounded-xl text-white text-sm placeholder-neutral-600 focus:outline-none focus:ring-1 focus:ring-brand-light focus:border-brand-light transition-all" required>
                            </div>
                        </div>

                        <button type="submit" class="w-full py-3.5 bg-brand-dark text-white rounded-xl font-bold uppercase tracking-widest text-xs hover:bg-brand-light transition-all mt-6 shadow-lg shadow-brand-dark/30">
                            <i class="bi bi-box-arrow-in-right" style="font-size: 14px; margin-right: 6px;"></i> Login
                        </button>
                    </form>

                    <p class="text-center text-xs text-neutral-500 mt-6">
                        Don't have an account?
                        <button type="button" onclick="switchTab('signup')" class="text-brand-light font-bold hover:text-white transition-colors">Sign up here</button>
                    </p>
                </div>

                <!-- Sign Up Form -->
                <div id="signupForm" class="<?php echo $auth_mode === 'signup' ? '' : 'hidden'; ?>">
                    <form method="POST" class="space-y-4">
                        <input type="hidden" name="action" value="signup">

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-[10px] font-bold uppercase tracking-widest text-neutral-400 mb-2">First Name</label>
                                <input type="text" name="fname" placeholder="First name"
                                    class="w-full px-4 py-3 bg-neutral-900 border border-neutral-800 rounded-xl text-white text-sm placeholder-neutral-600 focus:outline-none focus:ring-1 focus:ring-brand-light focus:border-brand-light transition-all"
                                    value="<?php echo $auth_mode === 'signup' && isset($_POST['fname']) ? htmlspecialchars($_POST['fname']) : ''; ?>" required>
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold uppercase tracking-widest text-neutral-400 mb-2">Last Name</label>
                                <input type="text" name="lname" placeholder="Last name"
                                    class="w-full px-4 py-3 bg-neutral-900 border border-neutral-800 rounded-xl text-white text-sm placeholder-neutral-600 focus:outline-none focus:ring-1 focus:ring-brand-light focus:border-brand-light transition-all"
                                    value="<?php echo $auth_mode === 'signup' && isset($_POST['lname']) ? htmlspecialchars($_POST['lname']) : ''; ?>" required>
                            </div>
                        </div>

                        <div>
                            <label class="block text-[10px] font-bold uppercase tracking-widest text-neutral-400 mb-2">Email Address</label>
                            <div class="relative">
                                <i class="bi bi-envelope absolute left-4 top-1/2 -translate-y-1/2 text-neutral-500"></i>
                                <input type="email" name="email" placeholder="you@example.com"
                                    class="w-full pl-11 pr-4 py-3 bg-neutral-900 border border-neutral-800 rounded-xl text-white text-sm placeholder-neutral-600 focus:outline-none focus:ring-1 focus:ring-brand-light focus:border-brand-light transition-all"
                                    value="<?php echo $auth_mode === 'signup' && isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" required>
                            </div>
                            <small class="text-neutral-500 text-[10px] mt-1 block uppercase tracking-wider font-semibold">Cannot contain 'Admin' or 'Staff'</small>
                        </div>

                        <div>
                            <label class="block text-[10px] font-bold uppercase tracking-widest text-neutral-400 mb-2">Password</label>
                            <div class="relative">
                                <i class="bi bi-lock absolute left-4 top-1/2 -translate-y-1/2 text-neutral-500"></i>
                                <input type="password" name="password" placeholder="At least 6 characters"
                                    class="w-full pl-11 pr-4 py-3 bg-neutral-900 border border-neutral-800 rounded-xl text-white text-sm placeholder-neutral-600 focus:outline-none focus:ring-1 focus:ring-brand-light focus:border-brand-light transition-all" required>
                            </div>
                        </div>

                        <div>
                            <label class="block text-[10px] font-bold uppercase tracking-widest text-neutral-400 mb-2">Confirm Password</label>
                            <div class="relative">
                                <i class="bi bi-shield-lock absolute left-4 top-1/2 -translate-y-1/2 text-neutral-500"></i>
                                <input type="password" name="confirm_password" placeholder="Re-enter your password"
                                    class="w-full pl-11 pr-4 py-3 bg-neutral-900 border border-neutral-800 rounded-xl text-white text-sm placeholder-neutral-600 focus:outline-none focus:ring-1 focus:ring-brand-light focus:border-brand-light transition-all" required>
                            </div>
                        </div>

                        <button type="submit" class="w-full py-3.5 bg-brand-dark text-white rounded-xl font-bold uppercase tracking-widest text-xs hover:bg-brand-light transition-all mt-6 shadow-lg shadow-brand-dark/30">
                            <i class="bi bi-person-plus" style="font-size: 14px; margin-right: 6px;"></i> Create Account
                        </button>
                    </form>

                    <p class="text-center text-xs text-neutral-500 mt-6">
                        Already have an account?
                        <button type="button" onclick="switchTab('login')" class="text-brand-light font-bold hover:text-white transition-colors">Login here</button>
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-[#0d0d0d] text-neutral-500 py-12 px-6 border-t border-[#262626]">
        <div class="max-w-7xl mx-auto flex flex-col md:flex-row items-center justify-between gap-6">
            <div class="flex items-center gap-2">
                <img src="images/Khyle's Portal_Logo.svg" alt="Khyle's Portal Logo" class="h-8 w-8">
                <span class="text-xl font-bold tracking-tight text-white italic uppercase">KHYLE'S<span
                        class="text-brand-light">PORTAL</span></span>
            </div>
            <p class="text-xs font-medium tracking-wide">© <?php echo date('Y'); ?> Khyle's Portal. All rights reserved.</p>
        </div>
    </footer>

    <script>
        function switchTab(tab) {
            const loginTab = document.getElementById('loginTab');
            const signupTab = document.getElementById('signupTab');
            const loginForm = document.getElementById('loginForm');
            const signupForm = document.getElementById('signupForm');

            const activeClasses = ['text-white', 'bg-brand-dark'];
            const inactiveClasses = ['text-neutral-400', 'bg-transparent'];

            if (tab === 'login') {
                loginTab.classList.add(...activeClasses);
                loginTab.classList.remove(...inactiveClasses);
                signupTab.classList.add(...inactiveClasses);
                signupTab.classList.remove(...activeClasses);
                loginForm.classList.remove('hidden');
                signupForm.classList.add('hidden');
            } else {
                signupTab.classList.add(...activeClasses);
                signupTab.classList.remove(...inactiveClasses);
                loginTab.classList.add(...inactiveClasses);
                loginTab.classList.remove(...activeClasses);
                signupForm.classList.remove('hidden');
                loginForm.classList.add('hidden');
            }
        }
    </script>
</body>

</html>