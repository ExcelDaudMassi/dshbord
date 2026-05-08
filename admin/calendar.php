<?php
// admin/calendar.php — Jadwal Mingguan & Harian
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php"); exit;
}
require_once '../config/database.php';
require_once '../includes/layout_top.php';

$view = $_GET['view'] ?? 'weekly'; // weekly or daily
$dateParam = $_GET['date'] ?? date('Y-m-d'); // Default today
$baseTimestamp = strtotime($dateParam);

// Function to get trainings in a date range
function getTrainings($pdo, $startDt, $endDt) {
    $stmt = $pdo->prepare("
        SELECT id, title, location, start_date, end_date, status 
        FROM trainings 
        WHERE status != 'completed' 
        AND start_date <= :end_dt AND end_date >= :start_dt
        ORDER BY start_date ASC
    ");
    $stmt->execute(['start_dt' => $startDt, 'end_dt' => $endDt]);
    return $stmt->fetchAll();
}

$rooms = ['Ruang 1', 'Ruang 2', 'Ruang 3', 'Ruang 4', 'Ruang 5', 'Ruang 6', 'Ruang 7'];

?>

<div class="space-y-6">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Jadwal Training</h1>
            <p class="text-gray-500 mt-1">Pantau penggunaan ruangan dan jadwal pelatihan yang berjalan.</p>
        </div>
        
        <!-- View Toggle & Date Navigation -->
        <div class="flex items-center gap-3 bg-white p-1.5 rounded-xl border border-gray-200 shadow-sm">
            <div class="flex bg-gray-100 rounded-lg p-1">
                <a href="?view=weekly&date=<?= $dateParam ?>" class="px-4 py-1.5 rounded-md text-sm font-semibold transition-all <?= $view === 'weekly' ? 'bg-white text-brand-600 shadow-sm' : 'text-gray-500 hover:text-gray-900' ?>">Mingguan</a>
                <a href="?view=daily&date=<?= $dateParam ?>" class="px-4 py-1.5 rounded-md text-sm font-semibold transition-all <?= $view === 'daily' ? 'bg-white text-brand-600 shadow-sm' : 'text-gray-500 hover:text-gray-900' ?>">Harian</a>
            </div>
            <div class="h-6 w-px bg-gray-200"></div>
            <div class="flex items-center gap-2 pr-2">
                <?php
                    $prevDate = date('Y-m-d', strtotime($view === 'weekly' ? '-1 week' : '-1 day', $baseTimestamp));
                    $nextDate = date('Y-m-d', strtotime($view === 'weekly' ? '+1 week' : '+1 day', $baseTimestamp));
                ?>
                <a href="?view=<?= $view ?>&date=<?= $prevDate ?>" class="p-1.5 rounded-lg hover:bg-gray-100 text-gray-600"><i data-lucide="chevron-left" class="w-4 h-4"></i></a>
                <input type="date" value="<?= $dateParam ?>" class="text-sm font-bold text-gray-800 bg-transparent outline-none border-none cursor-pointer" onchange="window.location.href='?view=<?= $view ?>&date='+this.value">
                <a href="?view=<?= $view ?>&date=<?= $nextDate ?>" class="p-1.5 rounded-lg hover:bg-gray-100 text-gray-600"><i data-lucide="chevron-right" class="w-4 h-4"></i></a>
            </div>
        </div>
    </div>

    <?php if ($view === 'weekly'): 
        // Calculate start (Monday) and end (Sunday) of the selected week
        $dayOfWeek = date('w', $baseTimestamp);
        $offset = $dayOfWeek == 0 ? 6 : $dayOfWeek - 1; // 0 is Sunday, make Monday=0, Sunday=6
        $startOfWeek = date('Y-m-d 00:00:00', strtotime("-$offset days", $baseTimestamp));
        $endOfWeek = date('Y-m-d 23:59:59', strtotime("+6 days", strtotime($startOfWeek)));
        
        $weekTrainings = getTrainings($pdo, $startOfWeek, $endOfWeek);
    ?>
    <!-- WEEKLY VIEW -->
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-gray-50 bg-gray-50/50">
            <h2 class="font-bold text-gray-800">
                Minggu Ini: <?= date('d M Y', strtotime($startOfWeek)) ?> - <?= date('d M Y', strtotime($endOfWeek)) ?>
            </h2>
        </div>
        <div class="grid grid-cols-1 lg:grid-cols-7 divide-y lg:divide-y-0 lg:divide-x divide-gray-100">
            <?php 
            for($i=0; $i<7; $i++): 
                $currentDayDt = date('Y-m-d', strtotime("+$i days", strtotime($startOfWeek)));
                $isToday = $currentDayDt === date('Y-m-d');
            ?>
            <div class="min-h-[400px] flex flex-col <?= $isToday ? 'bg-blue-50/30' : '' ?>">
                <!-- Day Header -->
                <div class="p-3 text-center border-b border-gray-100 <?= $isToday ? 'bg-blue-50/80 border-blue-100' : 'bg-gray-50/50' ?>">
                    <p class="text-xs font-bold uppercase tracking-wider <?= $isToday ? 'text-brand-600' : 'text-gray-500' ?>"><?= date('l', strtotime($currentDayDt)) ?></p>
                    <p class="text-2xl font-bold <?= $isToday ? 'text-brand-700' : 'text-gray-900' ?>"><?= date('d', strtotime($currentDayDt)) ?></p>
                </div>
                <!-- Day Content -->
                <div class="flex-1 p-2 space-y-2">
                    <?php 
                    $hasTraining = false;
                    foreach ($weekTrainings as $t): 
                        $t_start = date('Y-m-d', strtotime($t['start_date']));
                        $t_end = date('Y-m-d', strtotime($t['end_date']));
                        // Check if this training overlaps with current day
                        if ($currentDayDt >= $t_start && $currentDayDt <= $t_end):
                            $hasTraining = true;
                            $isStart = $currentDayDt === $t_start;
                            $isEnd = $currentDayDt === $t_end;
                    ?>
                        <div class="bg-white border <?= $t['status'] === 'published' ? 'border-brand-200 shadow-sm shadow-blue-50' : 'border-orange-200' ?> rounded-xl p-2.5 hover:shadow-md transition-shadow relative overflow-hidden group">
                            <?php if ($t['status'] === 'draft'): ?>
                                <div class="absolute top-0 right-0 w-2 h-2 bg-orange-400 rounded-bl-md"></div>
                            <?php else: ?>
                                <div class="absolute top-0 left-0 w-1 h-full bg-brand-500"></div>
                            <?php endif; ?>
                            
                            <p class="text-xs font-bold text-gray-900 leading-tight mb-1"><?= htmlspecialchars($t['title']) ?></p>
                            <p class="text-[10px] text-gray-500 flex items-center gap-1 mb-1">
                                <i data-lucide="map-pin" class="w-3 h-3"></i> <?= htmlspecialchars($t['location'] ?? 'TBA') ?>
                            </p>
                            <?php if($isStart || $isEnd): ?>
                            <p class="text-[10px] font-semibold <?= $isStart ? 'text-green-600' : 'text-red-500' ?>">
                                <?= $isStart ? 'Mulai: '.date('H:i', strtotime($t['start_date'])) : 'Selesai: '.date('H:i', strtotime($t['end_date'])) ?>
                            </p>
                            <?php endif; ?>
                        </div>
                    <?php 
                        endif;
                    endforeach; 
                    if (!$hasTraining):
                    ?>
                        <div class="h-full w-full flex items-center justify-center opacity-0 hover:opacity-100 transition-opacity">
                            <p class="text-[10px] font-medium text-gray-400">+ Jadwal</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endfor; ?>
        </div>
    </div>
    
    <?php else: 
        // DAILY VIEW by ROOMS
        $startOfDay = date('Y-m-d 00:00:00', $baseTimestamp);
        $endOfDay = date('Y-m-d 23:59:59', $baseTimestamp);
        $dayTrainings = getTrainings($pdo, $startOfDay, $endOfDay);
        
        $isToday = date('Y-m-d', $baseTimestamp) === date('Y-m-d');
    ?>
    <!-- DAILY VIEW -->
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="p-6 border-b border-gray-50 flex items-center gap-3">
            <div class="<?= $isToday ? 'bg-blue-50 text-brand-600' : 'bg-gray-100 text-gray-600' ?> p-3 rounded-xl flex items-center justify-center font-bold text-xl">
                <?= date('d', $baseTimestamp) ?>
            </div>
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-gray-500"><?= date('l', $baseTimestamp) ?></p>
                <h2 class="font-bold text-gray-900 text-lg"><?= date('F Y', $baseTimestamp) ?> <?= $isToday ? '<span class="ml-2 text-xs bg-brand-100 text-brand-700 px-2 py-0.5 rounded-full">Hari Ini</span>' : '' ?></h2>
            </div>
        </div>
        
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-1 p-4 bg-gray-50">
            <?php 
            // Also add "Lainnya" for trainings not in standard rooms
            $allRooms = array_merge($rooms, ['Lainnya']);
            
            foreach ($allRooms as $room): 
                $roomTrainings = array_filter($dayTrainings, function($t) use ($room, $rooms) {
                    if ($room === 'Lainnya') {
                        return !in_array($t['location'], $rooms);
                    }
                    return $t['location'] === $room;
                });
            ?>
            <div class="bg-white rounded-xl border border-gray-200 p-4 flex flex-col h-full shadow-sm">
                <div class="flex items-center justify-between mb-4 border-b border-gray-50 pb-3">
                    <h3 class="font-bold text-gray-800 flex items-center gap-2">
                        <i data-lucide="<?= $room === 'Lainnya' ? 'map' : 'door-open' ?>" class="w-4 h-4 text-brand-500"></i> 
                        <?= $room ?>
                    </h3>
                    <?php if(empty($roomTrainings) && $room !== 'Lainnya'): ?>
                        <span class="bg-green-50 text-green-600 text-[10px] font-bold px-2 py-1 rounded-md">KOSONG</span>
                    <?php endif; ?>
                </div>
                
                <div class="flex-1 flex flex-col gap-3">
                    <?php if (!empty($roomTrainings)): ?>
                        <?php foreach($roomTrainings as $t): ?>
                            <div class="bg-blue-50/50 border border-brand-100 rounded-lg p-3">
                                <p class="text-sm font-bold text-gray-900 mb-1 leading-tight"><?= htmlspecialchars($t['title']) ?></p>
                                <div class="flex items-center gap-2 text-xs text-gray-500">
                                    <i data-lucide="clock" class="w-3 h-3"></i>
                                    <?= date('H:i', strtotime($t['start_date'])) ?> - <?= date('H:i', strtotime($t['end_date'])) ?>
                                </div>
                                <?php if($room === 'Lainnya'): ?>
                                <div class="flex items-center gap-2 text-xs text-gray-500 mt-1">
                                    <i data-lucide="map-pin" class="w-3 h-3"></i>
                                    <?= htmlspecialchars($t['location'] ?? 'TBA') ?>
                                </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="h-24 flex flex-col items-center justify-center text-gray-400 border-2 border-dashed border-gray-100 rounded-lg">
                            <i data-lucide="coffee" class="w-6 h-6 mb-1 opacity-50"></i>
                            <p class="text-xs font-medium">Ruangan Tersedia</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

</div>

<script>
    document.getElementById('pageTitle').innerText = 'Jadwal Training';
</script>
<?php require_once '../includes/layout_bottom.php'; ?>
