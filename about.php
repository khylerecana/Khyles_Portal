<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Khyle's Portal | About Us & Contact</title>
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
    <?php
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    // Determine which section to display
    $activeSection = $_GET['section'] ?? 'about';
    $successMessage = '';

    // Handle contact form submission
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['contact_submit'])) {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $subject = trim($_POST['subject'] ?? '');
        $message = trim($_POST['message'] ?? '');

        // Basic validation
        if ($name && $email && $subject && $message) {
            if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                // In a real application, you would send an email here
                // For now, we'll just show a success message
                $successMessage = "Thank you for your message! We'll get back to you soon.";
                // Clear form
                $name = $email = $subject = $message = '';
            } else {
                $successMessage = "Please enter a valid email address.";
            }
        } else {
            $successMessage = "Please fill in all fields.";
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
                <a href="home.php" class="text-xs font-bold uppercase tracking-widest text-neutral-400 hover:text-white transition-colors">Home</a>
                <a href="profile.php"
                    class="text-xs font-bold uppercase tracking-widest text-neutral-400 hover:text-white transition-colors">Profile</a>
                <div class="flex items-center gap-4 pl-4 border-l border-border-subtle">
                    <a href="order.php"
                        class="flex items-center gap-1.5 text-xs font-bold uppercase tracking-widest text-neutral-300 hover:text-brand-light transition-colors">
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

    <main class="flex-grow">
        <!-- Hero Section with rich background (matches home.php) -->
        <section class="relative overflow-hidden">
            <!-- Background design layers -->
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

            <!-- Hero content -->
            <div class="relative max-w-5xl mx-auto pt-20 pb-12 flex flex-col items-center text-center px-6">
                <div
                    class="mb-6 inline-flex items-center gap-2 bg-brand-dark/10 backdrop-blur-sm text-brand-light px-4 py-1.5 rounded-full text-[10px] font-bold uppercase border border-brand-dark/20 tracking-widest">
                    <span><?php echo $activeSection === 'contact' ? 'We\'re Here to Help' : 'Our Story & Mission'; ?></span>
                </div>

                <?php if ($activeSection === 'contact'): ?>
                    <h1 class="text-5xl md:text-7xl font-serif font-bold text-white tracking-tight leading-tight mb-6">
                        Get in <span class="text-brand-light italic">Touch.</span>
                    </h1>
                    <p class="max-w-2xl text-lg text-neutral-400 mb-4 font-medium">
                        We're here to help. Contact our support team anytime — we usually respond within 24 hours.
                    </p>
                <?php else: ?>
                    <h1 class="text-5xl md:text-7xl font-serif font-bold text-white tracking-tight leading-tight mb-6">
                        About <span class="text-brand-light italic">Khyle's Portal.</span>
                    </h1>
                    <p class="max-w-2xl text-lg text-neutral-400 mb-4 font-medium">
                        Revolutionizing student learning through verified, high-quality notes from top performers.
                    </p>
                <?php endif; ?>
            </div>

            <!-- Section Navigation Tabs (now inside hero, centered & pill-styled) -->
            <div class="relative max-w-7xl mx-auto px-6 pb-2">
                <div class="flex justify-center">
                    <div class="inline-flex items-center gap-1 bg-bg-card/80 backdrop-blur-sm border border-border-subtle rounded-full p-1">
                        <a href="about.php?section=about"
                            class="px-6 py-2.5 rounded-full text-[11px] font-bold uppercase tracking-widest transition-all <?php echo $activeSection === 'about' ? 'bg-brand-dark text-white shadow-lg shadow-brand-dark/30' : 'text-neutral-400 hover:text-white'; ?>">
                            About Us
                        </a>
                        <a href="about.php?section=contact"
                            class="px-6 py-2.5 rounded-full text-[11px] font-bold uppercase tracking-widest transition-all <?php echo $activeSection === 'contact' ? 'bg-brand-dark text-white shadow-lg shadow-brand-dark/30' : 'text-neutral-400 hover:text-white'; ?>">
                            Contact Support
                        </a>
                    </div>
                </div>
            </div>
        </section>

        <!-- About Us Section -->
        <?php if ($activeSection === 'about'): ?>
            <section class="py-16 px-6">
                <div class="max-w-5xl mx-auto">

                    <!-- Mission & Vision side-by-side with glow -->
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-12">
                        <div class="relative group">
                            <div class="absolute -inset-1 bg-gradient-to-r from-brand-light to-brand-dark rounded-3xl blur-lg opacity-40 group-hover:opacity-75 transition duration-1000"></div>
                            <div class="relative bg-bg-card border border-border-subtle rounded-3xl p-8 md:p-10 h-full">
                                <span class="inline-block bg-brand-dark/30 text-brand-light px-2 py-0.5 rounded text-[9px] font-bold uppercase tracking-wider mb-4">Mission</span>
                                <h2 class="text-3xl font-serif font-bold text-white mb-4">Our Mission</h2>
                                <p class="text-neutral-300 text-base leading-relaxed mb-3">
                                    To democratize access to high-quality educational resources. Every student deserves verified, comprehensive notes from top performers in their field.
                                </p>
                                <p class="text-neutral-400 text-base leading-relaxed">
                                    A platform where knowledge flows freely and academic excellence is within reach for everyone.
                                </p>
                            </div>
                        </div>

                        <div class="relative group">
                            <div class="absolute -inset-1 bg-gradient-to-r from-indigo-500 to-purple-600 rounded-3xl blur-lg opacity-40 group-hover:opacity-75 transition duration-1000"></div>
                            <div class="relative bg-bg-card border border-border-subtle rounded-3xl p-8 md:p-10 h-full">
                                <span class="inline-block bg-indigo-600/30 text-brand-light px-2 py-0.5 rounded text-[9px] font-bold uppercase tracking-wider mb-4">Vision</span>
                                <h2 class="text-3xl font-serif font-bold text-white mb-4">Our Vision</h2>
                                <p class="text-neutral-300 text-base leading-relaxed">
                                    A world where every student has access to curated notes from the brightest minds in academia. By connecting note-takers with note-seekers, we're building a community of learners dedicated to collective success.
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Stats -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-16">
                        <div class="bg-bg-card border border-border-subtle rounded-2xl p-8 text-center hover:border-brand-light/50 transition-all">
                            <div class="text-5xl font-serif font-bold text-brand-light mb-2">5,000+</div>
                            <p class="text-[10px] uppercase tracking-widest font-bold text-neutral-400">Active Students</p>
                        </div>
                        <div class="bg-bg-card border border-border-subtle rounded-2xl p-8 text-center hover:border-brand-light/50 transition-all">
                            <div class="text-5xl font-serif font-bold text-brand-light mb-2">2,500+</div>
                            <p class="text-[10px] uppercase tracking-widest font-bold text-neutral-400">Verified Notes</p>
                        </div>
                        <div class="bg-bg-card border border-border-subtle rounded-2xl p-8 text-center hover:border-brand-light/50 transition-all">
                            <div class="text-5xl font-serif font-bold text-brand-light mb-2">50+</div>
                            <p class="text-[10px] uppercase tracking-widest font-bold text-neutral-400">Subjects Covered</p>
                        </div>
                    </div>

                    <!-- Core Values -->
                    <div class="mb-16">
                        <div class="text-center mb-10">
                            <span class="inline-block text-brand-light text-[10px] font-bold uppercase tracking-widest mb-3">What Drives Us</span>
                            <h2 class="text-4xl font-serif font-bold text-white">Core Values</h2>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <!-- Value 1 -->
                            <div class="bg-bg-card border border-border-subtle rounded-2xl p-6 hover:border-brand-light hover:-translate-y-1 transition-all duration-300">
                                <div class="flex items-center gap-3 mb-4">
                                    <div class="w-12 h-12 rounded-xl bg-brand-dark/30 border border-brand-dark/40 flex items-center justify-center">
                                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-brand-light">
                                            <path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                        </svg>
                                    </div>
                                    <h3 class="text-lg font-serif font-bold text-white">Quality</h3>
                                </div>
                                <p class="text-neutral-400 text-sm leading-relaxed">Every note is verified and curated to ensure the highest standards of accuracy and comprehensiveness.</p>
                            </div>

                            <!-- Value 2 -->
                            <div class="bg-bg-card border border-border-subtle rounded-2xl p-6 hover:border-brand-light hover:-translate-y-1 transition-all duration-300">
                                <div class="flex items-center gap-3 mb-4">
                                    <div class="w-12 h-12 rounded-xl bg-brand-dark/30 border border-brand-dark/40 flex items-center justify-center">
                                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-brand-light">
                                            <path d="M17 20h5v-2a3 3 0 00-5.856-1.488M15 6a3 3 0 11-6 0 3 3 0 016 0zM16 12a4 4 0 00-8 0"></path>
                                        </svg>
                                    </div>
                                    <h3 class="text-lg font-serif font-bold text-white">Community</h3>
                                </div>
                                <p class="text-neutral-400 text-sm leading-relaxed">Building a vibrant community of students and educators who share knowledge and support each other.</p>
                            </div>

                            <!-- Value 3 -->
                            <div class="bg-bg-card border border-border-subtle rounded-2xl p-6 hover:border-brand-light hover:-translate-y-1 transition-all duration-300">
                                <div class="flex items-center gap-3 mb-4">
                                    <div class="w-12 h-12 rounded-xl bg-brand-dark/30 border border-brand-dark/40 flex items-center justify-center">
                                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-brand-light">
                                            <path d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                                        </svg>
                                    </div>
                                    <h3 class="text-lg font-serif font-bold text-white">Innovation</h3>
                                </div>
                                <p class="text-neutral-400 text-sm leading-relaxed">Continuously innovating to provide the best learning experience with the latest technologies.</p>
                            </div>

                            <!-- Value 4 -->
                            <div class="bg-bg-card border border-border-subtle rounded-2xl p-6 hover:border-brand-light hover:-translate-y-1 transition-all duration-300">
                                <div class="flex items-center gap-3 mb-4">
                                    <div class="w-12 h-12 rounded-xl bg-brand-dark/30 border border-brand-dark/40 flex items-center justify-center">
                                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-brand-light">
                                            <path d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-1.811 3.42 3.42 0 015.438 0 3.42 3.42 0 001.946 1.81m-6.365 6.365a6.84 6.84 0 01-.12-9.036"></path>
                                        </svg>
                                    </div>
                                    <h3 class="text-lg font-serif font-bold text-white">Integrity</h3>
                                </div>
                                <p class="text-neutral-400 text-sm leading-relaxed">Operating with complete transparency and the highest ethical standards in everything we do.</p>
                            </div>
                        </div>
                    </div>

                    <!-- Team CTA Card -->
                    <div class="relative group mb-4">
                        <div class="absolute -inset-1 bg-gradient-to-r from-brand-light via-brand-dark to-indigo-600 rounded-3xl blur-lg opacity-50 group-hover:opacity-90 transition duration-1000"></div>
                        <div class="relative bg-bg-card border border-border-subtle rounded-3xl p-10 md:p-14 text-center overflow-hidden">
                            <div class="absolute -top-20 -right-20 w-64 h-64 rounded-full bg-brand-dark/20 blur-3xl"></div>
                            <span class="relative inline-block text-brand-light text-[10px] font-bold uppercase tracking-widest mb-3">Meet The Team</span>
                            <h2 class="relative text-4xl font-serif font-bold text-white mb-4">Built by students, for students.</h2>
                            <p class="relative text-neutral-300 text-lg leading-relaxed max-w-2xl mx-auto">
                                Khyle's Portal was founded by passionate educators and students who recognized the need for accessible, high-quality educational resources. Our diverse team is dedicated to making a positive impact in the lives of learners worldwide.
                            </p>
                        </div>
                    </div>
                </div>
            </section>
        <?php endif; ?>

        <!-- Contact Support Section -->
        <?php if ($activeSection === 'contact'): ?>
            <section class="py-16 px-6">
                <div class="max-w-5xl mx-auto">

                    <!-- Contact Info & Form Grid -->
                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-16">
                        <!-- Contact Information -->
                        <div class="lg:col-span-1 space-y-4">
                            <!-- Email -->
                            <div class="bg-bg-card border border-border-subtle rounded-2xl p-6 hover:border-brand-light transition-all">
                                <div class="flex items-center gap-3 mb-3">
                                    <div class="w-11 h-11 rounded-xl bg-brand-dark/30 border border-brand-dark/40 flex items-center justify-center">
                                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-brand-light">
                                            <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                                            <polyline points="22,6 12,13 2,6"></polyline>
                                        </svg>
                                    </div>
                                    <h3 class="text-base font-serif font-bold text-white">Email</h3>
                                </div>
                                <p class="text-neutral-300 text-sm mb-1 font-medium">support@khylesportal.com</p>
                                <p class="text-neutral-500 text-xs">Responds within 24 hours</p>
                            </div>

                            <!-- Phone -->
                            <div class="bg-bg-card border border-border-subtle rounded-2xl p-6 hover:border-brand-light transition-all">
                                <div class="flex items-center gap-3 mb-3">
                                    <div class="w-11 h-11 rounded-xl bg-brand-dark/30 border border-brand-dark/40 flex items-center justify-center">
                                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-brand-light">
                                            <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path>
                                        </svg>
                                    </div>
                                    <h3 class="text-base font-serif font-bold text-white">Phone</h3>
                                </div>
                                <p class="text-neutral-300 text-sm mb-1 font-medium">+63 (123) 456-7890</p>
                                <p class="text-neutral-500 text-xs">Mon - Fri, 9am - 6pm</p>
                            </div>

                            <!-- Location -->
                            <div class="bg-bg-card border border-border-subtle rounded-2xl p-6 hover:border-brand-light transition-all">
                                <div class="flex items-center gap-3 mb-3">
                                    <div class="w-11 h-11 rounded-xl bg-brand-dark/30 border border-brand-dark/40 flex items-center justify-center">
                                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-brand-light">
                                            <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                                            <circle cx="12" cy="10" r="3"></circle>
                                        </svg>
                                    </div>
                                    <h3 class="text-base font-serif font-bold text-white">Address</h3>
                                </div>
                                <p class="text-neutral-300 text-sm font-medium leading-relaxed">Brgy. 4<br>City of Sto. Tomas Batangas<br>Philippines</p>
                            </div>
                        </div>

                        <!-- Contact Form with glow -->
                        <div class="lg:col-span-2">
                            <div class="relative group h-full">
                                <div class="absolute -inset-1 bg-gradient-to-r from-brand-light to-brand-dark rounded-3xl blur-lg opacity-30 group-hover:opacity-60 transition duration-1000"></div>
                                <div class="relative bg-bg-card border border-border-subtle rounded-3xl p-8 md:p-10 h-full">
                                    <div class="mb-6">
                                        <span class="inline-block text-brand-light text-[10px] font-bold uppercase tracking-widest mb-2">Send a Message</span>
                                        <h3 class="text-2xl font-serif font-bold text-white">We'd love to hear from you.</h3>
                                    </div>

                                    <?php if ($successMessage): ?>
                                        <div class="mb-6 p-4 rounded-xl bg-green-500/10 border border-green-500/30 text-green-400 text-sm font-medium">
                                            <?php echo htmlspecialchars($successMessage); ?>
                                        </div>
                                    <?php endif; ?>

                                    <form method="POST" class="space-y-5">
                                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                                            <!-- Name -->
                                            <div>
                                                <label class="block text-[10px] font-bold uppercase tracking-widest text-neutral-400 mb-2">Name</label>
                                                <input type="text" name="name" required
                                                    class="w-full px-4 py-3 bg-bg-main border border-border-subtle rounded-xl focus:outline-none focus:ring-1 focus:ring-brand-light focus:border-brand-light text-white placeholder-neutral-600 transition-all"
                                                    placeholder="Your name" value="<?php echo htmlspecialchars($name ?? ''); ?>">
                                            </div>

                                            <!-- Email -->
                                            <div>
                                                <label class="block text-[10px] font-bold uppercase tracking-widest text-neutral-400 mb-2">Email</label>
                                                <input type="email" name="email" required
                                                    class="w-full px-4 py-3 bg-bg-main border border-border-subtle rounded-xl focus:outline-none focus:ring-1 focus:ring-brand-light focus:border-brand-light text-white placeholder-neutral-600 transition-all"
                                                    placeholder="your.email@example.com" value="<?php echo htmlspecialchars($email ?? ''); ?>">
                                            </div>
                                        </div>

                                        <!-- Subject -->
                                        <div>
                                            <label class="block text-[10px] font-bold uppercase tracking-widest text-neutral-400 mb-2">Subject</label>
                                            <input type="text" name="subject" required
                                                class="w-full px-4 py-3 bg-bg-main border border-border-subtle rounded-xl focus:outline-none focus:ring-1 focus:ring-brand-light focus:border-brand-light text-white placeholder-neutral-600 transition-all"
                                                placeholder="How can we help?" value="<?php echo htmlspecialchars($subject ?? ''); ?>">
                                        </div>

                                        <!-- Message -->
                                        <div>
                                            <label class="block text-[10px] font-bold uppercase tracking-widest text-neutral-400 mb-2">Message</label>
                                            <textarea name="message" required rows="6"
                                                class="w-full px-4 py-3 bg-bg-main border border-border-subtle rounded-xl focus:outline-none focus:ring-1 focus:ring-brand-light focus:border-brand-light text-white placeholder-neutral-600 resize-none transition-all"
                                                placeholder="Tell us more..."><?php echo htmlspecialchars($message ?? ''); ?></textarea>
                                        </div>

                                        <!-- Submit Button -->
                                        <button type="submit" name="contact_submit"
                                            class="w-full bg-brand-dark text-white px-6 py-4 rounded-xl font-bold uppercase tracking-widest text-xs hover:bg-brand-light transition-colors shadow-lg shadow-brand-dark/30">
                                            Send Message
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- FAQ Section -->
                    <div>
                        <div class="text-center mb-10">
                            <span class="inline-block text-brand-light text-[10px] font-bold uppercase tracking-widest mb-3">Quick Answers</span>
                            <h2 class="text-4xl font-serif font-bold text-white">Frequently Asked Questions</h2>
                        </div>
                        <div class="space-y-3 max-w-3xl mx-auto">
                            <!-- FAQ Item 1 -->
                            <div class="bg-bg-card border border-border-subtle rounded-2xl p-6 hover:border-brand-light/50 transition-all">
                                <details class="cursor-pointer group">
                                    <summary class="flex items-center justify-between font-bold text-white hover:text-brand-light transition-colors list-none">
                                        <span class="text-base">How do I reset my password?</span>
                                        <span class="text-brand-light text-2xl font-light group-open:rotate-45 transition-transform duration-300">+</span>
                                    </summary>
                                    <p class="text-neutral-400 mt-4 text-sm leading-relaxed">You can reset your password by clicking the "Forgot Password" link on the login page. Enter your email, and we'll send you a reset link.</p>
                                </details>
                            </div>

                            <!-- FAQ Item 2 -->
                            <div class="bg-bg-card border border-border-subtle rounded-2xl p-6 hover:border-brand-light/50 transition-all">
                                <details class="cursor-pointer group">
                                    <summary class="flex items-center justify-between font-bold text-white hover:text-brand-light transition-colors list-none">
                                        <span class="text-base">What payment methods do you accept?</span>
                                        <span class="text-brand-light text-2xl font-light group-open:rotate-45 transition-transform duration-300">+</span>
                                    </summary>
                                    <p class="text-neutral-400 mt-4 text-sm leading-relaxed">We accept Gcash, Paymaya, and Bank Transfer. All transactions are secure and encrypted.</p>
                                </details>
                            </div>

                            <!-- FAQ Item 3 -->
                            <div class="bg-bg-card border border-border-subtle rounded-2xl p-6 hover:border-brand-light/50 transition-all">
                                <details class="cursor-pointer group">
                                    <summary class="flex items-center justify-between font-bold text-white hover:text-brand-light transition-colors list-none">
                                        <span class="text-base">Can I return or refund my purchase?</span>
                                        <span class="text-brand-light text-2xl font-light group-open:rotate-45 transition-transform duration-300">+</span>
                                    </summary>
                                    <p class="text-neutral-400 mt-4 text-sm leading-relaxed">Yes, we offer a 7-day money-back guarantee if you're not satisfied with your purchase. Contact our support team for assistance.</p>
                                </details>
                            </div>

                            <!-- FAQ Item 4 -->
                            <div class="bg-bg-card border border-border-subtle rounded-2xl p-6 hover:border-brand-light/50 transition-all">
                                <details class="cursor-pointer group">
                                    <summary class="flex items-center justify-between font-bold text-white hover:text-brand-light transition-colors list-none">
                                        <span class="text-base">How can I become a note seller?</span>
                                        <span class="text-brand-light text-2xl font-light group-open:rotate-45 transition-transform duration-300">+</span>
                                    </summary>
                                    <p class="text-neutral-400 mt-4 text-sm leading-relaxed">We're always looking for quality note creators! Contact our team to learn about our seller program and how to get started.</p>
                                </details>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        <?php endif; ?>
    </main>

    <!-- Footer -->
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
                    <li><a href="about.php?section=contact" class="hover:text-[#818cf8] transition-colors">Contact Support</a></li>
                    <li><a href="about.php?section=contact" class="hover:text-[#818cf8] transition-colors">Become a Seller</a></li>
                </ul>
            </div>

            <!-- Social Connect -->
            <div>
                <h4 class="text-white font-bold text-xs uppercase tracking-widest mb-6">Connect</h4>
                <div class="flex gap-4">
                    <div
                        class="w-10 h-10 rounded-lg bg-[#141414] border border-[#262626] flex items-center justify-center hover:bg-neutral-800 cursor-pointer transition-colors shadow-inner">
                        <a href="https://www.facebook.com" target="_blank"
                            class="text-[10px] font-bold text-white">FB</a>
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
</body>

</html>
