<?php
// admin/trainings.php — Halaman daftar & manajemen training
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php"); exit;
}
require_once '../config/database.php';

// Handle actions: delete, toggle status
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';

    if ($action === 'delete' && $id > 0) {
        $pdo->prepare("DELETE FROM trainings WHERE id = :id")->execute(['id' => $id]);
        header("Location: trainings.php?msg=deleted"); exit;
    }
    if ($action === 'publish' && $id > 0) {
        $pdo->prepare("UPDATE trainings SET status = 'published' WHERE id = :id")->execute(['id' => $id]);
        header("Location: trainings.php?msg=published"); exit;
    }
    if ($action === 'draft' && $id > 0) {
        $pdo->prepare("UPDATE trainings SET status = 'draft' WHERE id = :id")->execute(['id' => $id]);
        header("Location: trainings.php?msg=drafted"); exit;
    }
    if ($action === 'complete' && $id > 0) {
        $pdo->prepare("UPDATE trainings SET status = 'completed' WHERE id = :id")->execute(['id' => $id]);
        header("Location: trainings.php?msg=completed"); exit;
    }
}

$statusFilter = $_GET['status'] ?? '';
$where = $statusFilter ? "WHERE t.status = :s" : "";
$params = $statusFilter ? ['s' => $statusFilter] : [];

$stmt = $pdo->prepare("
    SELECT t.*, c.name as category_name,
        (SELECT COUNT(*) FROM bookings WHERE training_id = t.id AND status NOT IN ('rejected','cancelled')) as total_bookings
    FROM trainings t
    LEFT JOIN categories c ON t.category_id = c.id
    $where
    ORDER BY t.created_at DESC
");
$stmt->execute($params);
$trainings = $stmt->fetchAll();

$counts = $pdo->query("
    SELECT 
        COUNT(*) as total,
        SUM(status='published') as published,
        SUM(status='draft') as draft,
        SUM(status='completed') as completed
    FROM trainings
")->fetch();

require_once '../includes/layout_top.php';
?>
<div class="space-y-8">

    <!-- Page Header -->
    <div class="flex items-start justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Kelola Pelatihan</h1>
            <p class="text-gray-500 mt-1">Tambah, edit, dan atur status program pelatihan.</p>
        </div>
        <a href="training_form.php" class="bg-brand-600 hover:bg-brand-700 text-white px-5 py-2.5 rounded-xl font-semibold flex items-center gap-2 transition-all shadow-sm">
            <i data-lucide="plus" class="w-5 h-5"></i>
            Tambah Training
        </a>
    </div>

    <!-- Alert messages -->
    <?php
    $msgs = [
        'created'   => ['green', '✓ Training baru berhasil ditambahkan.'],
        'updated'   => ['green', '✓ Training berhasil diperbarui.'],
        'deleted'   => ['red',   '✓ Training berhasil dihapus.'],
        'published' => ['green', '✓ Training berhasil dipublikasikan ke user.'],
        'drafted'   => ['orange','✓ Training dikembalikan ke status Draft.'],
        'completed' => ['blue',  '✓ Training ditandai sebagai Selesai.'],
    ];
    $msg = $_GET['msg'] ?? '';
    if (isset($msgs[$msg])): [$color, $text] = $msgs[$msg]; ?>
    <div class="bg-<?= $color ?>-50 border border-<?= $color ?>-200 text-<?= $color ?>-700 px-6 py-4 rounded-2xl flex items-center gap-3">
        <i data-lucide="info" class="w-5 h-5"></i> <?= $text ?>
    </div>
    <?php endif; ?>

    <!-- Status Filter Tabs -->
    <div class="flex gap-3 flex-wrap">
        <?php
        $tabs = [
            [''          , "Semua ({$counts['total']})",       'gray'],
            ['published' , "Published ({$counts['published']})", 'green'],
            ['draft'     , "Draft ({$counts['draft']})",       'orange'],
            ['completed' , "Selesai ({$counts['completed']})", 'blue'],
        ];
        foreach ($tabs as [$val, $label, $clr]):
            $isActive = $statusFilter === $val;
        ?>
        <a href="?status=<?= $val ?>"
           class="px-4 py-2 rounded-xl text-sm font-semibold border transition-all <?= $isActive ? "bg-{$clr}-600 text-white border-{$clr}-600" : "bg-white text-gray-500 border-gray-200 hover:border-gray-300" ?>">
            <?= $label ?>
        </a>
        <?php endforeach; ?>
    </div>

    <!-- Trainings Table -->
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
        <?php if (count($trainings) > 0): ?>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="bg-gray-50 border-b border-gray-100 text-xs uppercase tracking-wider text-gray-500">
                        <th class="text-left py-4 px-6 font-semibold">Pelatihan</th>
                        <th class="text-left py-4 px-6 font-semibold">Kategori</th>
                        <th class="text-left py-4 px-6 font-semibold">Tanggal</th>
                        <th class="text-center py-4 px-6 font-semibold">Kapasitas</th>
                        <th class="text-left py-4 px-6 font-semibold">Harga</th>
                        <th class="text-left py-4 px-6 font-semibold">Status</th>
                        <th class="text-left py-4 px-6 font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    <?php foreach ($trainings as $t):
                        $sBadge = [
                            'published' => 'bg-green-50 text-green-600',
                            'draft'     => 'bg-orange-50 text-orange-600',
                            'completed' => 'bg-blue-50 text-blue-600',
                        ][$t['status']] ?? 'bg-gray-50 text-gray-500';
                        $sLabel = ['published' => 'Published', 'draft' => 'Draft', 'completed' => 'Selesai'][$t['status']] ?? $t['status'];
                        $fillPct = $t['capacity'] > 0 ? min(100, round(($t['total_bookings'] / $t['capacity']) * 100)) : 0;
                    ?>
                    <tr class="hover:bg-gray-50/70 transition-colors">
                        <td class="py-4 px-6">
                            <p class="font-semibold text-gray-900"><?= htmlspecialchars($t['title']) ?></p>
                            <p class="text-xs text-gray-400 mt-0.5"><?= htmlspecialchars($t['instructor'] ?? '-') ?></p>
                        </td>
                        <td class="py-4 px-6">
                            <span class="text-xs bg-blue-50 text-brand-600 font-semibold px-2.5 py-1 rounded-full">
                                <?= htmlspecialchars($t['category_name'] ?? '-') ?>
                            </span>
                        </td>
                        <td class="py-4 px-6 text-gray-600">
                            <p><?= date('d M Y', strtotime($t['start_date'])) ?></p>
                            <p class="text-xs text-gray-400">s/d <?= date('d M Y', strtotime($t['end_date'])) ?></p>
                        </td>
                        <td class="py-4 px-6">
                            <div class="flex flex-col items-center gap-1.5">
                                <span class="text-sm font-bold text-gray-900"><?= $t['total_bookings'] ?>/<?= $t['capacity'] ?></span>
                                <div class="w-20 bg-gray-100 rounded-full h-1.5">
                                    <div class="h-1.5 rounded-full <?= $fillPct >= 80 ? 'bg-red-400' : 'bg-brand-600' ?>" style="width:<?= $fillPct ?>%"></div>
                                </div>
                            </div>
                        </td>
                        <td class="py-4 px-6 font-semibold text-gray-900">Rp <?= number_format($t['price'], 0, ',', '.') ?></td>
                        <td class="py-4 px-6">
                            <span class="inline-flex text-xs font-bold px-3 py-1.5 rounded-full <?= $sBadge ?>"><?= $sLabel ?></span>
                        </td>
                        <td class="py-4 px-6">
                            <div class="flex items-center gap-2 flex-wrap">
                                <a href="training_form.php?id=<?= $t['id'] ?>" class="p-2 rounded-lg bg-blue-50 hover:bg-blue-100 text-brand-600 transition-colors" title="Edit">
                                    <i data-lucide="pencil" class="w-4 h-4"></i>
                                </a>
                                <?php if ($t['status'] === 'draft'): ?>
                                <form method="POST" class="inline">
                                    <input type="hidden" name="id" value="<?= $t['id'] ?>">
                                    <input type="hidden" name="action" value="publish">
                                    <button type="submit" class="p-2 rounded-lg bg-green-50 hover:bg-green-100 text-green-600 transition-colors" title="Publish">
                                        <i data-lucide="globe" class="w-4 h-4"></i>
                                    </button>
                                </form>
                                <?php elseif ($t['status'] === 'published'): ?>
                                <form method="POST" class="inline">
                                    <input type="hidden" name="id" value="<?= $t['id'] ?>">
                                    <input type="hidden" name="action" value="draft">
                                    <button type="submit" class="p-2 rounded-lg bg-orange-50 hover:bg-orange-100 text-orange-600 transition-colors" title="Kembali ke Draft">
                                        <i data-lucide="archive" class="w-4 h-4"></i>
                                    </button>
                                </form>
                                <form method="POST" class="inline">
                                    <input type="hidden" name="id" value="<?= $t['id'] ?>">
                                    <input type="hidden" name="action" value="complete">
                                    <button type="submit" class="p-2 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-600 transition-colors" title="Tandai Selesai">
                                        <i data-lucide="check-check" class="w-4 h-4"></i>
                                    </button>
                                </form>
                                <?php endif; ?>
                                <?php if ($t['total_bookings'] == 0): ?>
                                <form method="POST" class="inline" onsubmit="return confirm('Hapus training ini?')">
                                    <input type="hidden" name="id" value="<?= $t['id'] ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <button type="submit" class="p-2 rounded-lg bg-red-50 hover:bg-red-100 text-red-600 transition-colors" title="Hapus">
                                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                                    </button>
                                </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div class="p-16 text-center">
            <div class="bg-gray-50 w-20 h-20 rounded-full flex items-center justify-center mx-auto mb-5">
                <i data-lucide="book-open" class="w-10 h-10 text-gray-300"></i>
            </div>
            <h3 class="text-xl font-bold text-gray-700">Belum Ada Pelatihan</h3>
            <p class="text-gray-400 mt-2 text-sm">Klik tombol "Tambah Training" untuk membuat program pelatihan pertama.</p>
            <a href="training_form.php" class="mt-5 inline-flex items-center gap-2 bg-brand-600 text-white font-bold px-5 py-2.5 rounded-xl text-sm hover:bg-brand-700 transition-colors">
                <i data-lucide="plus" class="w-4 h-4"></i> Tambah Training
            </a>
        </div>
        <?php endif; ?>
    </div>
</div>
<script>document.getElementById('pageTitle').innerText = 'Kelola Pelatihan';</script>
<?php require_once '../includes/layout_bottom.php'; ?>
