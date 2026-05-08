<?php
// user/index.php — Dashboard User (Departemen)
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: /TrainingPHP/index.php"); exit;
}
require_once __DIR__ . '/../config/database.php';

$userId = $_SESSION['user_id'];

// Stats for this department
$stmtTotal = $pdo->prepare("SELECT COUNT(*) FROM trainings WHERE user_id = :uid");
$stmtTotal->execute(['uid' => $userId]);
$totalBookings = $stmtTotal->fetchColumn();

$stmtPending = $pdo->prepare("SELECT COUNT(*) FROM trainings WHERE user_id = :uid AND status = 'pending'");
$stmtPending->execute(['uid' => $userId]);
$totalPending = $stmtPending->fetchColumn();

$stmtConfirmed = $pdo->prepare("SELECT COUNT(*) FROM trainings WHERE user_id = :uid AND status = 'confirmed'");
$stmtConfirmed->execute(['uid' => $userId]);
$totalConfirmed = $stmtConfirmed->fetchColumn();

// Recent bookings by this department
$stmtRecent = $pdo->prepare("
    SELECT t.*, r.name as room_name 
    FROM trainings t 
    JOIN rooms r ON t.room_id = r.id
    WHERE t.user_id = :uid 
    ORDER BY t.created_at DESC LIMIT 3
");
$stmtRecent->execute(['uid' => $userId]);
$recentBookings = $stmtRecent->fetchAll();

require_once __DIR__ . '/../includes/layout_top.php';
?>

<div class="space-y-8">
    <!-- Welcome Hero Banner -->
    <div class="relative bg-gradient-to-br from-brand-600 to-blue-700 rounded-2xl p-8 overflow-hidden shadow-lg shadow-blue-200">
        <div class="relative z-10">
            <p class="text-blue-200 text-sm font-semibold mb-1"><?= date('l, d F Y') ?></p>
            <h1 class="text-3xl font-bold text-white">Halo, <?= htmlspecialchars($_SESSION['name']) ?>! 👋</h1>
            <p class="text-blue-100 mt-2 max-w-md">Kelola jadwal pemesanan ruangan dan fasilitas training untuk departemen Anda.</p>
            <a href="book.php" class="mt-5 inline-flex items-center gap-2 bg-white text-brand-600 font-bold px-5 py-2.5 rounded-xl text-sm hover:bg-blue-50 transition-colors shadow-md">
                <i data-lucide="plus-circle" class="w-4 h-4"></i>
                Booking Ruangan Baru
            </a>
        </div>
        <!-- Decorative circles -->
        <div class="absolute -right-16 -top-16 w-64 h-64 bg-white/10 rounded-full"></div>
        <div class="absolute -right-8 -bottom-10 w-40 h-40 bg-white/5 rounded-full"></div>
    </div>

    <!-- My Stats -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-6">
        <div class="bg-white rounded-2xl p-6 border border-gray-100 shadow-sm flex items-center gap-5">
            <div class="bg-blue-50 p-3.5 rounded-xl flex-shrink-0">
                <i data-lucide="clipboard-list" class="w-6 h-6 text-brand-600"></i>
            </div>
            <div>
                <p class="text-sm text-gray-500 font-medium">Total Event Dibuat</p>
                <p class="text-3xl font-bold text-gray-900 mt-1"><?= $totalBookings ?></p>
            </div>
        </div>
        <div class="bg-white rounded-2xl p-6 border border-gray-100 shadow-sm flex items-center gap-5">
            <div class="bg-orange-50 p-3.5 rounded-xl flex-shrink-0">
                <i data-lucide="clock" class="w-6 h-6 text-orange-500"></i>
            </div>
            <div>
                <p class="text-sm text-gray-500 font-medium">Menunggu Approval</p>
                <p class="text-3xl font-bold text-gray-900 mt-1"><?= $totalPending ?></p>
            </div>
        </div>
        <div class="bg-white rounded-2xl p-6 border border-gray-100 shadow-sm flex items-center gap-5">
            <div class="bg-green-50 p-3.5 rounded-xl flex-shrink-0">
                <i data-lucide="check-circle-2" class="w-6 h-6 text-green-600"></i>
            </div>
            <div>
                <p class="text-sm text-gray-500 font-medium">Event Confirmed</p>
                <p class="text-3xl font-bold text-gray-900 mt-1"><?= $totalConfirmed ?></p>
            </div>
        </div>
    </div>

    <!-- My Recent Bookings -->
    <?php if (count($recentBookings) > 0): ?>
    <div>
        <div class="flex items-center justify-between mb-5">
            <h2 class="text-xl font-bold text-gray-900">Event Terbaru Anda</h2>
            <a href="my_bookings.php" class="text-brand-600 text-sm font-bold hover:underline flex items-center gap-1">
                Lihat Semua <i data-lucide="arrow-right" class="w-3 h-3"></i>
            </a>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
            <?php foreach ($recentBookings as $b):
                $statusConfig = [
                    'pending'   => ['bg-orange-50 text-orange-600', 'bg-orange-500', 'Menunggu Approval Admin', 'Pending'],
                    'booked'    => ['bg-yellow-50 text-yellow-600', 'bg-yellow-500', 'Menunggu Upload Peserta', 'Booked'],
                    'confirmed' => ['bg-blue-50 text-blue-600',   'bg-blue-500',   'Selesai / Siap Jalan', 'Confirmed'],
                    'rejected'  => ['bg-red-50 text-red-600',     'bg-red-500',    'Ditolak Admin', 'Rejected'],
                    'cancelled' => ['bg-gray-100 text-gray-500',  'bg-gray-400',   'Dibatalkan', 'Cancelled'],
                ];
                $sc = $statusConfig[$b['status']] ?? $statusConfig['pending'];
            ?>
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden hover:shadow-md transition-shadow flex flex-col">
                <div class="p-6 flex-1">
                    <div class="flex justify-between items-start mb-4">
                        <div class="bg-blue-50 p-3 rounded-xl">
                            <i data-lucide="calendar" class="w-5 h-5 text-brand-600"></i>
                        </div>
                        <span class="<?= $sc[0] ?> text-[10px] font-bold uppercase tracking-wider px-3 py-1.5 rounded-full flex items-center gap-1.5">
                            <span class="w-1.5 h-1.5 <?= $sc[1] ?> rounded-full"></span>
                            <?= $sc[3] ?>
                        </span>
                    </div>
                    <h3 class="font-bold text-gray-900 text-base leading-tight"><?= htmlspecialchars($b['title']) ?></h3>
                    <p class="text-xs text-brand-600 font-semibold mt-1 flex items-center gap-1">
                        <i data-lucide="map-pin" class="w-3 h-3"></i> <?= htmlspecialchars($b['room_name']) ?>
                    </p>
                    <p class="text-xs text-gray-500 mt-3 flex items-center gap-1.5">
                        <i data-lucide="clock" class="w-3.5 h-3.5"></i>
                        <?= date('d M Y, H:i', strtotime($b['start_date'])) ?>
                    </p>
                </div>
                <div class="px-6 py-3 border-t border-gray-50 bg-gray-50/50">
                    <p class="text-xs text-gray-500 font-medium"><?= $sc[2] ?></p>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>document.getElementById('pageTitle').innerText = 'Dashboard';</script>
<?php require_once __DIR__ . '/../includes/layout_bottom.php'; ?>
