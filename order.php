<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Khyle's Portal | Order</title>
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

<body class="bg-bg-main text-neutral-100 antialiased">
    <?php
    spl_autoload_register(function ($class) {
        include $class . ".inc.php"; // connects the classes to the file
    });

    // PostgreSQL connection + Gmail SMTP email helper
    require_once __DIR__ . '/db.php';
    require_once __DIR__ . '/mail.php';

    // Start session if not already started
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    // Check if user is logged in, if not redirect to login.php
    if (!isset($_SESSION['profile'])) { // isset checks if the variable exists
        header('Location: login.php');
        exit();
    }

    // Set timezone for Manila
    date_default_timezone_set("Asia/Manila");

    // Defining an array of featured IDs
    $featuredIds = [101, 105, 110];

    // Initialize session
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    // Create PDFNotes instance
    $pdfNotes = new PDFNotes('temp_id', 'temp_title', 0);

    // Get current date, time, and day
    $currentDate = date("l, F d, Y");
    $currentTime = date("h:i:s A");

    // GET DAY OF WEEK USING SWITCH STATEMENT
    $dayNumber = (int)date("N"); // Returns 1-7 (Monday-Sunday)
    $dayOfWeek = '';

    switch ($dayNumber) {
        case 1:
            $dayOfWeek = "Monday";
            break;
        case 2:
            $dayOfWeek = "Tuesday";
            break;
        case 3:
            $dayOfWeek = "Wednesday";
            break;
        case 4:
            $dayOfWeek = "Thursday";
            break;
        case 5:
            $dayOfWeek = "Friday";
            break;
        case 6:
            $dayOfWeek = "Saturday";
            break;
        case 7:
            $dayOfWeek = "Sunday";
            break;
        default:
            $dayOfWeek = "Invalid day";
    }

    // Get note ID from GET or use cart
    $noteId = $_GET['id'] ?? null;
    $selectedNote = null;
    $cartNotes = [];
    $cartTotal = 0;
    $useCart = false;

    // Initialize cart if not exists
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    if (!empty($_SESSION['cart'])) {
        $useCart = true;
        // Get all notes in cart and calculate total using arithmetic
        foreach ($_SESSION['cart'] as $cartItem) {
            $note = $pdfNotes->getNoteById($cartItem['id']);
            if ($note) {
                $cartNotes[] = [
                    'note' => $note,
                    'quantity' => $cartItem['quantity'],
                    'subtotal' => $note['price'] * $cartItem['quantity']
                ];
                // Calculate total using arithmetic
                $cartTotal = $cartTotal + ($note['price'] * $cartItem['quantity']);
            }
        }
    } elseif ($noteId) {
        $selectedNote = $pdfNotes->getNoteById($noteId);
    }

    // Handle clear cart
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'clear_cart') {
        $_SESSION['cart'] = [];
        header('Location: home.php');
        exit();
    }

    // ========== TRANSACTION ==========

    // Function to validate financial data (is_float)
    function validateFinancialData($totalPrice, $remainingBalance = null)
    {
        $validation_result = [
            'valid' => true,
            'errors' => []
        ];

        // Validate total price is float
        if (!is_float($totalPrice) && !is_int($totalPrice)) {
            $validation_result['valid'] = false;
            $validation_result['errors'][] = "Data Integrity Error: Total order price must be a numeric value.";
        }

        // Validate remaining balance if provided
        if ($remainingBalance !== null) {
            if (!is_float($remainingBalance) && !is_int($remainingBalance)) {
                $validation_result['valid'] = false;
                $validation_result['errors'][] = "Data Integrity Error: User balance must be a numeric value.";
            }
        }

        return $validation_result;
    }

    // Save an order to PostgreSQL (orders + order_items in ONE transaction),
    // refresh the user's library, then send the confirmation email.
    // $lines = [['id' => 'pdf001', 'title' => '...', 'price' => 35.0, 'quantity' => 1], ...]
    // Throws if the database save fails (nothing is saved in that case).
    function completeOrder(array $lines, string $fullname, string $email, float $total): array
    {
        $userId = (int) ($_SESSION['profile']['id'] ?? 0);
        $pdo = db();

        $pdo->beginTransaction();
        try {
            $ins = $pdo->prepare(
                'INSERT INTO orders (user_id, fullname, email, total_price)
                 VALUES (?, ?, ?, ?) RETURNING id, created_at'
            );
            $ins->execute([$userId, $fullname, $email, $total]);
            $row = $ins->fetch();
            $orderNo = (int) $row['id'];

            $item = $pdo->prepare(
                'INSERT INTO order_items (order_id, note_id, price, quantity) VALUES (?, ?, ?, ?)'
            );
            foreach ($lines as $l) {
                $item->execute([$orderNo, $l['id'], $l['price'], $l['quantity']]);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }

        $t = strtotime($row['created_at']);
        $order_data = [
            'order_id'         => 'O' . str_pad((string) $orderNo, 3, '0', STR_PAD_LEFT),
            'email'            => $email,
            'fullname'         => $fullname,
            'items_count'      => count($lines),
            'total_price'      => $total,
            'transaction_date' => date('Y-m-d H:i:s', $t),
            'order_date'       => date('l, F d, Y', $t),
            'order_time'       => date('h:i:s A', $t),
            'items'            => $lines,
        ];

        // Refresh the library shown on the profile page
        $_SESSION['purchases'] = load_purchases($userId);
        $_SESSION['downloaded_files'] = [];
        foreach ($_SESSION['purchases'] as $p) {
            if (!empty($p['downloaded'])) {
                $_SESSION['downloaded_files'][] = $p['id'];
            }
        }

        // Email never blocks the purchase; the result is also written to email_logs
        $order_data['mail_ok'] = (send_order_confirmation($order_data) === true);

        return $order_data;
    }

    // Handle purchase
    $purchase_message = '';
    $order_id_display = '';
    $transaction_date_display = '';

    // Handle purchase form submission
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'purchase') {
        $fullname = trim($_POST['fullname'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $note_id = $_POST['note_id'] ?? null;
        $purchase_errors = [];

        // VALIDATE FULLNAME
        if (empty($fullname)) {
            $purchase_errors[] = "Full name is required!";
        } elseif (!preg_match("/^[a-zA-Z\s]{2,100}$/", $fullname)) {
            $purchase_errors[] = "Full name must contain only letters and spaces (2-100 characters)!";
        }

        // Validate email
        if (empty($email)) {
            $purchase_errors[] = "Email is required!";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) { // Built-in email validation
            $purchase_errors[] = "Invalid email format!";
        } else {
            $blockedEmails = ['test@test.com', 'admin@admin.com', 'fake@fake.com'];
            foreach ($blockedEmails as $blocked) {
                if (strcasecmp($email, $blocked) === 0) {
                    $purchase_errors[] = "This email address is not allowed!";
                    break;
                }
            }
        }

        // If using cart, ensure there are items
        if (!empty($purchase_errors)) {
            $purchase_message = "<div class='mb-6 p-4 bg-red-900/20 border border-red-500/30 rounded-lg text-red-400 text-sm font-medium'>";
            foreach ($purchase_errors as $error) {
                $purchase_message .= "<p><i class='bi bi-x-circle-fill' style='font-size: 16px;'></i> " . $error . "</p>";
            }
            $purchase_message .= "</div>";
        } elseif ($useCart && !empty($cartNotes)) {
            // Calculate total price
            $totalPrice = (float)$cartTotal;
            $remainingBalance = 9999.99; // Example balance - adjust as needed

            // Validate financial data using is_float()
            $financial_validation = validateFinancialData($totalPrice, $remainingBalance);

            if (!$financial_validation['valid']) {
                $purchase_message = "<div class='mb-6 p-4 bg-red-900/20 border border-red-500/30 rounded-lg text-red-400 text-sm font-medium'>";
                foreach ($financial_validation['errors'] as $error) {
                    $purchase_message .= "<p><i class='bi bi-x-circle-fill' style='font-size: 16px;'></i> " . $error . "</p>";
                }
                $purchase_message .= "</div>";
            } else {
                try {
                    $lines = [];
                    foreach ($cartNotes as $cartItem) {
                        $lines[] = [
                            'id' => $cartItem['note']['id'],
                            'title' => $cartItem['note']['title'],
                            'price' => (float) $cartItem['note']['price'],
                            'quantity' => (int) $cartItem['quantity']
                        ];
                    }

                    $order_data = completeOrder($lines, $fullname, $email, $totalPrice);
                    $order_id = $order_data['order_id'];
                    $order_id_display = $order_id;
                    $transaction_date_display = date("l, F d, Y");
                    $mail_note = $order_data['mail_ok']
                        ? "<p>A confirmation email was sent to " . htmlspecialchars($email) . ".</p>"
                        : "<p>We couldn't send the confirmation email, but your notes are in your library.</p>";

                    // Clear cart after successful purchase
                    $_SESSION['cart'] = [];

                    $purchase_message = "<div class='mb-6 p-4 bg-brand-dark/20 border border-brand-light/30 rounded-lg text-brand-light text-sm font-medium'>
                    <i class='bi bi-check-circle-fill' style='font-size: 16px;'></i> Purchase successful! " . count($cartNotes) . " item(s) added to your library.
                    <div class='mt-3 pt-3 border-t border-brand-light/20 text-brand-light/80 text-xs space-y-1'>
                        <p><strong>Order ID:</strong> " . htmlspecialchars($order_id) . "</p>
                        <p><strong>Transaction Date:</strong> " . htmlspecialchars($transaction_date_display) . "</p>
                        " . $mail_note . "
                    </div>
                    </div>";

                    // Redirect after 3 seconds
                    echo "<script>setTimeout(() => { window.location.href = 'profile.php'; }, 3000);</script>";
                } catch (Throwable $e) {
                    error_log('Checkout error: ' . $e->getMessage());
                    $purchase_message = "<div class='mb-6 p-4 bg-red-900/20 border border-red-500/30 rounded-lg text-red-400 text-sm font-medium'>
                    <i class='bi bi-x-circle-fill' style='font-size: 16px;'></i> We couldn't save your order. Nothing was charged, please try again.
                    </div>";
                }
            }
        } elseif (!$useCart && !empty($purchase_errors)) { // If not using cart and there are errors
            $purchase_message = "<div class='mb-6 p-4 bg-red-900/20 border border-red-500/30 rounded-lg text-red-400 text-sm font-medium'>";
            foreach ($purchase_errors as $error) {
                $purchase_message .= "<p><i class='bi bi-x-circle-fill' style='font-size: 16px;'></i> " . $error . "</p>";
            }
            $purchase_message .= "</div>";
        } elseif ($note_id && empty($purchase_errors)) { // If not using cart, proceed with single note purchase
            // Proceed with single note purchase
            $purchase_result = $pdfNotes->purchaseNote($note_id);

            if ($purchase_result['success']) {
                $note = $purchase_result['note'];
                $finalPrice = (float)$note['price'];
                $remainingBalance = 9999.99; // Example balance - adjust as needed

                // Validate financial data using is_float()
                $financial_validation = validateFinancialData($finalPrice, $remainingBalance);

                if (!$financial_validation['valid']) {
                    $purchase_message = "<div class='mb-6 p-4 bg-red-900/20 border border-red-500/30 rounded-lg text-red-400 text-sm font-medium'>";
                    foreach ($financial_validation['errors'] as $error) {
                        $purchase_message .= "<p><i class='bi bi-x-circle-fill' style='font-size: 16px;'></i> " . $error . "</p>";
                    }
                    $purchase_message .= "</div>";
                } else {
                    try {
                        $order_data = completeOrder([[
                            'id' => $note['id'],
                            'title' => $note['title'],
                            'price' => $finalPrice,
                            'quantity' => 1
                        ]], $fullname, $email, $finalPrice);

                        $order_id = $order_data['order_id'];
                        $order_id_display = $order_id;
                        $transaction_date_display = date("l, F d, Y");
                        $mail_note = $order_data['mail_ok']
                            ? "<p>A confirmation email was sent to " . htmlspecialchars($email) . ".</p>"
                            : "<p>We couldn't send the confirmation email, but your PDF is in your library.</p>";

                        $purchase_message = "<div class='mb-6 p-4 bg-brand-dark/20 border border-brand-light/30 rounded-lg text-brand-light text-sm font-medium'>
                        <i class='bi bi-check-circle-fill' style='font-size: 16px;'></i> Purchase successful! Your PDF has been added to your library.
                        <div class='mt-3 pt-3 border-t border-brand-light/20 text-brand-light/80 text-xs space-y-1'>
                            <p><strong>Order ID:</strong> " . htmlspecialchars($order_id) . "</p>
                            <p><strong>Transaction Date:</strong> " . htmlspecialchars($transaction_date_display) . "</p>
                            " . $mail_note . "
                        </div>
                        </div>";

                        // Redirect after 3 seconds
                        echo "<script>setTimeout(() => { window.location.href = 'profile.php'; }, 3000);</script>";
                    } catch (Throwable $e) {
                        error_log('Checkout error: ' . $e->getMessage());
                        $purchase_message = "<div class='mb-6 p-4 bg-red-900/20 border border-red-500/30 rounded-lg text-red-400 text-sm font-medium'>
                        <i class='bi bi-x-circle-fill' style='font-size: 16px;'></i> We couldn't save your order. Nothing was charged, please try again.
                        </div>";
                    }
                }
            } else {
                $purchase_message = "<div class='mb-6 p-4 bg-red-900/20 border border-red-500/30 rounded-lg text-red-400 text-sm font-medium'>
                <i class='bi bi-x-circle-fill' style='font-size: 16px;'></i> " . $purchase_result['message'] . "
            </div>";
            }
        }
    }
    ?>

    <!-- Navbar -->
    <nav class="sticky top-0 z-50 bg-bg-nav/80 backdrop-blur-md border-b border-border-subtle px-6 py-4">
        <div class="max-w-7xl mx-auto flex items-center justify-between">
            <div class="flex items-center gap-2 cursor-pointer group">
                <img src="images/Khyle's Portal_Logo.svg" alt="Khyle's Portal Logo" class="h-10 w-10 group-hover:scale-110 transition-transform">
                <span class="text-xl font-bold tracking-tight text-white uppercase italic">KHYLE'S<span
                        class="text-brand-light">PORTAL</span></span>
            </div>
            <div class="hidden md:flex items-center gap-8">
                <a href="home.php"
                    class="text-xs font-bold uppercase tracking-widest text-neutral-400 hover:text-white transition-colors">Home</a>
                <a href="profile.php"
                    class="text-xs font-bold uppercase tracking-widest text-neutral-400 hover:text-white transition-colors">Profile</a>
            </div>
        </div>
    </nav>

    <!-- Main -->
    <div class="px-6 py-12">
        <div class="max-w-5xl mx-auto flex flex-col lg:flex-row gap-12">
            <div class="flex-1">
                <?php echo $purchase_message; ?>

                <a href="home.php"
                    class="text-[10px] font-bold uppercase tracking-widest text-neutral-500 hover:text-brand-light mb-8 inline-flex items-center gap-2"><i class="bi bi-arrow-left" style="font-size: 14px;"></i>
                    Back to Browse</a>
                <h2 class="text-3xl font-serif font-bold text-white mb-8">Review Order</h2>

                <!-- Cart Items Display -->
                <?php if ($useCart && !empty($cartNotes)): ?>
                    <div id="cart-items" class="space-y-4 mb-8">
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="text-lg font-bold text-white">Shopping Cart (<?php echo count($cartNotes); ?> item<?php echo count($cartNotes) !== 1 ? 's' : ''; ?>)</h3>
                            <form method="POST" class="inline">
                                <input type="hidden" name="action" value="clear_cart">
                                <button type="submit" class="text-xs font-bold text-red-400 hover:text-red-300">Clear Cart</button>
                            </form>
                        </div>
                        <!-- Displays Item with desc and qty -->
                        <?php foreach ($cartNotes as $item): ?>
                            <div class="bg-bg-card border border-border-subtle rounded-2xl p-4 flex gap-4">
                                <img src="<?php echo htmlspecialchars($item['note']['thumbnail']); ?>"
                                    class="w-20 h-20 rounded-lg object-cover opacity-80"
                                    alt="<?php echo htmlspecialchars($item['note']['title']); ?>">
                                <div class="flex-1">
                                    <h4 class="font-bold text-white text-sm"><?php echo htmlspecialchars($item['note']['title']); ?></h4>
                                    <p class="text-neutral-500 text-xs mb-2"><?php echo htmlspecialchars($item['note']['category']); ?></p>
                                    <p class="text-neutral-400 text-xs line-clamp-1"><?php echo htmlspecialchars($item['note']['author']); ?></p>
                                </div>
                                <div class="text-right">
                                    <p class="text-xs text-neutral-400 mb-1">Qty: <span class="font-bold text-white"><?php echo $item['quantity']; ?></span></p>
                                    <p class="text-brand-light font-bold">₱<?php echo number_format($item['subtotal'], 2); ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Displays details is not using cart -->
                <?php elseif ($selectedNote): ?>
                    <div id="order-summary" class="bg-bg-card border border-border-subtle rounded-3xl p-8 shadow-sm mb-8">
                        <div class="flex flex-col md:flex-row gap-8">
                            <img src="<?php echo htmlspecialchars($selectedNote['thumbnail']); ?>"
                                class="w-48 h-48 rounded-2xl object-cover opacity-80"
                                alt="<?php echo htmlspecialchars($selectedNote['title']); ?>">
                            <div>
                                <h3 class="text-2xl font-bold text-white mb-2 font-serif"><?php echo htmlspecialchars($selectedNote['title']); ?></h3>
                                <p class="text-neutral-500 text-sm mb-2">Category: <?php echo htmlspecialchars($selectedNote['category']); ?></p>
                                <p class="text-neutral-500 text-sm mb-4">By: <?php echo htmlspecialchars($selectedNote['author']); ?></p>
                                <p class="text-neutral-400 text-sm mb-4"><?php echo htmlspecialchars($selectedNote['description']); ?></p>
                                <span class="text-brand-light font-bold text-2xl">₱<?php echo number_format($selectedNote['price'], 2); ?></span>
                                <p class="text-neutral-500 text-sm mt-4">Verified digital PDF download. Instant access after payment.</p>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="bg-bg-card border border-border-subtle rounded-3xl p-8 shadow-sm mb-8">
                        <p class="text-neutral-500">No items in cart or selected. <a href="home.php" class="text-brand-light hover:text-brand-light/80">Continue shopping</a></p>
                    </div>
                <?php endif; ?>

                <!-- Pricing Calculator -->
                <?php
                $showCalculator = $selectedNote || ($useCart && !empty($cartNotes));
                $isCartOrder = $useCart && !empty($cartNotes);
                $defaultCartQuantity = $isCartOrder ? array_sum(array_column($cartNotes, 'quantity')) : 1;
                $calculatorPriceValue = $isCartOrder ? $cartTotal : ($selectedNote['price'] ?? '');
                ?>
                <?php if ($showCalculator): ?>
                    <div class="bg-bg-card border border-border-subtle rounded-3xl p-8 mt-8">
                        <h3 class="text-xl font-bold text-white mb-6 font-serif"><i class="bi bi-bar-chart" style="font-size: 20px; margin-right: 8px; display: inline-block;"></i> Pricing Calculator</h3>
                        <p class="text-neutral-400 text-sm mb-6">Calculate bulk pricing with automatic volume discounts and payment gateway fees. Save more when buying in bulk!</p>

                        <form method="POST" class="space-y-4">
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-bold uppercase tracking-widest text-neutral-400 mb-2"><?= $isCartOrder ? 'Cart Total' : 'Base Price'; ?> (₱)</label>
                                    <input type="number" name="calc_price" placeholder="Price" step="0.01" disabled
                                        class="w-full px-4 py-3 bg-neutral-800 border border-neutral-700 rounded-xl text-neutral-400 text-sm cursor-not-allowed"
                                        value="<?php echo htmlspecialchars($calculatorPriceValue); ?>">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold uppercase tracking-widest text-neutral-400 mb-2">Quantity</label>
                                    <input type="number" name="calc_quantity" placeholder="Quantity" step="1" min="1"
                                        class="w-full px-4 py-3 bg-neutral-900 border border-neutral-800 rounded-xl text-white text-sm focus:outline-none focus:ring-1 focus:ring-brand-light"
                                        value="<?php echo htmlspecialchars($isCartOrder ? $defaultCartQuantity : ($_POST['calc_quantity'] ?? '1')); ?>" <?php echo $isCartOrder ? 'readonly' : ''; ?>>
                                    <?php if ($isCartOrder): ?>
                                        <p class="text-xs text-neutral-500 mt-1">Total items in cart</p>
                                    <?php endif; ?>
                                </div>
                                <div class="col-span-2">
                                    <label class="block text-xs font-bold uppercase tracking-widest text-neutral-400 mb-2">Payment Method</label>
                                    <select name="calc_payment_method"
                                        class="w-full px-4 py-3 bg-neutral-900 border border-neutral-800 rounded-xl text-white text-sm focus:outline-none focus:ring-1 focus:ring-brand-light">
                                        <option value="gcash" <?php echo (isset($_POST['calc_payment_method']) && $_POST['calc_payment_method'] === 'gcash') ? 'selected' : ''; ?>>GCash (2% fee)</option>
                                        <option value="maya" <?php echo (isset($_POST['calc_payment_method']) && $_POST['calc_payment_method'] === 'maya') ? 'selected' : ''; ?>>Maya (1.5% fee)</option>
                                        <option value="bank_transfer" <?php echo (isset($_POST['calc_payment_method']) && $_POST['calc_payment_method'] === 'bank_transfer') ? 'selected' : ''; ?>>Bank Transfer (₱25.00 flat fee)</option>
                                    </select>
                                </div>
                            </div>
                            <button type="submit" name="calculate_pricing" class="w-full py-3 bg-brand-dark text-white rounded-xl font-bold uppercase tracking-widest text-xs hover:bg-brand-light transition-colors mt-4">
                                Calculate with Automatic Discounts
                            </button>
                        </form>

                        <!-- Pricing Results -->
                        <?php
                        if (isset($_POST['calculate_pricing'])) {
                            $isCartOrder = $useCart && !empty($cartNotes);
                            $calc_price = $isCartOrder ? (float)$cartTotal : (isset($selectedNote['price']) ? (float)$selectedNote['price'] : null);
                            $calc_quantity = $isCartOrder ? array_sum(array_column($cartNotes, 'quantity')) : ($_POST['calc_quantity'] ?? null);
                            $calc_payment_method = $_POST['calc_payment_method'] ?? 'gcash';

                            $calc_errors = [];

                            // Type validation
                            if (is_null($calc_price) || $calc_price <= 0) {
                                $calc_errors[] = "Base price is not set";
                            }

                            if (is_null($calc_quantity) || $calc_quantity === '') { // is_null used for empty check
                                $calc_errors[] = "Quantity cannot be empty";
                            } elseif (!is_numeric($calc_quantity)) { // is_numeric is used for numeric check (integer or float)
                                $calc_errors[] = "Quantity must be numeric";
                            } elseif (!is_int((int)$calc_quantity) || (int)$calc_quantity <= 0) { // is_int used for integer (positive value)
                                $calc_errors[] = "Quantity must be a positive integer";
                            }

                            if (!empty($calc_errors)) {
                                echo "<div class='mt-4 p-4 bg-red-900/20 border border-red-500/30 rounded-lg text-red-400 text-sm'>";
                                foreach ($calc_errors as $error) {
                                    echo "<p><i class='bi bi-x-circle-fill' style='font-size: 16px;'></i> " . htmlspecialchars($error) . "</p>";
                                }
                                echo "</div>";
                            } else {
                                // Convert to proper types
                                $calc_quantity = (int)$calc_quantity;

                                // Calculate original subtotal
                                if ($isCartOrder) {
                                    $original_subtotal = $calc_price;
                                } else {
                                    $original_subtotal = $calc_price * $calc_quantity;
                                }

                                // Determine volume discount
                                $volume_discount_percent = 0;
                                if ($calc_quantity >= 6) {
                                    $volume_discount_percent = 10;
                                } elseif ($calc_quantity >= 3) {
                                    $volume_discount_percent = 5;
                                }

                                // Calculate discount amount and subtotal after discount
                                $volume_discount_amount = ($original_subtotal * $volume_discount_percent) / 100;
                                $subtotal_after_discount = $original_subtotal - $volume_discount_amount;

                                // Calculate payment fee based on method
                                $payment_fee = 0;
                                $payment_fee_label = '';

                                switch ($calc_payment_method) {
                                    case 'gcash':
                                        $payment_fee = ($subtotal_after_discount * 2) / 100;
                                        $payment_fee_label = 'GCash (2%)';
                                        break;
                                    case 'maya':
                                        $payment_fee = ($subtotal_after_discount * 1.5) / 100;
                                        $payment_fee_label = 'Maya (1.5%)';
                                        break;
                                    case 'bank_transfer':
                                        $payment_fee = 25.00;
                                        $payment_fee_label = 'Bank Transfer (₱25.00)';
                                        break;
                                    default:
                                        $payment_fee = 0;
                                        $payment_fee_label = 'Unknown';
                                }

                                $grand_total = $subtotal_after_discount + $payment_fee;

                                // Save calculation results to session
                                $_SESSION['order_details'] = [
                                    'original_subtotal' => $original_subtotal,
                                    'volume_discount_percent' => $volume_discount_percent,
                                    'volume_discount_amount' => $volume_discount_amount,
                                    'subtotal_after_discount' => $subtotal_after_discount,
                                    'payment_method' => $calc_payment_method,
                                    'payment_fee_label' => $payment_fee_label,
                                    'payment_fee' => $payment_fee,
                                    'grand_total' => $grand_total,
                                    'quantity' => $calc_quantity,
                                    'price_per_unit' => $grand_total / $calc_quantity
                                ];

                                // Display results
                                echo "<div class='mt-6 bg-neutral-900/50 border border-brand-light/20 rounded-lg p-4 space-y-3'>";
                                echo "<div class='grid grid-cols-2 gap-3'>";

                                // Original Subtotal
                                echo "<div class='bg-neutral-900 border border-border-subtle rounded p-3'>";
                                echo "<p class='text-xs text-neutral-400 font-bold'>Original Subtotal</p>";
                                echo "<p class='text-lg font-bold text-brand-light'>₱" . number_format($original_subtotal, 2) . "</p>";
                                echo "</div>";

                                // Volume Discount
                                if ($volume_discount_percent > 0) {
                                    echo "<div class='bg-neutral-900 border border-green-500/30 rounded p-3'>";
                                    echo "<p class='text-xs text-green-400 font-bold'>Volume Discount (" . $volume_discount_percent . "%)</p>";
                                    echo "<p class='text-lg font-bold text-green-400'>-₱" . number_format($volume_discount_amount, 2) . "</p>";
                                    echo "</div>";
                                }

                                // Subtotal after discount
                                echo "<div class='bg-neutral-900 border border-border-subtle rounded p-3'>";
                                echo "<p class='text-xs text-neutral-400 font-bold'>After Discount</p>";
                                echo "<p class='text-lg font-bold text-brand-light'>₱" . number_format($subtotal_after_discount, 2) . "</p>";
                                echo "</div>";

                                // Payment Fee
                                echo "<div class='bg-neutral-900 border border-orange-500/30 rounded p-3'>";
                                echo "<p class='text-xs text-orange-400 font-bold'>Payment Fee</p>";
                                echo "<p class='text-lg font-bold text-orange-400'>+₱" . number_format($payment_fee, 2) . "</p>";
                                echo "</div>";

                                // Grand Total
                                echo "</div>";

                                echo "<div class='border-t border-border-subtle pt-3 mt-3'>";
                                echo "<div class='flex justify-between mb-2'>";
                                echo "<span class='text-neutral-400 text-sm'>Payment Method:</span>";
                                echo "<span class='text-white font-bold'>" . htmlspecialchars($payment_fee_label) . "</span>";
                                echo "</div>";
                                echo "<div class='flex justify-between items-center'>";
                                echo "<span class='text-white font-bold text-lg'>Grand Total:</span>";
                                echo "<span class='text-brand-light font-bold text-2xl'>₱" . number_format($grand_total, 2) . "</span>";
                                echo "</div>";
                                echo "</div>";

                                // Volume discount breakdown
                                echo "<div class='border-t border-border-subtle pt-3 mt-3 text-xs text-neutral-400'>";
                                echo "<p class='font-bold mb-2'><i class='bi bi-info-circle' style='font-size: 14px;'></i> Discount Breakdown:</p>";
                                echo "<ul class='space-y-1'>";
                                echo "<li><i class='bi bi-box' style='font-size: 12px;'></i> Quantity: " . $calc_quantity . " note(s)</li>";
                                echo "<li><i class='bi bi-percent' style='font-size: 12px;'></i> Eligible Discount: " . $volume_discount_percent . "%</li>";
                                echo "<li><i class='bi bi-calculator' style='font-size: 12px;'></i> Price per Unit (Final): ₱" . number_format($grand_total / $calc_quantity, 2) . "</li>";
                                echo "</ul>";
                                echo "</div>";

                                echo "</div>";
                            }
                        }
                        ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Payment Details and Order Summary -->
            <div class="w-full lg:w-[400px]">
                <div class="relative group">
                    <div class="absolute -inset-1 bg-gradient-to-r from-brand-light to-brand-dark rounded-3xl blur-lg opacity-70 group-hover:opacity-100 transition duration-500"></div>
                    <div
                        class="relative bg-bg-card border border-border-subtle rounded-3xl p-8 shadow-2xl shadow-black/50 sticky top-32">
                        <h3 class="text-xl font-bold text-white mb-6 font-serif">Payment Details</h3>
                        <form method="POST">
                            <input type="hidden" name="action" value="purchase">
                            <input type="hidden" name="note_id" value="<?php echo $selectedNote ? htmlspecialchars($selectedNote['id']) : ''; ?>">

                            <div class="space-y-4 mb-8">
                                <div>
                                    <label class="block text-xs font-bold uppercase tracking-widest text-neutral-400 mb-2">Full Name</label>
                                    <input type="text" name="fullname" placeholder="Full Name"
                                        class="w-full px-4 py-3 bg-neutral-900 border border-neutral-800 rounded-xl text-white text-sm focus:outline-none focus:ring-1 focus:ring-brand-light"
                                        value="<?php echo htmlspecialchars(trim(($_SESSION['profile']['fname'] ?? '') . ' ' . ($_SESSION['profile']['lname'] ?? ''))); ?>" required>
                                </div>
                                <div>
                                    <label class="block text-xs font-bold uppercase tracking-widest text-neutral-400 mb-2">Email Address</label>
                                    <input type="email" name="email" placeholder="Email"
                                        class="w-full px-4 py-3 bg-neutral-900 border border-neutral-800 rounded-xl text-white text-sm focus:outline-none focus:ring-1 focus:ring-brand-light"
                                        value="<?php echo htmlspecialchars($_SESSION['profile']['email'] ?? ''); ?>" required>
                                </div>
                            </div>

                            <!-- Order Date and Time -->
                            <div class="bg-brand-dark/10 border border-brand-light/20 rounded-lg p-4 mb-6">
                                <p class="text-xs font-bold uppercase tracking-widest text-neutral-400 mb-3">Order Information</p>
                                <div class="space-y-2 text-sm text-neutral-300">
                                    <p><span class="text-brand-light font-semibold">Date:</span> <?php echo $currentDate; ?></p>
                                    <p><span class="text-brand-light font-semibold">Time:</span> <?php echo $currentTime; ?></p>
                                    <p><span class="text-brand-light font-semibold">Day:</span> <?php echo $dayOfWeek; ?></p>
                                    <?php if (isset($_SESSION['order_details'])): ?>
                                        <p><span class="text-brand-light font-semibold">Payment Method:</span> <?php echo htmlspecialchars($_SESSION['order_details']['payment_fee_label']); ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="border-t border-border-subtle pt-4 mb-6">
                                <?php
                                // Determine if we should show calculated or default values
                                if (isset($_SESSION['order_details'])) {
                                    $displaySubtotal = $_SESSION['order_details']['original_subtotal'];
                                    $displayDiscount = $_SESSION['order_details']['volume_discount_amount'];
                                    $displayFee = $_SESSION['order_details']['payment_fee'];
                                    $displayTotal = $_SESSION['order_details']['grand_total'];
                                } else {
                                    $displaySubtotal = $useCart ? $cartTotal : ($selectedNote ? $selectedNote['price'] : 0);
                                    $displayDiscount = 0;
                                    $displayFee = 0;
                                    $displayTotal = $displaySubtotal;
                                }
                                ?>
                                <div class="flex justify-between mb-2">
                                    <span class="text-neutral-400">Subtotal:</span>
                                    <span class="text-white font-medium">₱<?php echo number_format($displaySubtotal, 2); ?></span>
                                </div>
                                <?php if ($displayDiscount > 0): ?>
                                    <div class="flex justify-between mb-2">
                                        <span class="text-green-400"><i class="bi bi-percent" style="font-size: 12px;"></i> Volume Discount:</span>
                                        <span class="text-green-400 font-medium">-₱<?php echo number_format($displayDiscount, 2); ?></span>
                                    </div>
                                <?php endif; ?>
                                <?php if ($displayFee > 0): ?>
                                    <div class="flex justify-between mb-2">
                                        <span class="text-orange-400"><i class="bi bi-credit-card" style="font-size: 12px;"></i> Payment Fee:</span>
                                        <span class="text-orange-400 font-medium">+₱<?php echo number_format($displayFee, 2); ?></span>
                                    </div>
                                <?php endif; ?>
                                <div class="flex justify-between mb-4">
                                    <span class="text-neutral-400">Tax (0%):</span>
                                    <span class="text-white font-medium">₱0.00</span>
                                </div>
                                <div class="flex justify-between text-lg font-bold">
                                    <span class="text-white">Total:</span>
                                    <span class="text-brand-light">₱<?php echo number_format($displayTotal, 2); ?></span>
                                </div>
                            </div>

                            <button type="submit" <?php echo (!$selectedNote && !$useCart) ? 'disabled' : ''; ?>
                                class="w-full py-4 bg-brand-dark text-white rounded-xl font-bold uppercase tracking-widest text-xs hover:bg-brand-light transition-all <?php echo (!$selectedNote && !$useCart) ? 'opacity-50 cursor-not-allowed' : ''; ?>">
                                Complete Order
                            </button>
                        </form>
                    </div>
                </div>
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
</body>

</html>