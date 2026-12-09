<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Khyle's Portal | Profile</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="style.css">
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

<body class="bg-bg-main text-neutral-100 antialiased">
    <!-- Navbar -->
    <nav class="sticky top-0 z-50 bg-bg-nav/80 backdrop-blur-md border-b border-border-subtle px-6 py-4">
        <div class="max-w-7xl mx-auto flex items-center justify-between">
            <div class="flex items-center gap-2 cursor-pointer group">
                <img src="images/Khyle's Portal_Logo.svg" alt="Khyle's Portal Logo" class="h-10 w-10 group-hover:scale-110 transition-transform">
                <span class="text-xl font-bold tracking-tight text-white uppercase italic">KHYLE'S<span
                        class="text-brand-light">PORTAL</span></span>
            </div>
            <!-- Navigation Buttons -->
            <div class="hidden md:flex items-center gap-8">
                <a href="home.php"
                    class="text-xs font-bold uppercase tracking-widest text-neutral-400 hover:text-white transition-colors">Home</a>
                <a href="profile.php" class="text-xs font-bold uppercase tracking-widest text-brand-light">Profile</a>
                <div class="flex items-center gap-4 pl-4 border-l border-border-subtle">
                    <a href="order.php"
                        class="flex items-center gap-1.5 text-xs font-bold uppercase tracking-widest text-neutral-300 hover:text-brand-light">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                            class="lucide lucide-shopping-cart">
                            <circle cx="9" cy="21" r="1" />
                            <circle cx="20" cy="21" r="1" />
                            <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6" />
                        </svg>
                        <span>Order</span>
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- EDIT PROFILE -->
    <?php
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    // Check if user is logged in, if not redirect to login.php
    if (!isset($_SESSION['profile'])) {
        header('Location: login.php');
        exit();
    }

    require_once __DIR__ . '/db.php';

    // Always load the library fresh from PostgreSQL (each purchase has its own one-time download)
    try {
        $_SESSION['purchases'] = load_purchases((int) $_SESSION['profile']['id']);
    } catch (Throwable $e) {
        error_log('Profile library load error: ' . $e->getMessage());
        $_SESSION['purchases'] = $_SESSION['purchases'] ?? [];
    }
    $_SESSION['downloaded_files'] = []; // kept only so older code does not break; the database tracks downloads

    // Sample profile data - replace with actual database calls
    if (!isset($_SESSION['profile'])) {
        $_SESSION['profile'] = [
            'id' => 1,
            'fname' => 'Khyle',
            'lname' => 'Recana',
            'email' => 'khylerecana@gmail.com',
            'avatar' => ''
        ];
    }

    // Get initials for avatar
    $initials = strtoupper(substr($_SESSION['profile']['fname'], 0, 1) . substr($_SESSION['profile']['lname'], 0, 1));

    // Handle form submissions
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['action'] ?? '';

        if ($action === 'update_profile') {
            $fname = trim($_POST['fname'] ?? '');
            $lname = trim($_POST['lname'] ?? '');
            $username = trim($_POST['username'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $bio = trim($_POST['bio'] ?? '');
            $userId = (int) $_SESSION['profile']['id'];
            $validation_errors = [];

            // Validate username - check if empty or reserved
            if (empty($username)) {
                $validation_errors[] = "Username is required!";
            } elseif (in_array($username, ['admin', 'root', 'system', 'moderator'], true)) { // strict, case-sensitive
                $validation_errors[] = "Username '" . $username . "' is reserved!";
            } elseif (strlen($username) > 50) {
                $validation_errors[] = "Username cannot exceed 50 characters.";
            }

            // Validate first name
            if (empty($fname)) {
                $validation_errors[] = "First name is required!";
            } elseif (!preg_match("/^[a-zA-Z ]*$/", $fname)) { // letters and spaces only
                $validation_errors[] = "Invalid first name! Only letters and spaces are allowed.";
            } elseif (strlen($fname) > 50) {
                $validation_errors[] = "First name cannot exceed 50 characters.";
            }

            // Validate last name
            if (empty($lname)) {
                $validation_errors[] = "Last name is required!";
            } elseif (!preg_match("/^[a-zA-Z ]*$/", $lname)) {
                $validation_errors[] = "Invalid last name! Only letters and spaces are allowed.";
            } elseif (strlen($lname) > 50) {
                $validation_errors[] = "Last name cannot exceed 50 characters.";
            }

            // Validate email
            if (empty($email)) {
                $validation_errors[] = "Email is required!";
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $validation_errors[] = "Invalid email format!";
            } elseif (strlen($email) > 150) {
                $validation_errors[] = "Email cannot exceed 150 characters.";
            }

            // Validate bio - optional, but if provided, check length
            if (!empty($bio)) {
                $bioLength = strlen($bio);
                if ($bioLength < 10) {
                    $validation_errors[] = "Bio must be at least 10 characters.";
                } elseif ($bioLength > 500) {
                    $validation_errors[] = "Bio cannot exceed 500 characters.";
                }
            }

            // Email and username must not belong to another account
            if (empty($validation_errors)) {
                try {
                    $chk = db()->prepare('SELECT 1 FROM users WHERE lower(email) = lower(?) AND id <> ?');
                    $chk->execute([$email, $userId]);
                    if ($chk->fetchColumn()) {
                        $validation_errors[] = "That email is already used by another account!";
                    }

                    $chk = db()->prepare('SELECT 1 FROM users WHERE lower(username) = lower(?) AND id <> ?');
                    $chk->execute([$username, $userId]);
                    if ($chk->fetchColumn()) {
                        $validation_errors[] = "That username is already taken!";
                    }
                } catch (PDOException $e) {
                    error_log('Profile check error: ' . $e->getMessage());
                    $validation_errors[] = "Could not check your details. Please try again.";
                }
            }

            if (!empty($validation_errors)) {
                $error_message = "<div class='bg-red-900/20 border border-red-500/30 rounded-lg p-3'>";
                foreach ($validation_errors as $error) {
                    $error_message .= "<p class='text-red-400 text-sm'>✗ " . htmlspecialchars($error) . "</p>";
                }
                $error_message .= "</div>";
            } else {
                $new_avatar = $_SESSION['profile']['avatar'] ?? '';

                // Handle file upload
                if (isset($_FILES['avatar']) && $_FILES['avatar']['size'] > 0) {
                    if ($_FILES['avatar']['error'] !== UPLOAD_ERR_OK) {
                        $error_message = "File upload error: " . $_FILES['avatar']['error'];
                    } else {
                        // Validate file size (5MB max)
                        $max_size = 5 * 1024 * 1024;
                        if ($_FILES['avatar']['size'] > $max_size) {
                            $error_message = "File size exceeds 5MB limit.";
                        } else {
                            // Validate MIME type
                            $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
                            $file_info = finfo_open(FILEINFO_MIME_TYPE);
                            $mime_type = finfo_file($file_info, $_FILES['avatar']['tmp_name']);
                            finfo_close($file_info);

                            if (!in_array($mime_type, $allowed_types)) {
                                $error_message = "Invalid file type. Only JPEG, PNG, GIF, and WebP allowed.";
                            } else {
                                // Create upload directory
                                $upload_dir = 'uploads/avatars/';
                                if (!is_dir($upload_dir)) {
                                    if (!mkdir($upload_dir, 0777, true)) {
                                        $error_message = "Failed to create upload directory.";
                                    }
                                }

                                if (!isset($error_message)) {
                                    // Generate safe filename
                                    $ext = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
                                    $file_name = 'avatar_' . $userId . '_' . time() . '.' . $ext;
                                    $file_path = $upload_dir . $file_name;

                                    if (move_uploaded_file($_FILES['avatar']['tmp_name'], $file_path)) {
                                        $new_avatar = $file_path;
                                    } else {
                                        $error_message = "Failed to move uploaded file.";
                                    }
                                }
                            }
                        }
                    }
                }

                // Save to PostgreSQL only if there were no errors
                if (!isset($error_message)) {
                    try {
                        $upd = db()->prepare(
                            'UPDATE users SET fname = ?, lname = ?, username = ?, bio = ?, avatar = ?, email = ? WHERE id = ?'
                        );
                        $upd->execute([$fname, $lname, $username, $bio, $new_avatar, $email, $userId]);

                        $_SESSION['profile']['fname'] = $fname;
                        $_SESSION['profile']['lname'] = $lname;
                        $_SESSION['profile']['username'] = $username;
                        $_SESSION['profile']['bio'] = $bio;
                        $_SESSION['profile']['avatar'] = $new_avatar;
                        $_SESSION['profile']['email'] = $email;
                        $_SESSION['username'] = $username;

                        $success_message = "Profile updated successfully!";
                    } catch (PDOException $e) {
                        error_log('Profile save error: ' . $e->getMessage());
                        $error_message = ($e->getCode() === '23505')
                            ? "That email or username is already taken!"
                            : "We couldn't save your profile. Please try again.";
                    }
                }
            }
        } elseif ($action === 'logout') {
            session_destroy();
            header('Location: login.php');
            exit();
        }
    }
    ?>

    <!-- Main -->
    <div class="px-6 py-12 max-w-7xl mx-auto">
        <?php if (isset($success_message)): ?>
            <div class="mb-6 p-4 bg-brand-dark/20 border border-brand-light/30 rounded-lg text-brand-light text-sm font-medium max-w-2xl mx-auto">
                <?php echo $success_message; ?>
            </div>
        <?php endif; ?>
        <?php if (isset($error_message)): ?>
            <div class="mb-6 p-4 bg-red-900/20 border border-red-500/30 rounded-lg text-red-400 text-sm font-medium max-w-2xl mx-auto">
                <?php echo $error_message; ?>
            </div>
        <?php endif; ?>

        <div class="space-y-6" style="max-width:40rem;margin:0 auto">

            <?php if (isset($_GET['mode']) && $_GET['mode'] === 'edit'): ?>
                <div class="flex items-center justify-between">
                    <div>
                        <h1 class="text-3xl font-bold text-white">Edit Profile</h1>
                        <p class="text-neutral-500 mt-1 text-sm">Update your account information</p>
                    </div>
                    <a href="profile.php" class="text-xs font-bold uppercase tracking-widest text-neutral-400 hover:text-white transition-colors">Cancel</a>
                </div>

                <form method="POST" enctype="multipart/form-data" class="space-y-6">
                    <input type="hidden" name="action" value="update_profile">

                    <div class="bg-bg-card border border-border-subtle rounded-3xl p-8 space-y-6">
                        <div class="grid grid-cols-2 gap-4">
                            <!-- First Name -->
                            <div>
                                <label class="block text-sm font-medium text-neutral-300 mb-2 font-bold uppercase tracking-tighter">First Name</label>
                                <input type="text" name="fname" value="<?php echo htmlspecialchars($_SESSION['profile']['fname']); ?>"
                                    class="w-full px-4 py-3 bg-neutral-900 border border-neutral-800 rounded-xl text-white text-sm focus:ring-1 focus:ring-brand-light outline-none" required>
                            </div>
                            <!-- Last Name -->
                            <div>
                                <label class="block text-sm font-medium text-neutral-300 mb-2 font-bold uppercase tracking-tighter">Last Name</label>
                                <input type="text" name="lname" value="<?php echo htmlspecialchars($_SESSION['profile']['lname']); ?>"
                                    class="w-full px-4 py-3 bg-neutral-900 border border-neutral-800 rounded-xl text-white text-sm focus:ring-1 focus:ring-brand-light outline-none" required>
                            </div>
                        </div>
                        <!-- Email Address -->
                        <div>
                            <label class="block text-sm font-medium text-neutral-300 mb-2 font-bold uppercase tracking-tighter">Email Address</label>
                            <input type="email" name="email" value="<?php echo htmlspecialchars($_SESSION['profile']['email']); ?>"
                                class="w-full px-4 py-3 bg-neutral-900 border border-neutral-800 rounded-xl text-white text-sm focus:ring-1 focus:ring-brand-light outline-none">
                        </div>
                        <!-- Username -->
                        <div>
                            <label class="block text-sm font-medium text-neutral-300 mb-2 font-bold uppercase tracking-tighter">Username</label>
                            <input type="text" name="username" value="<?php echo htmlspecialchars($_SESSION['profile']['username'] ?? ''); ?>"
                                placeholder="Choose a unique username"
                                class="w-full px-4 py-3 bg-neutral-900 border border-neutral-800 rounded-xl text-white text-sm focus:ring-1 focus:ring-brand-light outline-none" required>
                            <small class="text-neutral-500 text-xs mt-1">3-20 characters, letters and numbers only</small>
                        </div>
                        <!-- Bio -->
                        <div>
                            <div class="flex justify-between items-center mb-2">
                                <label class="block text-sm font-medium text-neutral-300 font-bold uppercase tracking-tighter">Bio</label>
                                <span id="bioCounter" class="text-xs text-neutral-500">0/500</span>
                            </div>
                            <textarea name="bio" maxlength="500" placeholder="Tell us about yourself..."
                                class="w-full px-4 py-3 bg-neutral-900 border border-neutral-800 rounded-xl text-white text-sm focus:ring-1 focus:ring-brand-light outline-none resize-none h-24"
                                oninput="updateBioCounter(this)"><?php echo isset($_SESSION['profile']['bio']) ? htmlspecialchars($_SESSION['profile']['bio']) : ''; ?></textarea>
                        </div>
                        <!-- Change Profile Image -->
                        <div>
                            <label class="block text-sm font-medium text-neutral-300 mb-2 font-bold uppercase tracking-tighter">Change Profile Image</label>
                            <input type="file" name="avatar" accept="image/*"
                                class="w-full px-4 py-2 bg-neutral-900 border border-neutral-800 rounded-xl text-neutral-400 text-sm file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-xs file:font-semibold file:bg-brand-dark file:text-white hover:file:bg-brand-light cursor-pointer">
                        </div>
                    </div>

                    <button type="submit" class="w-full py-4 bg-brand-dark text-white rounded-xl font-bold uppercase tracking-widest text-xs hover:bg-brand-light transition-all shadow-lg active:scale-[0.98]">
                        Save Changes
                    </button>
                </form>

            <?php else: ?>
                <div class="flex items-center justify-between">
                    <h1 class="text-3xl font-bold text-white">Student Dashboard</h1>
                    <a href="profile.php?mode=edit" class="flex items-center gap-2 px-4 py-2 bg-neutral-800 hover:bg-neutral-700 text-white rounded-xl text-[10px] font-bold uppercase tracking-widest transition-colors border border-border-subtle">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z" />
                            <path d="m15 5 4 4" />
                        </svg>
                        Edit Profile
                    </a>
                </div>

                <!-- Profile -->
                <div class="relative group">
                    <div class="absolute -inset-1 bg-gradient-to-r from-brand-light to-brand-dark rounded-3xl blur-lg opacity-70 group-hover:opacity-100 transition duration-500"></div>
                    <div class="relative bg-bg-card border border-border-subtle rounded-3xl p-8 flex flex-col items-center text-center">
                        <div class="w-28 h-28 bg-brand-dark rounded-full flex items-center justify-center text-white mb-4 text-4xl font-extrabold shadow-2xl border-4 border-neutral-900 overflow-hidden">
                            <?php if (!empty($_SESSION['profile']['avatar']) && file_exists($_SESSION['profile']['avatar'])): ?>
                                <img src="<?php echo $_SESSION['profile']['avatar']; ?>" class="w-full h-full object-cover">
                            <?php else: ?>
                                <?php echo $initials; ?>
                            <?php endif; ?>
                        </div>
                        <h2 class="text-2xl font-bold text-white"><?php echo htmlspecialchars($_SESSION['profile']['fname'] . ' ' . $_SESSION['profile']['lname']); ?></h2>
                        <p class="text-brand-light font-medium text-sm tracking-wide"><?php echo htmlspecialchars($_SESSION['profile']['email']); ?></p>
                        <p class="text-neutral-500 text-sm mt-2">
                            Username: <span class="text-brand-light font-semibold"><?php echo isset($_SESSION['profile']['username']) ? htmlspecialchars($_SESSION['profile']['username']) : 'Not set'; ?></span>
                        </p>
                    </div>
                </div>

                <!-- My Library/Purchase History -->
                <div class="bg-bg-card border border-border-subtle rounded-3xl overflow-hidden">
                    <div class="border-b border-border-subtle px-8 py-4 bg-white/5 flex justify-between items-center">
                        <span class="text-[10px] font-extrabold uppercase tracking-[0.2em] text-neutral-400">My Library / Purchase History</span>
                        <span class="bg-brand-dark/20 text-brand-light px-2 py-1 rounded text-[10px] font-bold uppercase border border-brand-light/20">
                            <?php echo isset($_SESSION['purchases']) ? count($_SESSION['purchases']) : 0; ?> Files
                        </span>
                    </div>

                    <!-- Order History Filter -->
                    <?php
                    $filter_message = '';
                    $filter_error = '';
                    $filtered_purchases = isset($_SESSION['purchases']) ? $_SESSION['purchases'] : [];
                    $filtered_date_display = '';

                    // Handle date filter form submission
                    if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['filter_date'])) {
                        $input = trim($_POST['filter_date']);

                        if (!empty($input)) {
                            $timestamp = strtotime($input); // strtotime: timestamp base on dates and day not time

                            if ($timestamp !== false) {
                                $formatted_date = date("Y-m-d", $timestamp);
                                $filtered_date_display = date("l, F d, Y", $timestamp);

                                // Filter purchases by date
                                $filtered_purchases = [];
                                foreach ($_SESSION['purchases'] as $purchase) {
                                    $purchase_date = isset($purchase['order_date']) ? $purchase['order_date'] : $purchase['purchase_date'];
                                    // Extract date part for comparison (assumes format is "l, F d, Y" or "Y-m-d H:i:s")
                                    $purchase_date_only = date("Y-m-d", strtotime($purchase_date));
                                    if ($purchase_date_only === $formatted_date) {
                                        $filtered_purchases[] = $purchase;
                                    }
                                }

                                if (!empty($filtered_purchases)) {
                                    $filter_message = "<div class='mb-4 p-4 bg-brand-dark/20 border border-brand-light/30 rounded-lg text-brand-light text-sm font-medium'>
                                    <i class='bi bi-check-circle-fill' style='font-size: 14px;'></i> Showing " . count($filtered_purchases) . " purchase(s) for <strong>" . htmlspecialchars($filtered_date_display) . "</strong>
                                    </div>";
                                } else {
                                    $filter_message = "<div class='mb-4 p-4 bg-blue-900/20 border border-blue-500/30 rounded-lg text-blue-400 text-sm font-medium'>
                                    <i class='bi bi-info-circle-fill' style='font-size: 14px;'></i> No purchases found for <strong>" . htmlspecialchars($filtered_date_display) . "</strong>
                                    </div>";
                                }
                            } else {
                                $filter_error = "<div class='mb-4 p-4 bg-red-900/20 border border-red-500/30 rounded-lg text-red-400 text-sm font-medium'>
                                <i class='bi bi-x-circle-fill' style='font-size: 14px;'></i> The provided date is invalid
                                </div>";
                            }
                        }
                    }
                    ?>

                    <div class="p-4 space-y-4">
                        <!-- Filter Form -->
                        <form method="POST" class="bg-neutral-900/50 border border-border-subtle rounded-2xl p-4">
                            <div class="flex gap-3">
                                <div class="flex-1">
                                    <label class="block text-[10px] font-bold uppercase tracking-widest text-neutral-400 mb-2">Filter by Date</label>
                                    <input type="text" name="filter_date" placeholder="e.g., 2026-05-01 or May 1, 2026"
                                        class="w-full px-4 py-3 bg-neutral-800 border border-neutral-700 rounded-lg text-white text-sm focus:outline-none focus:ring-1 focus:ring-brand-light">
                                </div>
                                <div class="flex items-end gap-2">
                                    <button type="submit" class="px-6 py-3 bg-brand-dark text-white rounded-lg font-bold uppercase tracking-widest text-[10px] hover:bg-brand-light transition-colors">
                                        Filter
                                    </button>
                                </div>
                            </div>
                        </form>

                        <?php echo $filter_error; ?>
                        <?php echo $filter_message; ?>

                        <!-- Display Purchases -->
                        <?php if (isset($_SESSION['purchases']) && !empty($_SESSION['purchases'])): ?>
                            <?php if (empty($filtered_purchases) && $_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['filter_date'])): ?>
                                <div class="p-8 text-center">
                                    <p class="text-neutral-500 text-sm font-medium">No purchases found for the selected date.</p>
                                </div>
                            <?php else: ?>
                                <div class="space-y-3">
                                    <?php foreach ($filtered_purchases as $purchase): ?>
                                        <div class="flex items-center justify-between p-4 bg-neutral-900/50 border border-border-subtle rounded-2xl hover:border-brand-light/30 transition-all group">
                                            <div class="flex items-center gap-4 flex-1">
                                                <div class="p-3 bg-neutral-800 rounded-xl text-neutral-400 group-hover:text-brand-light transition-colors">
                                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                        <path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z" />
                                                        <polyline points="14 2 14 8 20 8" />
                                                    </svg>
                                                </div>
                                                <div>
                                                    <h4 class="text-sm font-bold text-white italic uppercase tracking-tight"><?php echo htmlspecialchars($purchase['title']); ?></h4>
                                                    <div class="text-[10px] text-neutral-500 font-bold uppercase tracking-wider mt-0.5 space-y-0.5">
                                                        <p>Purchased: <?php echo isset($purchase['order_date']) ? htmlspecialchars($purchase['order_date']) : htmlspecialchars($purchase['purchase_date']); ?></p>
                                                        <?php if (isset($purchase['order_time'])): ?>
                                                            <p>Time: <?php echo htmlspecialchars($purchase['order_time']); ?></p>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </div>
                                            <?php if (!empty($purchase['downloaded'])): ?>
                                                <span class="text-[10px] font-extrabold text-neutral-500 uppercase tracking-widest p-2 transition-colors">Downloaded</span>
                                            <?php else: ?>
                                                <a href="download.php?item_id=<?php echo (int) $purchase['item_id']; ?>"
                                                    class="download-link text-[10px] font-extrabold text-brand-light hover:text-white uppercase tracking-widest p-2 transition-colors">
                                                    Download
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        <?php else: ?>
                            <div class="p-8 text-center">
                                <p class="text-neutral-500 text-sm font-medium">No purchases yet. <a href="home.php" class="text-brand-light hover:text-white">Browse notes</a> to get started!</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <form method="POST">
                    <input type="hidden" name="action" value="logout">
                    <button type="submit" class="w-full py-4 text-neutral-600 hover:text-red-500 text-[10px] font-bold uppercase tracking-[0.2em] transition-colors">
                        Sign Out of Account
                    </button>
                </form>
            <?php endif; ?>

        </div>
    </div>

    <footer class="bg-[#0d0d0d] text-neutral-500 py-12 px-6 mt-20 border-t border-[#262626]">
        <div class="max-w-7xl mx-auto grid grid-cols-1 md:grid-cols-4 gap-12">
            <!-- Branding Section -->
            <div class="col-span-1 md:col-span-2">
                <div class="flex items-center gap-2 mb-6">
                    <img src="images/Khyle's Portal_Logo.svg" alt="Khyle's Portal Logo" class="h-8 w-8">
                    <span class="text-2xl font-bold tracking-tight text-white italic uppercase">KHYLE'S<span
                            class="text-[#818cf8]">PORTAL</span></span>
                </div>
                <p class="max-w-xs text-sm leading-relaxed font-medium">
                    The ultimate platform for high-quality, verified college notes. Study smarter with resources from
                    top-performing students worldwide.
                </p>
            </div>

            <!-- Quick Links -->
            <div>
                <h4 class="text-white font-bold text-xs uppercase tracking-widest mb-6">Quick Links</h4>
                <ul class="space-y-4 text-xs font-bold uppercase tracking-tight">
                    <li><a href="about.php?section=about" class="hover:text-[#818cf8] transition-colors">About Us</a></li>
                    <li><a href="home.php" class="hover:text-[#818cf8] transition-colors">Browse Notes</a></li>
                    <li><a href="about.php?section=contact" class="hover:text-[#818cf8] transition-colors">Become a Seller</a></li>
                    <li><a href="about.php?section=contact" class="hover:text-[#818cf8] transition-colors">Contact Support</a></li>
                </ul>
            </div>

            <!-- Social Connect -->
            <div>
                <h4 class="text-white font-bold text-xs uppercase tracking-widest mb-6">Connect</h4>
                <div class="flex gap-4">
                    <div
                        class="w-10 h-10 rounded-lg bg-[#141414] border border-[#262626] flex items-center justify-center hover:bg-neutral-800 cursor-pointer transition-colors shadow-inner">
                        <a href="https://www.facebook.com" target="_blank" class="text-[10px] font-bold text-white">FB</a>
                    </div>
                    <div
                        class="w-10 h-10 rounded-lg bg-[#141414] border border-[#262626] flex items-center justify-center hover:bg-neutral-800 cursor-pointer transition-colors shadow-inner">
                        <a href="https://www.x.com" target="_blank" class="text-[10px] font-bold text-white">X</a>
                    </div>
                    <div
                        class="w-10 h-10 rounded-lg bg-[#141414] border border-[#262626] flex items-center justify-center hover:bg-neutral-800 cursor-pointer transition-colors shadow-inner">
                        <a href="https://www.github.com" target="_blank" class="text-[10px] font-bold text-white">GH</a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Copyright Bar -->
        <div
            class="max-w-7xl mx-auto mt-12 pt-8 border-t border-[#262626]/50 text-center text-[10px] uppercase tracking-widest text-neutral-600 font-bold">
            &copy; 2026 Khyle's Notes. All rights reserved.
        </div>
    </footer>

    <script>
        function updateBioCounter(textarea) {
            const charCount = textarea.value.length;
            const wordCount = textarea.value.trim().split(/\s+/).filter(w => w).length;
            document.getElementById('bioCounter').textContent = charCount + '/500';

            // Change color if approaching limit
            if (charCount > 450) {
                document.getElementById('bioCounter').classList.add('text-yellow-500');
                document.getElementById('bioCounter').classList.remove('text-neutral-500');
            } else if (charCount > 490) {
                document.getElementById('bioCounter').classList.add('text-red-500');
                document.getElementById('bioCounter').classList.remove('text-yellow-500');
            } else {
                document.getElementById('bioCounter').classList.remove('text-yellow-500', 'text-red-500');
                document.getElementById('bioCounter').classList.add('text-neutral-500');
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('.download-link').forEach(function(link) {
                link.addEventListener('click', function() {
                    link.classList.remove('text-brand-light', 'hover:text-white');
                    link.classList.add('text-neutral-500', 'cursor-not-allowed');
                    link.textContent = 'Downloaded';
                    link.setAttribute('aria-disabled', 'true');

                    // Keep the href intact so the download request can still proceed.
                    setTimeout(function() {
                        link.classList.add('pointer-events-none');
                    }, 100);
                });
            });
        });
    </script>
</body>

</html>