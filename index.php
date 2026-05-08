<?php
require_once 'includes/header.php';
require_once 'config/database.php';

// Handle login normally
if (isset($_SESSION['user_id'])) {
    $redirect = ($_SESSION['role'] === 'admin') ? "admin/index.php" : "user/index.php";
    header("Location: $redirect");
    exit;
}

$error = '';
$loginSuccess = false;
$redirectUrl = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    if (!empty($email) && !empty($password)) {
        $stmt = $pdo->prepare("SELECT id, name, password, role FROM users WHERE email = :email LIMIT 1");
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['name'] = $user['name'];
            $_SESSION['role'] = $user['role'];
            
            $loginSuccess = true;
            $redirectUrl = ($user['role'] === 'admin') ? "admin/index.php" : "user/index.php";
        } else {
            $error = 'Email atau Password salah!';
        }
    } else {
        $error = 'Silakan isi semua kolom.';
    }
}
?>

<style>
    /* Multi-Layer Curtain Animation Local */
    .curtain-layer {
        position: fixed;
        top: 0;
        left: 0;
        width: 100vw;
        height: 100vh;
        z-index: 9999;
        pointer-events: none;
        clip-path: polygon(0 100%, 0 100%, 0 100%, 0 100%);
        transition: clip-path 1.2s cubic-bezier(0.8, 0, 0.1, 1);
    }
    
    .layer-1 { background: #dbeafe; transition-delay: 0s; }
    .layer-2 { background: #60a5fa; transition-delay: 0.1s; }
    .layer-3 { background: #2563eb; transition-delay: 0.2s; }

    .curtain-layer.active {
        clip-path: polygon(-50% 150%, 250% 150%, 250% -100%, -50% -100%);
    }
    
    /* Login Background */
    .login-bg {
        background: radial-gradient(circle at top right, #f0f9ff, #e0f2fe, #f8fafc);
        width: 100%;
        min-height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    /* Premium Glass Card */
    .glass-card {
        background: rgba(255, 255, 255, 0.7);
        backdrop-filter: blur(20px);
        -webkit-backdrop-filter: blur(20px);
        border: 1px solid rgba(255, 255, 255, 0.5);
        box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.1);
        opacity: 0;
        animation: cardEntrance 0.8s forwards 0.2s;
    }

    @keyframes cardEntrance {
        from { opacity: 0; transform: translateY(30px) scale(0.95); }
        to { opacity: 1; transform: translateY(0) scale(1); }
    }

    /* Input Styling */
    .input-premium {
        background: rgba(248, 250, 252, 0.8);
        border: 2px solid transparent;
        transition: all 0.3s ease;
    }
    .input-premium:focus {
        background: #fff;
        border-color: #2563eb;
        box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.1);
    }
</style>

<div class="login-bg relative overflow-hidden">
    <div class="absolute -top-24 -left-24 w-96 h-96 bg-blue-200 rounded-full mix-blend-multiply filter blur-3xl opacity-30 animate-pulse"></div>
    <div class="absolute -bottom-24 -right-24 w-96 h-96 bg-indigo-200 rounded-full mix-blend-multiply filter blur-3xl opacity-30 animate-pulse" style="animation-delay: 2s;"></div>

    <div id="loginCard" class="max-w-md w-full glass-card p-10 rounded-[2.5rem] relative z-10 mx-4">
        <div class="text-center mb-10">
            <div class="inline-flex items-center justify-center w-20 h-20 bg-gradient-to-br from-brand-600 to-blue-700 rounded-3xl shadow-xl mb-6 transform hover:rotate-12 transition-transform duration-300">
                <i data-lucide="shield-check" class="w-10 h-10 text-white"></i>
            </div>
            <h2 class="text-4xl font-black text-gray-900 tracking-tight mb-2">BBSO Portal</h2>
            <p class="text-gray-500 font-medium text-center">Masuk untuk mengelola pelatihan</p>
        </div>
        
        <?php if ($error): ?>
            <div class="mb-8 bg-red-50 border-2 border-red-100 p-4 rounded-2xl flex items-center gap-3">
                <i data-lucide="alert-circle" class="w-5 h-5 text-red-500"></i>
                <p class="text-sm text-red-700 font-bold"><?php echo htmlspecialchars($error); ?></p>
            </div>
        <?php endif; ?>

        <form id="loginForm" class="space-y-6" action="index.php" method="POST">
            <div class="space-y-5">
                <div>
                    <label for="email" class="block text-xs font-black text-gray-400 uppercase tracking-widest mb-2 ml-1">Email</label>
                    <input id="email" name="email" type="email" required 
                        value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                        class="input-premium block w-full px-5 py-4.5 rounded-2xl outline-none text-gray-900 font-semibold shadow-inner <?= $error ? 'border-red-300' : '' ?>" 
                        placeholder="nama@email.com">
                </div>
                <div>
                    <label for="password" class="block text-xs font-black text-gray-400 uppercase tracking-widest mb-2 ml-1">Password</label>
                    <input id="password" name="password" type="password" required class="input-premium block w-full px-5 py-4.5 rounded-2xl outline-none text-gray-900 font-semibold shadow-inner" placeholder="••••••••">
                </div>
            </div>

            <button type="submit" id="submitBtn" class="w-full py-4.5 px-6 rounded-2xl text-white bg-gradient-to-r from-brand-600 to-blue-700 hover:from-brand-700 hover:to-blue-800 transition-all font-black text-lg shadow-xl shadow-blue-100 active:scale-95">
                Masuk Portal
            </button>
        </form>
    </div>
</div>

<!-- Local Curtain -->
<div class="curtain-layer layer-1"></div>
<div class="curtain-layer layer-2"></div>
<div class="curtain-layer layer-3"></div>

<script>
    lucide.createIcons();
    const loginForm = document.getElementById('loginForm');
    const layers = document.querySelectorAll('.curtain-layer');
    const loginCard = document.getElementById('loginCard');

    <?php if ($loginSuccess): ?>
        setTimeout(() => {
            layers.forEach(layer => layer.classList.add('active'));
            loginCard.style.opacity = '0';
            loginCard.style.transform = 'scale(0.9) translateY(-20px)';
            setTimeout(() => { window.location.href = '<?= $redirectUrl ?>'; }, 1300);
        }, 100);
    <?php endif; ?>

    loginForm.onsubmit = function() {
        const btn = document.getElementById('submitBtn');
        btn.disabled = true;
        btn.innerHTML = '<i data-lucide="loader" class="w-6 h-6 animate-spin mr-3"></i> Tunggu...';
        lucide.createIcons();
        return true; 
    };
</script>

<?php require_once 'includes/footer.php'; ?>
