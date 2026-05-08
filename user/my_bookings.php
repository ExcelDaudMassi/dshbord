<?php
// user/my_bookings.php — Riwayat Event Training Departemen
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: /TrainingPHP/index.php"); exit;
}
require_once __DIR__ . '/../config/database.php';

$userId = $_SESSION['user_id'];
$msg = $_GET['msg'] ?? '';

// Handle Upload Excel/CSV
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['file_peserta'])) {
    $tid = (int)$_POST['training_id'];
    $file = $_FILES['file_peserta'];
    
    // Verifikasi kepemilikan dan status
    $stmtCheck = $pdo->prepare("SELECT id FROM trainings WHERE id = :id AND user_id = :uid AND status = 'booked'");
    $stmtCheck->execute(['id' => $tid, 'uid' => $userId]);
    
    if ($stmtCheck->rowCount() > 0 && $file['error'] == 0) {
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if ($ext === 'csv') {
            // Proses CSV langsung
            if (($handle = fopen($file['tmp_name'], "r")) !== FALSE) {
                $row = 0;
                $pdo->beginTransaction();
                try {
                    // Hapus data lama jika ada
                    $pdo->prepare("DELETE FROM participants WHERE training_id = :tid")->execute(['tid' => $tid]);
                    $stmtInsert = $pdo->prepare("INSERT INTO participants (training_id, name, gender) VALUES (:tid, :n, :g)");
                    
                    while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
                        $row++;
                        if ($row == 1) continue; // Skip header (No, Nama, Gender)
                        
                        $nama = trim($data[1] ?? '');
                        $gender = trim($data[2] ?? '');
                        if (!empty($nama)) {
                            $gender = ($gender === 'P' || strtolower($gender) === 'perempuan') ? 'P' : 'L';
                            $stmtInsert->execute(['tid' => $tid, 'n' => $nama, 'g' => $gender]);
                        }
                    }
                    fclose($handle);
                    
                    // Catat ke uploads
                    $fileName = time() . '_' . basename($file['name']);
                    // Dalam implementasi nyata, move_uploaded_file() digunakan di sini.
                    $pdo->prepare("INSERT INTO uploads (training_id, file_name) VALUES (:tid, :fn)")->execute(['tid' => $tid, 'fn' => $fileName]);
                    
                    $pdo->commit();
                    header("Location: /TrainingPHP/user/my_bookings.php?msg=uploaded"); exit;
                } catch (Exception $e) {
                    $pdo->rollBack();
                    header("Location: /TrainingPHP/user/my_bookings.php?msg=error_parse"); exit;
                }
            }
        } else {
            header("Location: /TrainingPHP/user/my_bookings.php?msg=invalid_format"); exit;
        }
    }
}

// Ambil data event
$stmt = $pdo->prepare("
    SELECT t.*, r.name as room_name,
           (SELECT COUNT(*) FROM participants WHERE training_id = t.id) as uploaded_count
    FROM trainings t
    JOIN rooms r ON t.room_id = r.id
    WHERE t.user_id = :uid ORDER BY t.created_at DESC
");
$stmt->execute(['uid' => $userId]);
$bookings = $stmt->fetchAll();

$statusMap = [
    'draft'     => ['bg-gray-50 text-gray-500',    'Draft',                       'file-text',   'Silakan lengkapi data peserta & panitia untuk diajukan ke Admin.'],
    'pending'   => ['bg-amber-50 text-amber-700',  'Isi Data & Tunggu ACC Admin', 'clock',       'Silakan isi data peserta & panitia. Setelah selesai, Admin akan melakukan ACC.'],
    'approved'  => ['bg-blue-50 text-blue-700',    'ACC 1 Selesai — Tunggu Final', 'check-circle','Booking sudah di-ACC Admin. Anda masih bisa memperbarui data peserta & panitia.'],
    'final'     => ['bg-green-50 text-green-700',  'Final Approved ✓',             'shield-check','Training PASTI dijalankan. Semua data telah dikonfirmasi Admin.'],
    'cancelled' => ['bg-red-50 text-red-600',      'Dibatalkan',                  'x-circle',   'Pemesanan ini dibatalkan atau ditolak oleh Admin.'],
];

require_once __DIR__ . '/../includes/layout_top.php';
?>

<div class="space-y-8">
    <div>
        <h1 class="text-2xl font-bold text-gray-900">Riwayat Event Training</h1>
        <p class="text-gray-500 mt-1">Pantau status pemesanan ruangan dan lengkapi data peserta.</p>
    </div>

    <!-- Alerts -->
    <?php if ($msg === 'booked' || $msg === 'submitted'): ?>
    <div class="bg-green-50 border border-green-200 text-green-700 px-6 py-4 rounded-2xl flex items-center gap-3">
        <i data-lucide="check-circle" class="w-5 h-5"></i> Data peserta & panitia berhasil dikirim. Menunggu persetujuan Admin.
    </div>
    <?php elseif ($msg === 'confirmed'): ?>
    <div class="bg-blue-50 border border-blue-200 text-blue-700 px-6 py-4 rounded-2xl flex items-center gap-3">
        <i data-lucide="shield-check" class="w-5 h-5"></i> Konfirmasi final berhasil disimpan!
    </div>
    <?php elseif ($msg === 'invalid_format'): ?>
    <div class="bg-red-50 border border-red-200 text-red-700 px-6 py-4 rounded-2xl flex items-center gap-3">
        <i data-lucide="alert-circle" class="w-5 h-5"></i> Format file salah. Harap gunakan file .CSV
    </div>
    <?php endif; ?>

    <!-- Flow Guide -->
    <div class="bg-gradient-to-r from-blue-50 to-indigo-50 border border-blue-100 rounded-2xl p-5">
        <p class="text-sm font-bold text-gray-700 mb-3 flex items-center gap-2">
            <i data-lucide="info" class="w-4 h-4 text-brand-600"></i> Alur Pemesanan
        </p>
        <div class="flex flex-wrap gap-2 items-center text-xs">
            <div class="flex items-center gap-1.5 bg-white px-3 py-2 rounded-lg border border-gray-200">
                <span class="w-2 h-2 bg-gray-400 rounded-full"></span><span class="font-semibold">1. Booking Ruangan</span>
            </div>
            <i data-lucide="chevron-right" class="w-4 h-4 text-gray-300"></i>
            <div class="flex items-center gap-1.5 bg-white px-3 py-2 rounded-lg border border-amber-200">
                <span class="w-2 h-2 bg-amber-500 rounded-full"></span><span class="font-semibold">2. Menunggu ACC Admin</span>
            </div>
            <i data-lucide="chevron-right" class="w-4 h-4 text-gray-300"></i>
            <div class="flex items-center gap-1.5 bg-white px-3 py-2 rounded-lg border border-blue-200">
                <span class="w-2 h-2 bg-blue-500 rounded-full"></span><span class="font-semibold">3. Isi Peserta & Panitia</span>
            </div>
            <i data-lucide="chevron-right" class="w-4 h-4 text-gray-300"></i>
            <div class="flex items-center gap-1.5 bg-white px-3 py-2 rounded-lg border border-green-200">
                <span class="w-2 h-2 bg-green-500 rounded-full"></span><span class="font-semibold">4. Final ACC</span>
            </div>
        </div>
    </div>

    <?php if (count($bookings) > 0): ?>
    <div class="space-y-5">
        <?php foreach ($bookings as $b):
            [$bdgClass, $bdgLabel, $bdgIcon, $infoText] = $statusMap[$b['status']] ?? $statusMap['pending'];
            // Tombol isi form tampil untuk pending (belum acc) DAN approved (sudah acc 1)
            $canFillForm = in_array($b['status'], ['draft', 'pending', 'approved']);
        ?>
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden flex flex-col md:flex-row">
            <!-- Info Section -->
            <div class="p-6 border-b md:border-b-0 md:border-r border-gray-50 flex-1">
                <div class="flex justify-between items-start mb-4">
                    <span class="inline-flex items-center gap-1.5 text-xs font-bold px-3 py-1.5 rounded-full <?= $bdgClass ?>">
                        <i data-lucide="<?= $bdgIcon ?>" class="w-3 h-3"></i> <?= $bdgLabel ?>
                    </span>
                    <span class="text-xs text-gray-400 font-semibold">Tgl Buat: <?= date('d M Y', strtotime($b['created_at'])) ?></span>
                </div>
                
                <h3 class="font-bold text-gray-900 text-xl"><?= htmlspecialchars($b['title']) ?></h3>
                
                <div class="flex flex-wrap gap-4 mt-3">
                    <span class="text-sm font-semibold text-brand-600 flex items-center gap-1.5">
                        <i data-lucide="map-pin" class="w-4 h-4"></i> <?= htmlspecialchars($b['room_name']) ?>
                    </span>
                    <span class="text-sm text-gray-600 flex items-center gap-1.5">
                        <i data-lucide="calendar" class="w-4 h-4 text-gray-400"></i> <?= date('d M Y, H:i', strtotime($b['start_date'])) ?>
                    </span>
                    <span class="text-sm text-gray-600 flex items-center gap-1.5">
                        <i data-lucide="users" class="w-4 h-4 text-gray-400"></i> Kapasitas: <?= $b['participant_count'] ?> Org
                    </span>
                </div>
                
                <?php if ($b['request_notes'] || $b['status'] == 'rejected'): ?>
                <div class="mt-4 p-3 rounded-lg <?= $b['status'] == 'rejected' ? 'bg-red-50 text-red-700' : 'bg-gray-50 text-gray-600' ?> text-xs font-medium">
                    <span class="font-bold uppercase tracking-wider text-[10px] block mb-1">Catatan:</span>
                    <?= nl2br(htmlspecialchars($b['request_notes'])) ?>
                </div>
                <?php endif; ?>
            </div>

            <!-- Action Section -->
            <div class="p-6 bg-gray-50/50 w-full md:w-80 flex flex-col justify-center gap-3">
                <p class="text-xs text-gray-500 text-center"><?= $infoText ?></p>

                <?php if ($canFillForm): ?>
                    <a href="final_confirmation.php?id=<?= $b['id'] ?>" class="w-full bg-[#0f2e8a] hover:bg-[#0a2060] text-white px-4 py-3 rounded-xl font-bold flex justify-center items-center gap-2 transition-colors">
                        <i data-lucide="clipboard-list" class="w-4 h-4"></i>
                        <?= $b['status'] === 'pending' ? 'Isi Peserta & Panitia' : 'Update Peserta & Panitia' ?>
                    </a>
                    <?php if ($b['uploaded_count'] > 0): ?>
                    <p class="text-[10px] text-center text-green-600 font-bold">
                        ✓ <?= $b['uploaded_count'] ?> peserta sudah terisi
                    </p>
                    <?php endif; ?>

                <?php elseif ($b['status'] === 'final'): ?>
                    <div class="bg-green-50 border border-green-200 p-4 rounded-xl text-center">
                        <i data-lucide="shield-check" class="w-8 h-8 text-green-500 mx-auto mb-2"></i>
                        <h4 class="font-bold text-gray-900 text-sm">Training Terkonfirmasi</h4>
                        <p class="text-[10px] text-gray-400 mt-1"><?= $b['uploaded_count'] ?> peserta terdaftar.</p>
                    </div>

                <?php else: ?>
                    <div class="text-center">
                        <div class="w-12 h-12 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-2">
                            <i data-lucide="lock" class="w-5 h-5 text-gray-400"></i>
                        </div>
                        <p class="text-[10px] text-gray-400 font-bold uppercase tracking-wider">Tidak ada aksi tersedia</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php else: ?>
    <div class="p-16 text-center bg-white rounded-2xl border-2 border-dashed border-gray-200">
        <div class="bg-gray-50 w-20 h-20 rounded-full flex items-center justify-center mx-auto mb-5">
            <i data-lucide="inbox" class="w-10 h-10 text-gray-300"></i>
        </div>
        <h3 class="text-xl font-bold text-gray-700">Belum Ada Riwayat</h3>
        <p class="text-gray-400 mt-2 text-sm">Departemen Anda belum pernah melakukan pemesanan ruangan.</p>
        <a href="book.php" class="inline-block mt-4 text-brand-600 font-bold hover:underline">Booking Sekarang</a>
    </div>
    <?php endif; ?>
</div>

<script>document.getElementById('pageTitle').innerText = 'My Bookings';</script>
<?php require_once __DIR__ . '/../includes/layout_bottom.php'; ?>
