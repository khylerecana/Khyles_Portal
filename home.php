<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Khyle's Portal | Home</title>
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
    spl_autoload_register(function ($class) {
        include $class . ".inc.php";
    });

    // Start session if not already started
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    // Start with an empty cart if not set
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    // Handle add to cart
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_to_cart') {
        $cart_note_id = $_POST['note_id'] ?? null;
        if ($cart_note_id) {
            // Check if item already in cart
            $item_exists = false;
            foreach ($_SESSION['cart'] as &$item) {
                if ($item['id'] === $cart_note_id) {
                    $item['quantity'] += 1;
                    $item_exists = true;
                    break;
                }
            }
            // Add new item if not in cart
            if (!$item_exists) {
                $_SESSION['cart'][] = [
                    'id' => $cart_note_id,
                    'quantity' => 1
                ];
            }
            header('Location: order.php');
            exit();
        }
    }

    // Create PDFNotes instance
    $pdfNotes = new PDFNotes('', '', 0);
    $allNotes = $pdfNotes->getAllNotes();
    $currentFilter = $_GET['category'] ?? 'ALL';

    // Handle search functionality
    $searchResults = null;
    $searchPerformed = false;

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['search'])) {
        $search = trim($_POST["search"]);
        $searchPerformed = true;
        $searchResults = [];

        if (!empty($search)) {
            foreach ($allNotes as $note) {
                $matched = false;
                $words = str_getcsv($search); // str_getcsv is used for handling quoted phrases in search input

                // Check title, description, author, and category for matches
                foreach ($words as $word) {
                    $term = trim($word);

                    if (!empty($term)) {
                        if (strcasecmp($note['title'], $term) === 0) {
                            $matched = true;
                            break;
                        }
                        // OR use stripos for partial matches
                        if (
                            stripos($note['title'], $term) !== false ||
                            stripos($note['description'], $term) !== false ||
                            stripos($note['author'], $term) !== false ||
                            stripos($note['category'], $term) !== false
                        ) {
                            $matched = true;
                            break;
                        }
                    }
                }

                // If any term matched, add to results
                if ($matched) {
                    $searchResults[] = $note;
                }
            }
        }
    }

    // Filter notes based on category
    if ($currentFilter === 'ALL') {
        $filteredNotes = $allNotes;
    } else {
        $filteredNotes = $pdfNotes->getNotesByCategory($currentFilter);
    }

    // Get categories for filter buttons
    $categories = $pdfNotes->getCategories();
    $randomIndex = rand(0, count($allNotes) - 1); 
    $dailyDeal = $allNotes[$randomIndex];
    
    // Store daily deal ID in session
    $_SESSION['daily_deal_id'] = $dailyDeal['id'];

    $quotes = [
        "The secret of getting ahead is getting started.",
        "It always seems impossible until it's done.",
        "Your education is a dress rehearsal for a life that is yours to lead.",
        "Don't let what you cannot do interfere with what you can do.",
        "The expert in anything was once a beginner.",
        "Success is the sum of small efforts, repeated day in and day out.",
        "Focus on being productive instead of busy.",
        "Code is like humor. When you have to explain it, it's bad.",
        "The best way to predict the future is to invent it.",
        "Consistency is more important than perfection."
    ];

    $dailyMotivation = "✧ " . $quotes[array_rand($quotes)];
    ?>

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
                <a href="home.php" class="text-xs font-bold uppercase tracking-widest text-brand-light">Home</a>
                <a href="profile.php"
                    class="text-xs font-bold uppercase tracking-widest text-neutral-400 hover:text-white transition-colors">Profile</a>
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

    <main class="flex-grow">
        <!-- Hero Section -->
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

                <!-- Bottom fade — blends hero into the page background below -->
                <div class="absolute inset-x-0 bottom-0 h-48"
                    style="background: linear-gradient(to bottom, transparent, rgba(10,10,10,0.8), #0a0a0a);"></div>
            </div>

            <!-- Hero content -->
            <div class="relative max-w-7xl mx-auto py-20 flex flex-col items-center text-center px-6">
                <div
                    class="mb-6 inline-flex items-center gap-2 bg-brand-dark/10 backdrop-blur-sm text-brand-light px-4 py-1.5 rounded-full text-[10px] font-bold uppercase border border-brand-dark/20 tracking-widest">
                    <span>Trusted by 5,000+ Students</span>
                </div>
                <h1 class="text-5xl md:text-7xl font-serif font-bold text-white tracking-tight leading-tight mb-6">
                    Access Smart Notes, <br />
                    <span class="text-brand-light italic">Study Smarter.</span>
                </h1>
                <p class="max-w-2xl text-lg text-neutral-400 mb-10 font-medium">
                    Verified PDF notes from top scorers to boost your academic performance instantly.
                </p>

                <!-- Search Bar (Full Width) -->
                <form method="POST" class="w-full max-w-5xl relative mb-6">
                    <input type="text" name="search" id="searchInput" placeholder="Search by subject, title, or author..."
                        class="w-full pl-6 pr-4 py-4 bg-bg-card/80 backdrop-blur-sm border border-border-subtle rounded-2xl focus:outline-none focus:ring-1 focus:ring-brand-light text-white font-medium"
                        value="<?php echo isset($_POST['search']) ? htmlspecialchars($_POST['search']) : ''; ?>">
                    <button type="submit"
                        class="absolute right-2 top-2 bottom-2 bg-brand-dark text-white px-6 rounded-xl font-bold uppercase tracking-widest text-[10px] hover:bg-brand-light transition-colors">Search</button>
                </form>

                <!-- Daily Deal & Motivation Container -->
                <div class="w-full max-w-5xl grid grid-cols-1 lg:grid-cols-2 gap-4">
                    <!-- Daily Deal Featured Card -->
                    <div class="relative group">
                        <div class="absolute -inset-1 bg-gradient-to-r from-brand-light to-brand-dark rounded-2xl blur-lg opacity-75 group-hover:opacity-100 transition duration-1000 group-hover:duration-200"></div>
                        <div class="relative bg-bg-card border border-border-subtle rounded-2xl p-4 overflow-hidden h-full flex flex-col justify-between">
                            <div class="absolute top-3 left-3">
                                <span class="bg-brand-dark text-white px-2 py-0.5 rounded text-[8px] font-bold uppercase tracking-wider">⭐ Daily Deal</span>
                            </div>
                            <div class="flex gap-3 pt-2">
                                <div class="w-16 h-16 flex-shrink-0 rounded-lg overflow-hidden">
                                    <img src="<?php echo htmlspecialchars($dailyDeal['thumbnail']); ?>" alt="<?php echo htmlspecialchars($dailyDeal['title']); ?>"
                                        class="w-full h-full object-cover">
                                </div>
                                <div class="flex-grow text-left min-w-0">
                                    <span class="inline-block bg-brand-dark/50 text-brand-light px-1.5 py-0.5 rounded text-[7px] font-bold uppercase tracking-wider mb-1">
                                        <?php echo htmlspecialchars($dailyDeal['category']); ?>
                                    </span>
                                    <h3 class="text-sm font-serif font-bold text-white mb-0.5 line-clamp-1">
                                        <?php echo htmlspecialchars($dailyDeal['title']); ?>
                                    </h3>
                                    <p class="text-neutral-400 text-xs line-clamp-1">
                                        <?php echo htmlspecialchars($dailyDeal['description']); ?>
                                    </p>
                                </div>
                            </div>
                            <div class="flex items-center justify-between mt-3 pt-3 border-t border-border-subtle">
                                <span class="text-xl font-bold text-brand-light">₱<?php echo number_format($dailyDeal['price'], 2); ?></span>
                                <a href="order.php?id=<?php echo urlencode($dailyDeal['id']); ?>"
                                    class="bg-brand-dark text-white px-3 py-1.5 rounded-lg text-[8px] font-bold uppercase tracking-widest hover:bg-brand-light transition-colors">
                                    Get Deal
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Daily Study Motivation Card -->
                    <div class="relative group">
                        <div class="absolute -inset-1 bg-gradient-to-r from-indigo-500 to-purple-600 rounded-2xl blur-lg opacity-75 group-hover:opacity-100 transition duration-1000 group-hover:duration-200"></div>
                        <div class="relative bg-bg-card border border-border-subtle rounded-2xl p-6 overflow-hidden h-full flex flex-col items-center justify-center text-center">
                            <div class="absolute top-3 right-3">
                                <span class="bg-indigo-600 text-white px-2 py-0.5 rounded text-[8px] font-bold uppercase tracking-wider">Daily Motivation</span>
                            </div>
                            <p class="text-lg font-serif font-bold text-white leading-relaxed">
                                <?php echo htmlspecialchars($dailyMotivation); ?>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Grid -->
        <section class="max-w-7xl mx-auto py-12 px-6">
            <div class="flex flex-col md:flex-row md:items-center justify-between mb-12 gap-6">
                <h2 class="text-3xl font-serif font-bold text-white">
                    <?php
                    if ($searchPerformed) {
                        echo "Search Results";
                        if (!empty($searchResults)) {
                            echo " (" . count($searchResults) . " found)";
                        }
                    } else {
                        echo "Browse High-Quality Notes";
                    }
                    ?>
                </h2>

                <!-- Filter Buttons -->
                <?php if (!$searchPerformed): ?>
                    <div class="flex flex-wrap gap-2">
                        <a href="home.php"
                            class="filter-btn px-4 py-2 rounded-full text-[10px] font-bold uppercase tracking-widest border border-border-subtle bg-neutral-800 text-white hover:bg-brand-dark transition-all <?php echo $currentFilter === 'ALL' ? 'bg-brand-dark' : ''; ?>">All</a>
                        <?php foreach ($categories as $category): ?>
                            <a href="home.php?category=<?php echo urlencode($category); ?>"
                                class="filter-btn px-4 py-2 rounded-full text-[10px] font-bold uppercase tracking-widest border border-border-subtle bg-neutral-900 text-neutral-400 hover:text-white hover:bg-brand-dark transition-all <?php echo $currentFilter === $category ? 'bg-brand-dark text-white' : ''; ?>">
                                <?php echo htmlspecialchars($category); ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <a href="home.php" class="px-4 py-2 rounded-full text-[10px] font-bold uppercase tracking-widest border border-border-subtle bg-neutral-800 text-white hover:bg-brand-dark transition-all">
                        Clear Search
                    </a>
                <?php endif; ?>
            </div>

            <!-- Notes Grid -->
            <div id="notes-grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-8">
                <?php
                $displayNotes = $searchPerformed ? $searchResults : $filteredNotes;
                foreach ($displayNotes as $note):
                ?>
                    <div class="group bg-bg-card border border-border-subtle rounded-3xl overflow-hidden shadow-sm hover:shadow-2xl hover:shadow-black/50 hover:-translate-y-1 transition-all duration-300">
                        <div class="relative h-56 overflow-hidden">
                            <img src="<?php echo htmlspecialchars($note['thumbnail']); ?>" alt="<?php echo htmlspecialchars($note['title']); ?>"
                                class="w-full h-full object-cover opacity-80 group-hover:scale-105 transition-transform duration-500">
                            <div class="absolute top-4 left-4">
                                <span class="bg-neutral-900 border border-neutral-700/50 backdrop-blur text-brand-light px-3 py-1 rounded text-[10px] font-bold uppercase tracking-wider">
                                    <?php echo htmlspecialchars($note['category']); ?>
                                </span>
                            </div>
                        </div>
                        <!-- Note Content -->
                        <div class="p-6">
                            <h3 class="text-lg font-bold text-white mb-2 line-clamp-2 font-serif">
                                <?php echo htmlspecialchars($note['title']); ?>
                            </h3>
                            <p class="text-neutral-500 text-sm mb-4 line-clamp-2 h-10 font-medium leading-relaxed">
                                <?php echo htmlspecialchars($note['description']); ?>
                            </p>
                            <p class="text-brand-light text-xs font-semibold mb-4">
                                Author: <?php echo htmlspecialchars($note['author']); ?>
                            </p>
                            <div class="flex items-center justify-between py-4 border-t border-border-subtle">
                                <div>
                                    <span class="block text-[10px] text-neutral-600 uppercase font-bold tracking-widest">Price</span>
                                    <span class="text-2xl font-bold text-brand-light">₱<?php echo number_format($note['price'], 2); ?></span>
                                </div>
                                <div class="flex gap-2">
                                    <form method="POST" class="inline">
                                        <input type="hidden" name="action" value="add_to_cart">
                                        <input type="hidden" name="note_id" value="<?php echo urlencode($note['id']); ?>">
                                        <button type="submit" class="bg-brand-dark/50 text-white px-4 py-2.5 rounded-xl text-[10px] font-bold uppercase tracking-widest hover:bg-brand-dark transition-colors text-center border border-brand-light/30">
                                        Add
                                        </button>
                                    </form>
                                    <a href="order.php?id=<?php echo urlencode($note['id']); ?>"
                                        class="bg-neutral-800 text-white px-5 py-2.5 rounded-xl text-[10px] font-bold uppercase tracking-widest hover:bg-brand-dark transition-colors text-center">
                                        Buy Now
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Message if no notes is found -->
            <?php if (empty($displayNotes)): ?>
                <div class="text-center py-20">
                    <p class="text-neutral-500 text-lg">
                        <?php echo $searchPerformed ? "No notes found matching your search. Try different keywords." : "No notes found in this category."; ?>
                    </p>
                    <?php if ($searchPerformed): ?>
                        <a href="home.php" class="inline-block mt-6 px-6 py-3 bg-brand-dark text-white rounded-xl font-bold uppercase tracking-widest text-xs hover:bg-brand-light transition-colors">
                            Back to Browse
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </section>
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