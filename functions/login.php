<?php
session_start();
require 'db_config.php'; // Siguroha nga naa kay file para sa $conn connection

$error_msg = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    // 1. Check lockout (3 minutes)
    $stmt = $conn->prepare("SELECT id, password_hash, failed_attempts, locked_until FROM admin_users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    if ($user && $user['locked_until'] && strtotime($user['locked_until']) > time()) {
        $error_msg = "SYSTEM LOCKDOWN: Please try again after 3 minutes.";
    } else {
        // 2. Verify Password
        if ($user && password_verify($password, $user['password_hash'])) {
            // Reset failed attempts
            $reset_stmt = $conn->prepare("UPDATE admin_users SET failed_attempts = 0, locked_until = NULL WHERE id = ?");
            $reset_stmt->bind_param("i", $user['id']);
            $reset_stmt->execute();
            
            $_SESSION['admin_logged_in'] = true;
            header("Location: admin.php");
            exit;
        } else {
            // Increment failed attempts if user exists
            if ($user) {
                $new_attempts = $user['failed_attempts'] + 1;
                
                if ($new_attempts >= 3) {
                    $lock_stmt = $conn->prepare("UPDATE admin_users SET failed_attempts = ?, locked_until = DATE_ADD(NOW(), INTERVAL 3 MINUTE) WHERE username = ?");
                    $lock_stmt->bind_param("is", $new_attempts, $username);
                    $lock_stmt->execute();
                    $error_msg = "CRITICAL: Too many failed attempts. Account locked for 3 minutes.";
                } else {
                    $fail_stmt = $conn->prepare("UPDATE admin_users SET failed_attempts = ? WHERE username = ?");
                    $fail_stmt->bind_param("is", $new_attempts, $username);
                    $fail_stmt->execute();
                    $error_msg = "ACCESS DENIED: Invalid credentials.";
                }
            } else {
                $error_msg = "ACCESS DENIED: Invalid credentials.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Interface | MECHA-01</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    
    <style>
        /* Mecha Grid Background */
        body {
            background-color: #09090b; /* zinc-950 */
            background-image: 
                linear-gradient(rgba(6, 182, 212, 0.05) 1px, transparent 1px),
                linear-gradient(90deg, rgba(6, 182, 212, 0.05) 1px, transparent 1px);
            background-size: 30px 30px;
            font-family: 'Courier New', Courier, monospace;
        }

        /* Scanline effect */
        .scanline {
            width: 100%;
            height: 100px;
            background: linear-gradient(0deg, rgba(0,0,0,0) 0%, rgba(6,182,212,0.1) 50%, rgba(0,0,0,0) 100%);
            opacity: 0.1;
            position: absolute;
            top: -100px;
            animation: scanline 6s linear infinite;
            pointer-events: none;
        }

        @keyframes scanline {
            0% { top: -100px; }
            100% { top: 100%; }
        }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center relative overflow-hidden text-slate-300">
    
    <div class="scanline"></div>

    <div class="relative z-10 w-full max-w-md bg-zinc-900/90 border border-cyan-500/30 p-8 rounded-sm shadow-[0_0_30px_rgba(6,182,212,0.15)] backdrop-blur-sm">
        
        <div class="absolute top-0 left-0 w-3 h-3 border-t-2 border-l-2 border-cyan-500"></div>
        <div class="absolute top-0 right-0 w-3 h-3 border-t-2 border-r-2 border-cyan-500"></div>
        <div class="absolute bottom-0 left-0 w-3 h-3 border-b-2 border-l-2 border-cyan-500"></div>
        <div class="absolute bottom-0 right-0 w-3 h-3 border-b-2 border-r-2 border-cyan-500"></div>

        <div class="flex flex-col items-center mb-8">
            <div class="w-16 h-16 mb-4 bg-zinc-950 border border-cyan-500/50 rounded-full flex items-center justify-center shadow-[0_0_15px_rgba(6,182,212,0.4)]">
                <i data-lucide="cpu" class="w-8 h-8 text-cyan-400"></i>
            </div>
            <h1 class="text-xl font-bold text-transparent bg-clip-text bg-gradient-to-r from-cyan-400 to-blue-500 tracking-widest uppercase">
                System_Auth
            </h1>
            <p class="text-[10px] text-cyan-700 mt-1 tracking-widest">VERSION 2.4 // SECURE CONNECTION</p>
        </div>

        <?php if (!empty($error_msg)): ?>
            <div class="mb-6 p-3 bg-red-950/50 border border-red-500/50 flex items-start gap-3 rounded-sm shadow-[0_0_10px_rgba(239,68,68,0.2)]">
                <i data-lucide="alert-triangle" class="w-5 h-5 text-red-500 shrink-0 mt-0.5"></i>
                <p class="text-xs text-red-400 uppercase font-semibold tracking-wide">
                    <?php echo htmlspecialchars($error_msg); ?>
                </p>
            </div>
        <?php endif; ?>

        <form method="POST" action="" class="space-y-5">
            
            <div class="space-y-1">
                <label class="text-[10px] text-cyan-500 uppercase tracking-widest font-bold flex justify-between">
                    <span>Target_ID</span>
                    <span class="text-zinc-600">[REQ]</span>
                </label>
                <div class="relative">
                    <i data-lucide="user" class="absolute left-3 top-2.5 w-4 h-4 text-cyan-600"></i>
                    <input type="text" name="username" required autocomplete="off"
                        class="w-full bg-zinc-950 border border-zinc-700 text-cyan-100 text-sm px-10 py-2.5 focus:outline-none focus:border-cyan-500 focus:shadow-[0_0_10px_rgba(6,182,212,0.3)] transition-all rounded-sm placeholder-zinc-700"
                        placeholder="Enter Admin Alias">
                </div>
            </div>

            <div class="space-y-1">
                <label class="text-[10px] text-cyan-500 uppercase tracking-widest font-bold flex justify-between">
                    <span>Pass_Key</span>
                    <span class="text-zinc-600">[REQ]</span>
                </label>
                <div class="relative">
                    <i data-lucide="lock" class="absolute left-3 top-2.5 w-4 h-4 text-cyan-600"></i>
                    <input type="password" name="password" required
                        class="w-full bg-zinc-950 border border-zinc-700 text-cyan-100 text-sm px-10 py-2.5 focus:outline-none focus:border-cyan-500 focus:shadow-[0_0_10px_rgba(6,182,212,0.3)] transition-all rounded-sm placeholder-zinc-700"
                        placeholder="••••••••••••">
                </div>
            </div>

            <button type="submit" class="w-full relative group mt-4 overflow-hidden rounded-sm">
                <div class="absolute inset-0 bg-cyan-600 group-hover:bg-cyan-500 transition-colors"></div>
                <div class="absolute inset-0 opacity-20 bg-[repeating-linear-gradient(45deg,transparent,transparent_5px,#000_5px,#000_10px)]"></div>
                
                <div class="relative flex items-center justify-center gap-2 py-3">
                    <i data-lucide="power" class="w-4 h-4 text-zinc-950"></i>
                    <span class="text-sm font-bold text-zinc-950 uppercase tracking-widest">Initialize Login</span>
                </div>
            </button>

        </form>

        <div class="mt-8 pt-4 border-t border-zinc-800 flex justify-between items-center text-[9px] text-zinc-600 tracking-widest uppercase">
            <span>Terminal: ONLINE</span>
            <span class="flex items-center gap-1">
                <span class="w-1.5 h-1.5 bg-green-500 rounded-full animate-pulse shadow-[0_0_5px_#22c55e]"></span>
                DB Connected
            </span>
        </div>
    </div>

    <script>
        // Initialize icons
        lucide.createIcons();
    </script>
</body>
</html>