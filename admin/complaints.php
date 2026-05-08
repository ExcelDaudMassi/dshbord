<?php
// admin/complaints.php — Manajemen Pengaduan
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: /TrainingPHP/index.php"); exit;
}
require_once __DIR__ . '/../config/database.php';

// Handle Resolve
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cid = (int)$_POST['complaint_id'];
    $action = $_POST['action'] ?? '';

    if ($cid > 0 && $action === 'resolve') {
        $pdo->prepare("UPDATE complaints SET status = 'resolved' WHERE id = :id")->execute(['id' => $cid]);
        header("Location: /TrainingPHP/admin/complaints.php?msg=resolved"); exit;
    }
}

// Get all complaints
$stmt = $pdo->query("
    SELECT c.*, t.title, r.name as room_name, u.name as dept_name
    FROM complaints c
    JOIN trainings t ON c.training_id = t.id
    JOIN rooms r ON t.room_id = r.id
    JOIN users u ON t.user_id = u.id
    ORDER BY CASE WHEN c.status = 'open' THEN 0 ELSE 1 END, c.created_at DESC
");
$complaints = $stmt->fetchAll();

require_once __DIR__ . '/../includes/layout_top.php';
?>

<div class="space-y-8">
    <div>
        <h1 class="text-2xl font-bold text-gray-900">Manajemen Pengaduan</h1>
        <p class="text-gray-500 mt-1">Pantau dan tangani kendala fasilitas yang dilaporkan oleh departemen.</p>
    </div>

    <?php if (isset($_GET['msg']) && $_GET['msg'] === 'resolved'): ?>
    <div class="bg-green-50 border border-green-200 text-green-700 px-6 py-4 rounded-2xl flex items-center gap-3">
        <i data-lucide="check-circle" class="w-5 h-5"></i> Pengaduan berhasil ditandai selesai (Resolved).
    </div>
    <?php endif; ?>

    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
        <?php if (count($complaints) > 0): ?>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-gray-50 border-b border-gray-100 text-xs uppercase text-gray-500">
                    <tr>
                        <th class="px-6 py-4 font-bold">Status & Waktu</th>
                        <th class="px-6 py-4 font-bold">Pelapor (Dept)</th>
                        <th class="px-6 py-4 font-bold">Ruangan & Event</th>
                        <th class="px-6 py-4 font-bold">Detail Laporan</th>
                        <th class="px-6 py-4 font-bold text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    <?php foreach ($complaints as $c): 
                        $isOpen = $c['status'] === 'open';
                    ?>
                    <tr class="hover:bg-gray-50 transition-colors <?= $isOpen ? 'bg-orange-50/30' : '' ?>">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <?php if ($isOpen): ?>
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded bg-orange-100 text-orange-700 text-[10px] font-bold uppercase">
                                <span class="w-1.5 h-1.5 bg-orange-500 rounded-full animate-pulse"></span> Open
                            </span>
                            <?php else: ?>
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded bg-green-100 text-green-700 text-[10px] font-bold uppercase">
                                <i data-lucide="check" class="w-3 h-3"></i> Resolved
                            </span>
                            <?php endif; ?>
                            <div class="text-[10px] text-gray-400 font-semibold mt-2">
                                <?= date('d M Y, H:i', strtotime($c['created_at'])) ?>
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            <span class="font-bold text-gray-900"><?= htmlspecialchars($c['dept_name']) ?></span>
                        </td>
                        <td class="px-6 py-4">
                            <p class="font-semibold text-brand-600 flex items-center gap-1">
                                <i data-lucide="map-pin" class="w-3.5 h-3.5"></i> <?= htmlspecialchars($c['room_name']) ?>
                            </p>
                            <p class="text-xs text-gray-500 mt-1 w-48 truncate" title="<?= htmlspecialchars($c['title']) ?>">
                                <?= htmlspecialchars($c['title']) ?>
                            </p>
                        </td>
                        <td class="px-6 py-4 w-1/3">
                            <p class="text-gray-700 text-sm italic border-l-2 border-gray-200 pl-3">
                                "<?= nl2br(htmlspecialchars($c['message'])) ?>"
                            </p>
                        </td>
                        <td class="px-6 py-4 text-right">
                            <?php if ($isOpen): ?>
                            <form method="POST" onsubmit="return confirm('Tandai masalah ini sudah terselesaikan?');">
                                <input type="hidden" name="complaint_id" value="<?= $c['id'] ?>">
                                <input type="hidden" name="action" value="resolve">
                                <button type="submit" class="bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded-lg text-xs font-bold transition-all shadow-sm">
                                    Mark as Resolved
                                </button>
                            </form>
                            <?php else: ?>
                            <span class="text-gray-400 text-xs font-semibold">Selesai</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div class="p-16 text-center">
            <i data-lucide="smile" class="w-12 h-12 text-gray-300 mx-auto mb-3"></i>
            <h3 class="text-xl font-bold text-gray-700">Tidak ada pengaduan</h3>
            <p class="text-gray-400 mt-1 text-sm">Semua fasilitas berjalan dengan lancar.</p>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>document.getElementById('pageTitle').innerText = 'Pengaduan';</script>
<?php require_once __DIR__ . '/../includes/layout_bottom.php'; ?>
