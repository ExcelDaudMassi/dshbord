<?php
// user/complaints.php — Form Pengaduan Fasilitas
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: /TrainingPHP/index.php"); exit;
}
require_once __DIR__ . '/../config/database.php';

$userId = $_SESSION['user_id'];
$msg = $_GET['msg'] ?? '';

// Handle Submit Complaint
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tid = (int)$_POST['training_id'];
    $message = trim($_POST['message'] ?? '');

    if ($tid > 0 && !empty($message)) {
        // Validasi apakah training ini milik user
        $stmtCheck = $pdo->prepare("SELECT id FROM trainings WHERE id = :id AND user_id = :uid");
        $stmtCheck->execute(['id' => $tid, 'uid' => $userId]);

        if ($stmtCheck->rowCount() > 0) {
            $pdo->prepare("INSERT INTO complaints (training_id, message) VALUES (:tid, :msg)")
                ->execute(['tid' => $tid, 'msg' => $message]);
            header("Location: /TrainingPHP/user/complaints.php?msg=sent"); exit;
        }
    }
    header("Location: /TrainingPHP/user/complaints.php?msg=error"); exit;
}

// Get active/confirmed trainings for this user to complain about
$stmtActive = $pdo->prepare("
    SELECT t.id, t.title, r.name as room_name, t.start_date
    FROM trainings t
    JOIN rooms r ON t.room_id = r.id
    WHERE t.user_id = :uid AND t.status IN ('booked', 'confirmed')
    ORDER BY t.start_date DESC
");
$stmtActive->execute(['uid' => $userId]);
$activeTrainings = $stmtActive->fetchAll();

// Get complaint history
$stmtHistory = $pdo->prepare("
    SELECT c.*, t.title, r.name as room_name
    FROM complaints c
    JOIN trainings t ON c.training_id = t.id
    JOIN rooms r ON t.room_id = r.id
    WHERE t.user_id = :uid
    ORDER BY c.created_at DESC
");
$stmtHistory->execute(['uid' => $userId]);
$complaints = $stmtHistory->fetchAll();

require_once __DIR__ . '/../includes/layout_top.php';
?>

<div class="max-w-4xl mx-auto space-y-8">
    <div>
        <h1 class="text-2xl font-bold text-gray-900">Pengaduan Fasilitas</h1>
        <p class="text-gray-500 mt-1">Laporkan kendala fasilitas saat acara berlangsung agar segera ditangani tim Support.</p>
    </div>

    <!-- Alerts -->
    <?php if ($msg === 'sent'): ?>
    <div class="bg-green-50 border border-green-200 text-green-700 px-6 py-4 rounded-2xl flex items-center gap-3">
        <i data-lucide="check-circle" class="w-5 h-5"></i> Pengaduan berhasil dikirim ke tim Admin/Support.
    </div>
    <?php elseif ($msg === 'error'): ?>
    <div class="bg-red-50 border border-red-200 text-red-700 px-6 py-4 rounded-2xl flex items-center gap-3">
        <i data-lucide="alert-circle" class="w-5 h-5"></i> Gagal mengirim pengaduan. Pastikan data diisi lengkap.
    </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
        <!-- Form -->
        <div class="md:col-span-1">
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden sticky top-6">
                <div class="bg-red-50 p-5 border-b border-red-100">
                    <h3 class="font-bold text-red-700 flex items-center gap-2">
                        <i data-lucide="alert-triangle" class="w-5 h-5"></i> Buat Laporan
                    </h3>
                </div>
                <form action="complaints.php" method="POST" class="p-5 space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-400 uppercase mb-2">Pilih Event Training</label>
                        <select name="training_id" required class="w-full bg-gray-50 border border-gray-200 text-gray-900 text-sm rounded-xl focus:ring-red-500 focus:border-red-500 p-3 outline-none font-semibold">
                            <option value="">-- Pilih Event --</option>
                            <?php foreach ($activeTrainings as $t): ?>
                            <option value="<?= $t['id'] ?>"><?= htmlspecialchars($t['title']) ?> (<?= htmlspecialchars($t['room_name']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-400 uppercase mb-2">Detail Masalah</label>
                        <textarea name="message" rows="4" required placeholder="Contoh: AC bocor, proyektor mati, dll..."
                            class="w-full bg-gray-50 border border-gray-200 text-gray-900 text-sm rounded-xl focus:ring-red-500 focus:border-red-500 p-3 outline-none resize-none"></textarea>
                    </div>
                    <button type="submit" class="w-full bg-red-600 hover:bg-red-700 text-white font-bold py-3 rounded-xl transition-all shadow-md shadow-red-100 flex justify-center items-center gap-2">
                        <i data-lucide="send" class="w-4 h-4"></i> Kirim Laporan
                    </button>
                </form>
            </div>
        </div>

        <!-- History -->
        <div class="md:col-span-2 space-y-4">
            <h3 class="font-bold text-gray-800 text-lg">Riwayat Laporan Saya</h3>
            
            <?php if (count($complaints) > 0): ?>
                <?php foreach ($complaints as $c): 
                    $isOpen = $c['status'] === 'open';
                ?>
                <div class="bg-white p-5 rounded-2xl border <?= $isOpen ? 'border-orange-200 shadow-sm' : 'border-gray-100' ?> flex flex-col sm:flex-row gap-4">
                    <div class="bg-<?= $isOpen ? 'orange' : 'green' ?>-50 p-3 rounded-full flex-shrink-0 self-start">
                        <i data-lucide="<?= $isOpen ? 'clock' : 'check-circle' ?>" class="w-6 h-6 text-<?= $isOpen ? 'orange' : 'green' ?>-500"></i>
                    </div>
                    <div class="flex-1">
                        <div class="flex justify-between items-start mb-2">
                            <span class="inline-flex text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded <?= $isOpen ? 'bg-orange-100 text-orange-700' : 'bg-green-100 text-green-700' ?>">
                                <?= $isOpen ? 'Menunggu Penanganan' : 'Terselesaikan' ?>
                            </span>
                            <span class="text-xs text-gray-400"><?= date('d M Y, H:i', strtotime($c['created_at'])) ?></span>
                        </div>
                        <p class="text-sm font-semibold text-gray-900 mb-1"><?= htmlspecialchars($c['title']) ?></p>
                        <p class="text-xs text-gray-500 mb-3"><i data-lucide="map-pin" class="w-3 h-3 inline"></i> <?= htmlspecialchars($c['room_name']) ?></p>
                        <div class="bg-gray-50 p-3 rounded-lg border border-gray-100 text-sm text-gray-700">
                            "<?= nl2br(htmlspecialchars($c['message'])) ?>"
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="text-center py-10 bg-white rounded-2xl border border-gray-100">
                    <i data-lucide="smile" class="w-12 h-12 text-gray-300 mx-auto mb-3"></i>
                    <p class="text-gray-500 font-medium">Belum ada riwayat pengaduan. Semoga semua lancar!</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>document.getElementById('pageTitle').innerText = 'Pengaduan';</script>
<?php require_once __DIR__ . '/../includes/layout_bottom.php'; ?>
