<?php
// admin/bookings_manage.php — 2-Step Approval System
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: /TrainingPHP/index.php"); exit;
}
require_once __DIR__ . '/../config/database.php';

// ── POST Handler: Ubah Status Booking ─────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $bid        = (int)$_POST['booking_id'];
    $new_status = $_POST['new_status'] ?? '';

    $allowed = ['approved', 'final', 'cancelled'];
    if ($bid > 0 && in_array($new_status, $allowed)) {
        $pdo->prepare("UPDATE trainings SET status = :status WHERE id = :id")
            ->execute(['status' => $new_status, 'id' => $bid]);
    }
    header("Location: bookings_manage.php?msg=updated"); exit;
}

// Filters
$statusFilter = $_GET['status'] ?? '';
$searchFilter = trim($_GET['search'] ?? '');

$where  = "WHERE 1=1";
$params = [];
if ($statusFilter) { $where .= " AND t.status = :status"; $params['status'] = $statusFilter; }
if ($searchFilter) {
    $where .= " AND (u.name LIKE :q1 OR t.title LIKE :q2)";
    $params['q1'] = "%{$searchFilter}%";
    $params['q2'] = "%{$searchFilter}%";
}

$stmt = $pdo->prepare("
    SELECT t.*,
           u.name as dept_name,
           r.name as room_name,
           (SELECT COUNT(*) FROM participants p WHERE p.training_id = t.id) as participant_count_actual,
           (SELECT COUNT(*) FROM participants p WHERE p.training_id = t.id) +
           COALESCE((SELECT COUNT(*) FROM committees c WHERE c.training_id = t.id), 0) as actual_participants
    FROM trainings t
    JOIN users u ON t.user_id = u.id
    JOIN rooms r ON t.room_id = r.id
    $where ORDER BY t.created_at DESC
");
$stmt->execute($params);
$bookings = $stmt->fetchAll();

// Summary counts
$counts = $pdo->query("SELECT
    COUNT(*) as total,
    SUM(status='pending')  as pending,
    SUM(status='approved') as approved,
    SUM(status='final')    as final,
    SUM(status='cancelled') as cancelled
FROM trainings")->fetch();

// Handle AJAX for participant list
if (isset($_GET['get_participants'])) {
    header('Content-Type: application/json');
    $tid = (int)$_GET['get_participants'];
    try {
        // Ambil Peserta
        $stmtP = $pdo->prepare("SELECT name, department, gender, 'Peserta' as role_type FROM participants WHERE training_id = :id");
        $stmtP->execute(['id' => $tid]);
        $peserta = $stmtP->fetchAll(PDO::FETCH_ASSOC);

        // Ambil Panitia (dengan try-catch khusus jika tabel belum ada)
        $panitia = [];
        try {
            $stmtC = $pdo->prepare("SELECT name, role as department, '-' as gender, 'Panitia' as role_type FROM committees WHERE training_id = :id");
            $stmtC->execute(['id' => $tid]);
            $panitia = $stmtC->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            // Abaikan jika tabel committees belum ada
        }

        $data = array_merge($peserta, $panitia);
        echo json_encode($data);
        exit;
    } catch (Exception $e) {
        echo json_encode([]);
        exit;
    }
}

require_once __DIR__ . '/../includes/layout_top.php';

// Helper: badge config
$statusMap = [
    'draft'     => ['bg-gray-50 text-gray-500',      'bg-gray-400',     'Draft'],
    'pending'   => ['bg-amber-50 text-amber-700',    'bg-amber-500',    'Menunggu ACC 1'],
    'approved'  => ['bg-blue-50 text-blue-700',      'bg-blue-500',     'Sudah ACC, Tunggu H-14'],
    'final'     => ['bg-green-50 text-green-700',    'bg-green-500',    'Final Approved ✓'],
    'cancelled' => ['bg-red-50 text-red-600',        'bg-red-400',      'Dibatalkan'],
];
?>

<div class="space-y-8">
    <div class="flex items-start justify-between flex-wrap gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Approval Booking</h1>
            <p class="text-gray-500 mt-1">Tinjau dan proses pemesanan ruangan oleh Departemen.</p>
        </div>
    </div>

    <!-- Flow Info Banner -->
    <div class="bg-gradient-to-r from-blue-50 to-indigo-50 border border-blue-100 rounded-2xl p-5">
        <h3 class="font-bold text-gray-800 mb-3 flex items-center gap-2 text-sm">
            <i data-lucide="git-branch" class="w-4 h-4 text-brand-600"></i> Alur 2-Tahap ACC
        </h3>
        <div class="flex flex-wrap gap-2 items-center text-xs">
            <div class="flex items-center gap-2 bg-white px-3 py-2 rounded-xl border border-gray-200">
                <span class="w-2 h-2 bg-amber-500 rounded-full"></span>
                <span class="font-bold text-gray-700">1. Pending</span>
                <span class="text-gray-400">User submit Roster & Panitia</span>
            </div>
            <i data-lucide="arrow-right" class="w-4 h-4 text-gray-300"></i>
            <div class="flex items-center gap-2 bg-white px-3 py-2 rounded-xl border border-blue-200">
                <span class="w-2 h-2 bg-blue-500 rounded-full"></span>
                <span class="font-bold text-gray-700">2. ACC Awal</span>
                <span class="text-gray-400">Admin verifikasi & setuju</span>
            </div>
            <i data-lucide="arrow-right" class="w-4 h-4 text-gray-300"></i>
            <div class="flex items-center gap-2 bg-white px-3 py-2 rounded-xl border border-gray-200">
                <span class="w-2 h-2 bg-gray-400 rounded-full"></span>
                <span class="font-bold text-gray-700">3. Menunggu Konfirmasi</span>
                <span class="text-gray-400">Admin klik FINAL ACC kapan pun siap</span>
            </div>
            <i data-lucide="arrow-right" class="w-4 h-4 text-gray-300"></i>
            <div class="flex items-center gap-2 bg-white px-3 py-2 rounded-xl border border-green-200">
                <span class="w-2 h-2 bg-green-500 rounded-full"></span>
                <span class="font-bold text-gray-700">4. Final Approved</span>
                <span class="text-gray-400">Training PASTI jalan</span>
            </div>
        </div>
    </div>

    <?php if (isset($_GET['updated'])): ?>
    <div class="bg-green-50 border border-green-200 text-green-700 px-6 py-4 rounded-2xl flex items-center gap-3">
        <i data-lucide="check-circle" class="w-5 h-5"></i> Status pemesanan berhasil diperbarui.
    </div>
    <?php endif; ?>

    <!-- Summary Tabs -->
    <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
        <?php
        $tabs = [
            ['', 'Semua', $counts['total'], 'gray', 'layers'],
            ['pending',   'Menunggu ACC',   $counts['pending'],   'amber', 'clock'],
            ['approved',  'Sudah ACC',      $counts['approved'],  'blue',  'check-circle'],
            ['final',     'Final Approved', $counts['final'],     'green', 'shield-check'],
            ['cancelled', 'Dibatalkan',     $counts['cancelled'], 'red',   'x-circle'],
        ];
        foreach ($tabs as [$val, $label, $cnt, $clr, $icon]):
            $isActive = $statusFilter === $val;
        ?>
        <a href="?status=<?= $val ?>" class="bg-white <?= $isActive ? "ring-2 ring-{$clr}-500" : '' ?> rounded-2xl p-4 border border-gray-100 shadow-sm hover:shadow-md transition-all flex items-center gap-3">
            <div class="bg-<?= $clr ?>-50 p-2.5 rounded-xl flex-shrink-0">
                <i data-lucide="<?= $icon ?>" class="w-4 h-4 text-<?= $clr ?>-600"></i>
            </div>
            <div>
                <p class="text-xl font-bold text-gray-900"><?= (int)$cnt ?></p>
                <p class="text-xs text-gray-500 font-medium"><?= $label ?></p>
            </div>
        </a>
        <?php endforeach; ?>
    </div>

    <!-- Search -->
    <form method="GET" class="flex gap-3">
        <input type="hidden" name="status" value="<?= htmlspecialchars($statusFilter) ?>">
        <div class="relative flex-1 max-w-sm">
            <input type="text" name="search" value="<?= htmlspecialchars($searchFilter) ?>"
                placeholder="Cari departemen atau pelatihan..."
                class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-gray-200 focus:ring-2 focus:ring-brand-500 outline-none text-sm">
            <i data-lucide="search" class="w-4 h-4 text-gray-400 absolute left-3.5 top-3"></i>
        </div>
        <button class="bg-brand-600 text-white px-5 py-2.5 rounded-xl text-sm font-semibold hover:bg-brand-700 transition-colors">Cari</button>
        <?php if ($statusFilter || $searchFilter): ?>
        <a href="bookings_manage.php" class="bg-gray-100 text-gray-600 px-5 py-2.5 rounded-xl text-sm font-semibold hover:bg-gray-200 transition-colors">Reset</a>
        <?php endif; ?>
    </form>

    <!-- Bookings Table -->
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
        <?php if (count($bookings) > 0): ?>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="bg-gray-50 border-b border-gray-100 text-xs uppercase tracking-wider text-gray-500">
                        <th class="text-left py-4 px-6 font-semibold">Departemen</th>
                        <th class="text-left py-4 px-6 font-semibold">Event Training</th>
                        <th class="text-left py-4 px-6 font-semibold">Ruangan & Waktu</th>
                        <th class="text-left py-4 px-6 font-semibold">Peserta</th>
                        <th class="text-left py-4 px-6 font-semibold">Status</th>
                        <th class="text-left py-4 px-6 font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    <?php foreach ($bookings as $b):
                        [$bdgClass, $dotClass, $bdgLabel] = $statusMap[$b['status']] ?? $statusMap['pending'];
                        $isFinalConfirmed = $b['actual_participants'] > 0;
                    ?>
                    <tr class="hover:bg-gray-50/60 transition-colors align-top">
                        <td class="py-4 px-6">
                            <p class="font-bold text-gray-900"><?= htmlspecialchars($b['dept_name']) ?></p>
                            <p class="text-xs text-gray-400 mt-1">Dibuat: <?= date('d M Y', strtotime($b['created_at'])) ?></p>
                        </td>
                        <td class="py-4 px-6">
                            <p class="font-semibold text-gray-900"><?= htmlspecialchars($b['title']) ?></p>
                            <?php if ($b['request_notes']): ?>
                            <p class="text-[10px] text-orange-600 bg-orange-50 p-1.5 rounded mt-1 line-clamp-2" title="<?= htmlspecialchars($b['request_notes']) ?>">
                                <i data-lucide="message-square" class="w-3 h-3 inline"></i> <?= htmlspecialchars($b['request_notes']) ?>
                            </p>
                            <?php endif; ?>
                        </td>
                        <td class="py-4 px-6">
                            <p class="font-semibold text-brand-600 flex items-center gap-1">
                                <i data-lucide="map-pin" class="w-4 h-4"></i> <?= htmlspecialchars($b['room_name']) ?>
                            </p>
                            <p class="text-xs text-gray-500 mt-1 flex items-center gap-1">
                                <i data-lucide="calendar" class="w-3.5 h-3.5"></i> <?= date('d M Y H:i', strtotime($b['start_date'])) ?>
                            </p>
                            <span class="bg-gray-100 text-gray-600 text-[10px] font-bold px-2 py-0.5 rounded flex items-center gap-1 mt-1 inline-flex">
                                <i data-lucide="layout-template" class="w-3 h-3"></i> L: <?= ucfirst($b['layout']) ?>
                            </span>
                        </td>
                        <td class="py-4 px-6">
                            <button onclick="viewParticipants(<?= $b['id'] ?>, '<?= addslashes($b['title']) ?>')" class="text-left group">
                                <p class="text-sm font-bold text-gray-900 group-hover:text-brand-600 transition-colors">
                                    <?= $b['actual_participants'] ?> Orang
                                </p>
                                <?php if ($b['actual_participants'] > 0): ?>
                                <span class="text-[10px] text-green-600 font-bold bg-green-50 px-2 py-0.5 rounded flex items-center gap-1 w-max mt-1 group-hover:bg-green-100 transition-colors">
                                    <i data-lucide="eye" class="w-3 h-3"></i> Peserta + Panitia
                                </span>
                                <?php else: ?>
                                <span class="text-[10px] text-orange-500 font-bold bg-orange-50 px-2 py-0.5 rounded flex items-center gap-1 w-max mt-1">
                                    <i data-lucide="alert-circle" class="w-3 h-3"></i> Belum ada data
                                </span>
                                <?php endif; ?>
                            </button>
                        </td>
                        <td class="py-4 px-6">
                                        <?php
                                        $statusClasses = [
                                            'pending' => 'bg-amber-50 text-amber-700 border-amber-100',
                                            'approved' => 'bg-blue-50 text-blue-700 border-blue-100',
                                            'final' => 'bg-green-50 text-green-700 border-green-100',
                                            'cancelled' => 'bg-red-50 text-red-700 border-red-100',
                                            'draft' => 'bg-gray-50 text-gray-500 border-gray-100'
                                        ];
                                        $statusLabels = [
                                            'pending' => 'Menunggu ACC 1',
                                            'approved' => 'Initial ACC',
                                            'final' => 'Final Approved',
                                            'cancelled' => 'Cancelled',
                                            'draft' => 'Draft Roster'
                                        ];
                                        $class = $statusClasses[$b['status']] ?? 'bg-gray-50 text-gray-700 border-gray-100';
                                        $label = $statusLabels[$b['status']] ?? $b['status'];
                                        ?>
                                        <span class="px-3 py-1 rounded-full text-[10px] font-bold border <?= $class ?> uppercase tracking-wider">
                                            <?= $label ?>
                                        </span>
                        </td>
                        <td class="py-4 px-6">
                                        <div class="flex items-center gap-2">
                                            <?php if ($b['status'] === 'pending'): ?>
                                                <?php if ($b['participant_count_actual'] > 0): ?>
                                                    <form method="POST" class="inline">
                                                        <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
                                                        <input type="hidden" name="new_status" value="approved">
                                                        <button type="submit" name="update_status" class="bg-brand-600 hover:bg-brand-700 text-white px-3 py-1.5 rounded-lg text-[10px] font-bold flex items-center gap-1 transition-colors">
                                                            <i data-lucide="check" class="w-3 h-3"></i> ACC AWAL
                                                        </button>
                                                    </form>
                                                <?php else: ?>
                                                    <div class="relative group/lock">
                                                        <button disabled class="bg-gray-100 text-gray-400 cursor-not-allowed px-3 py-1.5 rounded-lg text-[10px] font-bold flex items-center gap-1">
                                                            <i data-lucide="lock" class="w-3 h-3"></i> ACC AWAL
                                                        </button>
                                                        <div class="absolute bottom-full left-0 mb-1 hidden group-hover/lock:block bg-gray-800 text-white text-[10px] rounded-lg px-3 py-2 w-48 z-10 shadow-lg">
                                                            User belum isi data peserta &amp; panitia
                                                        </div>
                                                    </div>
                                                <?php endif; ?>
                                            <?php elseif ($b['status'] === 'approved'): ?>
                                                <form method="POST" class="inline">
                                                    <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
                                                    <input type="hidden" name="new_status" value="final">
                                                    <button type="submit" name="update_status" class="bg-green-600 hover:bg-green-700 text-white px-3 py-1.5 rounded-lg text-[10px] font-bold flex items-center gap-1 transition-colors">
                                                        <i data-lucide="shield-check" class="w-3 h-3"></i> FINAL ACC
                                                    </button>
                                                </form>
                                            <?php endif; ?>

                                            <?php if ($b['status'] !== 'cancelled' && $b['status'] !== 'final'): ?>
                                                <form method="POST" class="inline" onsubmit="return confirm('Batalkan booking ini?')">
                                                    <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
                                                    <input type="hidden" name="new_status" value="cancelled">
                                                    <button type="submit" name="update_status" class="bg-white border border-red-200 text-red-500 hover:bg-red-50 px-3 py-1.5 rounded-lg text-[10px] font-bold flex items-center gap-1 transition-colors">
                                                        <i data-lucide="x" class="w-3 h-3"></i> REJECT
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
                <i data-lucide="inbox" class="w-10 h-10 text-gray-300"></i>
            </div>
            <h3 class="text-xl font-bold text-gray-700">Tidak Ada Data</h3>
            <p class="text-gray-400 mt-2 text-sm">Belum ada departemen yang melakukan pemesanan.</p>
        </div>
        <?php endif; ?>
    </div>
</div>

</div>

<!-- Participants Modal -->
<div id="participantsModal" class="fixed inset-0 z-[100] hidden items-center justify-center p-4">
    <div class="absolute inset-0 bg-gray-900/40 backdrop-blur-sm" onclick="closeParticipantsModal()"></div>
    <div class="bg-white rounded-[2rem] w-full max-w-2xl relative z-10 shadow-2xl overflow-hidden flex flex-col max-h-[90vh]">
        <div class="p-6 border-b border-gray-100 flex justify-between items-center bg-gray-50/50">
            <div>
                <h3 id="modalRosterTitle" class="text-lg font-bold text-gray-900">Daftar Peserta & Panitia</h3>
                <p class="text-xs text-gray-500 mt-0.5">Memuat data final yang diunggah departemen...</p>
            </div>
            <button onclick="closeParticipantsModal()" class="p-2 hover:bg-gray-200 rounded-full text-gray-400 transition-colors">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>
        <div class="overflow-y-auto flex-1">
            <table class="w-full text-sm text-left">
                <thead class="bg-white border-b border-gray-100 text-[10px] font-bold text-gray-400 uppercase tracking-widest sticky top-0">
                    <tr>
                        <th class="px-6 py-4">No</th>
                        <th class="px-6 py-4">Nama Lengkap</th>
                        <th class="px-6 py-4">Departemen</th>
                        <th class="px-6 py-4">Status</th>
                    </tr>
                </thead>
                <tbody id="rosterList" class="divide-y divide-gray-50">
                    <!-- Loaded via AJAX -->
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-gray-100 bg-gray-50/30 flex justify-end">
            <button onclick="closeParticipantsModal()" class="px-6 py-2.5 bg-white border border-gray-200 text-gray-700 rounded-xl font-bold text-sm hover:bg-gray-50 transition-colors">Tutup</button>
        </div>
    </div>
</div>

<script>
document.getElementById('pageTitle').innerText = 'Approval Booking';

async function viewParticipants(id, title) {
    const modal = document.getElementById('participantsModal');
    const list = document.getElementById('rosterList');
    document.getElementById('modalRosterTitle').innerText = title;
    
    list.innerHTML = `<tr><td colspan="4" class="p-10 text-center"><div class="flex flex-col items-center gap-3"><div class="w-6 h-6 border-2 border-brand-600 border-t-transparent rounded-full animate-spin"></div><p class="text-gray-400 font-medium">Mengambil data...</p></div></td></tr>`;
    
    modal.classList.remove('hidden');
    modal.classList.add('flex');

    try {
        const res = await fetch(`?get_participants=${id}`);
        const data = await res.json();
        
        if (data.length === 0) {
            list.innerHTML = `<tr><td colspan="4" class="p-10 text-center text-gray-400 font-medium italic">Belum ada data peserta yang diunggah.</td></tr>`;
        } else {
            const peserta = data.filter(p => p.role_type === 'Peserta');
            const panitia = data.filter(p => p.role_type === 'Panitia');
            let rows = '';

            // Section: Peserta
            rows += `<tr class="bg-blue-50"><td colspan="4" class="px-6 py-2 text-[10px] font-bold text-blue-700 uppercase tracking-wider">Peserta (${peserta.length})</td></tr>`;
            if (peserta.length === 0) {
                rows += `<tr><td colspan="4" class="px-6 py-3 text-[11px] text-gray-400 italic">Belum ada peserta.</td></tr>`;
            } else {
                peserta.forEach((p, i) => {
                    rows += `<tr class="hover:bg-gray-50/50 transition-colors">
                        <td class="px-6 py-3 font-mono text-gray-400 text-sm">${i + 1}</td>
                        <td class="px-6 py-3 font-bold text-gray-900 text-sm">${p.name}</td>
                        <td class="px-6 py-3 text-gray-600 text-sm">${p.department || '-'}</td>
                        <td class="px-6 py-3"><span class="px-2 py-0.5 rounded text-[10px] font-bold bg-blue-50 text-blue-600">Peserta</span></td>
                    </tr>`;
                });
            }

            // Section: Panitia
            rows += `<tr class="bg-purple-50"><td colspan="4" class="px-6 py-2 text-[10px] font-bold text-purple-700 uppercase tracking-wider">Panitia (${panitia.length})</td></tr>`;
            if (panitia.length === 0) {
                rows += `<tr><td colspan="4" class="px-6 py-3 text-[11px] text-gray-400 italic">Belum ada panitia.</td></tr>`;
            } else {
                panitia.forEach((p, i) => {
                    rows += `<tr class="hover:bg-gray-50/50 transition-colors">
                        <td class="px-6 py-3 font-mono text-gray-400 text-sm">${i + 1}</td>
                        <td class="px-6 py-3 font-bold text-gray-900 text-sm">${p.name}</td>
                        <td class="px-6 py-3 text-gray-600 text-sm">${p.department || '-'}</td>
                        <td class="px-6 py-3"><span class="px-2 py-0.5 rounded text-[10px] font-bold bg-purple-50 text-purple-600">Panitia</span></td>
                    </tr>`;
                });
            }

            list.innerHTML = rows;
        }
    } catch (e) {
        list.innerHTML = `<tr><td colspan="4" class="p-10 text-center text-red-500 font-bold">Gagal memuat data.</td></tr>`;
    }
}

function closeParticipantsModal() {
    const modal = document.getElementById('participantsModal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}
</script>
<?php require_once __DIR__ . '/../includes/layout_bottom.php'; ?>
