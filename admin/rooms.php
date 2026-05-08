<?php
// admin/rooms.php — Manajemen Master Data Ruangan
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: /TrainingPHP/index.php"); exit;
}
require_once __DIR__ . '/../config/database.php';

// Handle Action
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add') {
        $name = $_POST['name'] ?? '';
        $capacity = (int)($_POST['capacity'] ?? 0);
        $location = $_POST['location'] ?? '';
        $desc = $_POST['description'] ?? '';
        
        $stmt = $pdo->prepare("INSERT INTO rooms (name, capacity, location, description) VALUES (:n, :c, :l, :d)");
        $stmt->execute(['n' => $name, 'c' => $capacity, 'l' => $location, 'd' => $desc]);
        header("Location: /TrainingPHP/admin/rooms.php?msg=added"); exit;
    }
    
    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare("DELETE FROM rooms WHERE id = :id")->execute(['id' => $id]);
        header("Location: /TrainingPHP/admin/rooms.php?msg=deleted"); exit;
    }
}

// Fetch Rooms
$stmt = $pdo->query("
    SELECT r.*, 
        (SELECT COUNT(*) FROM trainings WHERE room_id = r.id AND status NOT IN ('cancelled', 'rejected')) as usage_count 
    FROM rooms r 
    ORDER BY r.name ASC
");
$rooms = $stmt->fetchAll();

require_once __DIR__ . '/../includes/layout_top.php';
?>
<div class="space-y-8">
    <!-- Header -->
    <div class="flex items-start justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Data Ruangan</h1>
            <p class="text-gray-500 mt-1">Kelola daftar ruangan yang tersedia untuk pemesanan.</p>
        </div>
        <button onclick="document.getElementById('modalAddRoom').classList.remove('hidden'); lucide.createIcons();" class="bg-brand-600 hover:bg-brand-700 text-white px-5 py-2.5 rounded-xl font-semibold flex items-center gap-2 transition-all shadow-sm">
            <i data-lucide="plus" class="w-5 h-5"></i>
            Tambah Ruangan
        </button>
    </div>

    <!-- Alert messages -->
    <?php if (isset($_GET['msg'])): 
        $msg = $_GET['msg'];
        $text = $msg === 'added' ? 'Ruangan berhasil ditambahkan.' : ($msg === 'deleted' ? 'Ruangan berhasil dihapus.' : 'Aksi berhasil.');
    ?>
    <div class="bg-green-50 border border-green-200 text-green-700 px-6 py-4 rounded-2xl flex items-center gap-3">
        <i data-lucide="check-circle" class="w-5 h-5"></i> <?= $text ?>
    </div>
    <?php endif; ?>

    <!-- Room Cards Grid -->
    <?php if (count($rooms) > 0): ?>
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <?php foreach ($rooms as $r): ?>
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden flex flex-col group hover:shadow-md transition-shadow">
            <div class="p-6 flex-1">
                <div class="flex justify-between items-start mb-4">
                    <div class="bg-blue-50 p-3 rounded-xl text-brand-600">
                        <i data-lucide="door-open" class="w-6 h-6"></i>
                    </div>
                    <span class="bg-gray-100 text-gray-600 text-[10px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-full">
                        Digunakan: <?= $r['usage_count'] ?>x
                    </span>
                </div>
                <h3 class="text-lg font-bold text-gray-900 mb-1"><?= htmlspecialchars($r['name']) ?></h3>
                <p class="text-sm text-gray-500 flex items-center gap-1.5 mb-3">
                    <i data-lucide="map-pin" class="w-4 h-4 text-gray-400"></i> <?= htmlspecialchars($r['location']) ?>
                </p>
                <div class="flex items-center gap-2 text-sm text-gray-600 bg-gray-50 px-3 py-2 rounded-lg inline-flex font-semibold">
                    <i data-lucide="users" class="w-4 h-4 text-brand-600"></i> Kapasitas: <?= $r['capacity'] ?> Orang
                </div>
                <p class="text-xs text-gray-500 mt-4 leading-relaxed line-clamp-3">
                    <?= htmlspecialchars($r['description'] ?: 'Tidak ada deskripsi fasilitas.') ?>
                </p>
            </div>
            <div class="px-6 py-4 border-t border-gray-50 bg-gray-50/50 flex justify-end gap-2">
                <form method="POST" onsubmit="return confirm('Hapus ruangan ini? Semua data histori pemesanan terkait ruangan ini akan ikut terhapus!');">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= $r['id'] ?>">
                    <button type="submit" class="p-2 rounded-lg text-red-500 hover:bg-red-50 transition-colors" title="Hapus Ruangan">
                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                    </button>
                </form>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php else: ?>
    <!-- Empty State -->
    <div class="bg-white rounded-2xl border-2 border-dashed border-gray-200 p-16 text-center">
        <div class="bg-gray-50 w-20 h-20 rounded-full flex items-center justify-center mx-auto mb-5">
            <i data-lucide="box" class="w-10 h-10 text-gray-300"></i>
        </div>
        <h3 class="text-xl font-bold text-gray-700">Belum Ada Ruangan</h3>
        <p class="text-gray-400 mt-2 text-sm">Tambahkan ruangan baru agar user bisa mulai melakukan pemesanan.</p>
    </div>
    <?php endif; ?>

</div>

<!-- Modal Add Room -->
<div id="modalAddRoom" class="fixed inset-0 z-[100] hidden">
    <div class="absolute inset-0 bg-gray-900/50 backdrop-blur-sm" onclick="document.getElementById('modalAddRoom').classList.add('hidden')"></div>
    <div class="relative min-h-screen flex items-center justify-center p-4">
        <div class="bg-white rounded-[2rem] shadow-2xl w-full max-w-md overflow-hidden transform transition-all">
            <div class="bg-brand-600 p-6 text-white flex justify-between items-center">
                <h3 class="text-xl font-bold">Tambah Ruangan Baru</h3>
                <button onclick="document.getElementById('modalAddRoom').classList.add('hidden')" class="text-white/70 hover:text-white">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>
            <form action="rooms.php" method="POST" class="p-6 space-y-4">
                <input type="hidden" name="action" value="add">
                
                <div>
                    <label class="block text-xs font-bold text-gray-400 uppercase mb-1">Nama Ruangan</label>
                    <input type="text" name="name" required class="w-full px-4 py-3 bg-gray-50 border border-gray-100 rounded-xl focus:ring-2 focus:ring-brand-500 outline-none text-sm font-semibold">
                </div>
                
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-400 uppercase mb-1">Kapasitas (Orang)</label>
                        <input type="number" name="capacity" min="1" required class="w-full px-4 py-3 bg-gray-50 border border-gray-100 rounded-xl focus:ring-2 focus:ring-brand-500 outline-none text-sm font-semibold">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-400 uppercase mb-1">Lokasi</label>
                        <input type="text" name="location" class="w-full px-4 py-3 bg-gray-50 border border-gray-100 rounded-xl focus:ring-2 focus:ring-brand-500 outline-none text-sm font-semibold">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-400 uppercase mb-1">Fasilitas / Deskripsi</label>
                    <textarea name="description" rows="3" class="w-full px-4 py-3 bg-gray-50 border border-gray-100 rounded-xl focus:ring-2 focus:ring-brand-500 outline-none text-sm font-semibold resize-none"></textarea>
                </div>

                <div class="pt-4">
                    <button type="submit" class="w-full bg-brand-600 hover:bg-brand-700 text-white font-bold py-3.5 rounded-xl transition-all shadow-lg shadow-blue-100">
                        Simpan Ruangan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    document.getElementById('pageTitle').innerText = 'Data Ruangan';
</script>
<?php require_once __DIR__ . '/../includes/layout_bottom.php'; ?>
