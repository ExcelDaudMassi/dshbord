<?php
// admin/index.php — Dashboard Admin
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: /TrainingPHP/index.php"); exit;
}
require_once __DIR__ . '/../config/database.php';

// Stats
try {
    $totalBookings    = $pdo->query("SELECT COUNT(*) FROM trainings")->fetchColumn();
    $pendingBookings  = $pdo->query("SELECT COUNT(*) FROM trainings WHERE status='pending'")->fetchColumn();
    $bookedBookings   = $pdo->query("SELECT COUNT(*) FROM trainings WHERE status='booked'")->fetchColumn();
    $confirmedBookings= $pdo->query("SELECT COUNT(*) FROM trainings WHERE status='confirmed'")->fetchColumn();
    $totalRooms       = $pdo->query("SELECT COUNT(*) FROM rooms")->fetchColumn();

    // FullCalendar Events
    $stmt = $pdo->query("
        SELECT t.id, t.title, t.start_date, t.end_date, t.status, t.participant_count, t.layout, t.request_notes,
               r.name as room_name, u.name as dept_name
        FROM trainings t
        JOIN rooms r ON t.room_id = r.id
        JOIN users u ON t.user_id = u.id
        WHERE t.status NOT IN ('cancelled','rejected')
    ");
    $events = [];
    foreach ($stmt->fetchAll() as $row) {
        $color = '#f97316'; // orange - pending
        if ($row['status'] === 'booked')     $color = '#eab308'; // kuning
        if ($row['status'] === 'confirmed')  $color = '#3b82f6'; // biru

        $events[] = [
            'id'    => $row['id'],
            'title' => $row['title'],
            'start' => $row['start_date'],
            'end'   => $row['end_date'],
            'color' => $color,
            'extendedProps' => [
                'department' => $row['dept_name'],
                'room'       => $row['room_name'],
                'status'     => ucfirst($row['status']),
                'participants' => $row['participant_count'],
                'layout'     => ucfirst($row['layout']),
                'notes'      => $row['request_notes'] ?: 'No special notes',
            ]
        ];
    }
    // Fetch Pending Bookings for "Action Required"
    $pendingStmt = $pdo->query("
        SELECT t.id, t.title, t.start_date, r.name as room_name, u.name as user_name
        FROM trainings t
        JOIN rooms r ON t.room_id = r.id
        JOIN users u ON t.user_id = u.id
        WHERE t.status = 'pending'
        ORDER BY t.start_date ASC
        LIMIT 2
    ");
    $actionRequired = $pendingStmt->fetchAll();

    // Fetch Recent Bookings for "My Recent Bookings"
    $recentStmt = $pdo->query("
        SELECT t.id, t.title, t.start_date, t.status, r.name as room_name, t.participant_count
        FROM trainings t
        JOIN rooms r ON t.room_id = r.id
        ORDER BY t.created_at DESC
        LIMIT 2
    ");
    $recentBookings = $recentStmt->fetchAll();

    $eventsJson = json_encode($events);
} catch (Exception $e) {
    die('<pre style="color:red;padding:20px;">DATABASE ERROR: ' . htmlspecialchars($e->getMessage()) . '</pre>');
}

require_once __DIR__ . '/../includes/layout_top.php';
?>

<link href="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/@fullcalendar/timegrid@5.11.3/main.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@fullcalendar/timegrid@5.11.3/main.min.js"></script>

<style>
    /* FullCalendar Premium Styling Overrides */
    :root {
        --fc-border-color: #f1f5f9;
        --fc-button-bg-color: #ffffff;
        --fc-button-border-color: #e2e8f0;
        --fc-button-hover-bg-color: #f8fafc;
        --fc-button-hover-border-color: #cbd5e1;
        --fc-button-active-bg-color: #2563eb;
        --fc-button-active-border-color: #2563eb;
        --fc-today-bg-color: #eff6ff;
    }

    .fc { font-family: 'Inter', sans-serif; }
    .fc .fc-toolbar-title { font-size: 1.25rem; font-weight: 800; color: #0f172a; }
    
    /* Button Styling */
    .fc .fc-button { 
        padding: 0.6rem 1rem; 
        font-weight: 700; 
        font-size: 0.875rem; 
        border-radius: 0.75rem !important; 
        transition: all 0.2s;
        text-transform: capitalize;
        border: 1px solid #e2e8f0;
        box-shadow: 0 1px 2px rgba(0,0,0,0.05);
        color: #475569;
    }
    .fc .fc-button-primary:not(:disabled).fc-button-active, 
    .fc .fc-button-primary:not(:disabled):active {
        background-color: #2563eb !important;
        border-color: #2563eb !important;
        color: white !important;
    }
    .fc .fc-button-primary:focus { box-shadow: none !important; }
    .fc .fc-today-button { background: #ffffff !important; color: #2563eb !important; border-color: #dbeafe !important; }
    
    /* Grid & Cell Styling */
    .fc-theme-standard td, .fc-theme-standard th { border-color: #f1f5f9; }
    .fc .fc-col-header-cell-cushion { padding: 12px 4px; font-weight: 700; color: #64748b; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em; }
    .fc .fc-daygrid-day-number { padding: 8px 12px; font-weight: 600; color: #475569; font-size: 0.875rem; }
    .fc .fc-daygrid-day.fc-day-today { background-color: #eff6ff !important; }
    
    /* Week Number Styling - Removed as requested */
    
    /* Event Styling */
    .fc-event { 
        border-radius: 12px !important; 
        border: none !important; 
        padding: 6px 10px !important; 
        font-size: 0.75rem !important; 
        font-weight: 700 !important;
        margin: 2px 4px !important;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -1px rgba(0, 0, 0, 0.03);
        transition: transform 0.2s, box-shadow 0.2s;
        cursor: pointer;
    }
    .fc-event:hover { transform: translateY(-1px); box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1); }
    .fc-event-title { white-space: normal !important; line-height: 1.3; }
    .fc-event-time { font-weight: 800; opacity: 0.8; margin-bottom: 2px; display: block; }
    
    /* TimeGrid Overrides */
    .fc-timegrid-slot { height: 3.5rem !important; }
    .fc-timegrid-axis-cushion, .fc-timegrid-slot-label-cushion { 
        font-size: 0.7rem; 
        font-weight: 700; 
        color: #94a3b8; 
        text-transform: uppercase; 
    }
    .fc-v-event { background-color: var(--fc-event-bg-color, #3b82f6); }
    .fc-scroller { overflow: hidden !important; }
</style>

<div class="space-y-8 pb-10">

    <!-- Welcome Banner -->
    <div class="bg-white rounded-3xl p-8 border border-gray-100 shadow-sm flex flex-col md:flex-row items-center justify-between gap-6">
        <div class="flex-1">
            <h1 class="text-3xl font-extrabold text-gray-900 mb-2">Welcome back, <?= explode(' ', $_SESSION['name'])[0] ?></h1>
            <p class="text-gray-500 text-base max-w-2xl leading-relaxed">Here is an overview of your training facilities and upcoming bookings today.</p>
        </div>
        <div class="flex gap-3">
            <a href="/TrainingPHP/admin/bookings_manage.php" class="bg-brand-600 hover:bg-brand-700 text-white px-6 py-3 rounded-2xl font-bold flex items-center gap-2.5 transition-all shadow-lg shadow-brand-100 flex-shrink-0 group">
                <i data-lucide="plus-circle" class="w-5 h-5 group-hover:rotate-90 transition-transform"></i>
                New Booking
            </a>
        </div>
    </div>

    <!-- Stats Summary (Below Welcome) -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-5">
        <div class="bg-white rounded-3xl p-5 border border-gray-100 shadow-sm flex items-center gap-4 transition-all hover:shadow-md">
            <div class="bg-orange-50 p-3 rounded-2xl"><i data-lucide="clock" class="w-5 h-5 text-orange-500"></i></div>
            <div><p class="text-[10px] font-bold text-gray-400 uppercase tracking-tight">Pending</p><p class="text-xl font-bold text-gray-900"><?= $pendingBookings ?></p></div>
        </div>
        <div class="bg-white rounded-3xl p-5 border border-gray-100 shadow-sm flex items-center gap-4 transition-all hover:shadow-md">
            <div class="bg-yellow-50 p-3 rounded-2xl"><i data-lucide="calendar-check" class="w-5 h-5 text-yellow-500"></i></div>
            <div><p class="text-[10px] font-bold text-gray-400 uppercase tracking-tight">Booked</p><p class="text-xl font-bold text-gray-900"><?= $bookedBookings ?></p></div>
        </div>
        <div class="bg-white rounded-3xl p-5 border border-gray-100 shadow-sm flex items-center gap-4 transition-all hover:shadow-md">
            <div class="bg-blue-50 p-3 rounded-2xl"><i data-lucide="check-circle-2" class="w-5 h-5 text-blue-500"></i></div>
            <div><p class="text-[10px] font-bold text-gray-400 uppercase tracking-tight">Confirmed</p><p class="text-xl font-bold text-gray-900"><?= $confirmedBookings ?></p></div>
        </div>
        <div class="bg-white rounded-3xl p-5 border border-gray-100 shadow-sm flex items-center gap-4 transition-all hover:shadow-md">
            <div class="bg-green-50 p-3 rounded-2xl"><i data-lucide="door-open" class="w-5 h-5 text-green-500"></i></div>
            <div><p class="text-[10px] font-bold text-gray-400 uppercase tracking-tight">Rooms</p><p class="text-xl font-bold text-gray-900"><?= $totalRooms ?></p></div>
        </div>
    </div>

    <!-- Dashboard Content Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
        
        <!-- Left: Action Required -->
        <div class="lg:col-span-4 flex flex-col">
            <div class="flex items-center gap-2 mb-4">
                <div class="w-1 h-6 bg-red-500 rounded-full"></div>
                <h2 class="text-xl font-extrabold text-gray-900">Action Required</h2>
            </div>
            <div class="bg-white rounded-3xl p-6 border-l-4 border-l-red-500 border border-gray-100 shadow-sm space-y-4 flex-1">
                <div class="flex items-start gap-3 text-red-600 mb-2">
                    <i data-lucide="alert-triangle" class="w-6 h-6 flex-shrink-0"></i>
                    <span class="font-bold text-lg">Action Required</span>
                </div>

                <?php if (empty($actionRequired)): ?>
                    <div class="bg-green-50 p-6 rounded-2xl text-center border border-green-100">
                        <i data-lucide="check-circle" class="w-10 h-10 text-green-500 mx-auto mb-3"></i>
                        <p class="text-green-800 font-bold">Semua beres!</p>
                        <p class="text-green-600 text-sm">Tidak ada booking yang butuh persetujuan saat ini.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($actionRequired as $item): ?>
                    <div class="bg-red-50/50 rounded-2xl p-5 border border-red-100 group hover:bg-red-50 transition-colors cursor-pointer">
                        <h3 class="font-bold text-red-900 mb-1">Finalize Approval: <?= htmlspecialchars($item['title']) ?></h3>
                        <p class="text-xs text-red-700 leading-relaxed opacity-80 mb-3">
                            Booking oleh <strong><?= htmlspecialchars($item['user_name']) ?></strong> di <strong><?= htmlspecialchars($item['room_name']) ?></strong> memerlukan verifikasi admin.
                        </p>
                        <a href="/TrainingPHP/admin/bookings_manage.php" class="text-xs font-bold text-red-600 flex items-center gap-1 hover:underline">
                            Review Now <i data-lucide="chevron-right" class="w-3 h-3"></i>
                        </a>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>

                <div class="bg-blue-50/50 rounded-2xl p-5 border border-blue-100">
                    <h3 class="font-bold text-blue-900 mb-1">Catering Confirmation</h3>
                    <p class="text-xs text-blue-700 leading-relaxed opacity-80 mb-3">
                        Confirm lunch order for today's active sessions by 10:00 AM.
                    </p>
                    <a href="#" class="text-xs font-bold text-blue-600 flex items-center gap-1 hover:underline">
                        Manage Catering <i data-lucide="chevron-right" class="w-3 h-3"></i>
                    </a>
                </div>
            </div>
        </div>

        <!-- Right: Recent Bookings -->
        <div class="lg:col-span-8">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-xl font-extrabold text-gray-900">My Recent Bookings</h2>
                <a href="/TrainingPHP/admin/bookings_manage.php" class="text-sm font-bold text-brand-600 hover:underline">View All</a>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <?php foreach ($recentBookings as $booking): ?>
                <div class="bg-white rounded-3xl p-6 border border-gray-100 shadow-sm hover:shadow-md transition-all">
                    <div class="flex justify-between items-start mb-4">
                        <div class="bg-gray-50 p-3 rounded-2xl">
                            <i data-lucide="<?= $booking['status'] === 'confirmed' ? 'monitor' : 'door-open' ?>" class="w-6 h-6 text-brand-600"></i>
                        </div>
                        <?php 
                        $statusClass = 'bg-orange-100 text-orange-600';
                        $statusLabel = 'Pending Approval';
                        if ($booking['status'] === 'booked') { $statusClass = 'bg-yellow-100 text-yellow-700'; $statusLabel = 'Booked'; }
                        if ($booking['status'] === 'confirmed') { $statusClass = 'bg-green-100 text-green-600'; $statusLabel = 'Approved'; }
                        ?>
                        <span class="px-3 py-1 rounded-full text-[10px] font-bold <?= $statusClass ?>">
                            <?= $statusLabel ?>
                        </span>
                    </div>
                    <h3 class="text-lg font-bold text-gray-900 mb-1"><?= htmlspecialchars($booking['title']) ?></h3>
                    <p class="text-sm text-gray-500 flex items-center gap-1.5 mb-5">
                        <i data-lucide="map-pin" class="w-3.5 h-3.5"></i> <?= htmlspecialchars($booking['room_name']) ?>
                    </p>
                    
                    <div class="pt-4 border-t border-gray-50 flex items-center justify-between text-[11px] font-bold text-gray-400 uppercase tracking-wider">
                        <div class="flex items-center gap-1.5">
                            <i data-lucide="calendar" class="w-4 h-4"></i>
                            <?= date('M d, H:i', strtotime($booking['start_date'])) ?>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <i data-lucide="users" class="w-4 h-4"></i>
                            Est. <?= $booking['participant_count'] ?? 0 ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>

                <?php if (count($recentBookings) < 2): ?>
                    <!-- Placeholder cards if data is sparse -->
                    <div class="bg-gray-50 rounded-3xl p-6 border border-dashed border-gray-200 flex flex-col items-center justify-center text-center">
                        <p class="text-gray-400 text-sm font-medium">No more recent bookings</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Legend & Calendar (Moved to Bottom) -->
    <div class="bg-white rounded-3xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="p-8 border-b border-gray-100 flex flex-col sm:flex-row items-center justify-between gap-4">
            <h2 class="text-xl font-extrabold text-gray-900 flex items-center gap-3">
                <div class="bg-brand-50 p-2 rounded-xl">
                    <i data-lucide="calendar-days" class="w-6 h-6 text-brand-600"></i>
                </div>
                Jadwal Ruangan
            </h2>
            <div class="flex items-center gap-5 p-2 px-4 bg-gray-50 rounded-2xl border border-gray-100">
                <span class="flex items-center gap-2 text-[10px] font-bold uppercase tracking-wider text-gray-500">
                    <span class="w-3 h-3 bg-orange-400 rounded-full ring-2 ring-orange-100"></span> Pending
                </span>
                <span class="flex items-center gap-2 text-[10px] font-bold uppercase tracking-wider text-gray-500">
                    <span class="w-3 h-3 bg-yellow-400 rounded-full ring-2 ring-yellow-100"></span> Booked
                </span>
                <span class="flex items-center gap-2 text-[10px] font-bold uppercase tracking-wider text-gray-500">
                    <span class="w-3 h-3 bg-blue-500 rounded-full ring-2 ring-blue-100"></span> Confirmed
                </span>
            </div>
        </div>
        <div class="p-8">
            <div id="adminCalendar"></div>
        </div>
    </div>

</div>

<!-- Training Details Modal -->
<div id="trainingModal" class="fixed inset-0 z-[100] hidden items-center justify-center p-4">
    <div class="absolute inset-0 bg-gray-900/40 backdrop-blur-sm" onclick="closeModal()"></div>
    <div class="bg-white rounded-[2.5rem] w-full max-w-lg relative z-10 shadow-2xl overflow-hidden transform transition-all scale-95 opacity-0 duration-300" id="modalContent">
        <!-- Modal Header -->
        <div class="p-8 pb-0 flex justify-between items-start">
            <div class="bg-brand-50 p-4 rounded-3xl">
                <i data-lucide="info" class="w-8 h-8 text-brand-600"></i>
            </div>
            <button onclick="closeModal()" class="p-2 hover:bg-gray-100 rounded-full text-gray-400 transition-colors">
                <i data-lucide="x" class="w-6 h-6"></i>
            </button>
        </div>
        
        <div class="p-8">
            <h3 id="modalTitle" class="text-2xl font-black text-gray-900 mb-2 leading-tight">Training Title</h3>
            <div id="modalStatus" class="inline-block px-3 py-1 rounded-full text-[10px] font-bold uppercase tracking-widest mb-6">Status</div>
            
            <div class="grid grid-cols-2 gap-6 mb-8">
                <div class="space-y-1">
                    <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Department</p>
                    <p id="modalDept" class="font-bold text-gray-900 flex items-center gap-2"><i data-lucide="users" class="w-4 h-4 text-gray-400"></i> GS Team</p>
                </div>
                <div class="space-y-1">
                    <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Room / Facility</p>
                    <p id="modalRoom" class="font-bold text-gray-900 flex items-center gap-2"><i data-lucide="map-pin" class="w-4 h-4 text-gray-400"></i> Room Alpha</p>
                </div>
                <div class="space-y-1">
                    <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Start Date</p>
                    <p id="modalStart" class="font-bold text-gray-900 flex items-center gap-2"><i data-lucide="calendar" class="w-4 h-4 text-gray-400"></i> Oct 24, 09:00</p>
                </div>
                <div class="space-y-1">
                    <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Participants</p>
                    <p id="modalParticipants" class="font-bold text-gray-900 flex items-center gap-2"><i data-lucide="user-check" class="w-4 h-4 text-gray-400"></i> 25 People</p>
                </div>
            </div>

            <div class="bg-gray-50 rounded-3xl p-6 border border-gray-100">
                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-2">Request Notes</p>
                <p id="modalNotes" class="text-sm text-gray-600 leading-relaxed italic font-medium">No special notes for this session.</p>
            </div>
        </div>

        <div class="p-8 pt-0 flex gap-3">
            <button onclick="closeModal()" class="flex-1 py-4 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-2xl font-bold transition-all text-sm">Close Details</button>
            <a id="modalManageLink" href="/TrainingPHP/admin/bookings_manage.php" class="flex-1 py-4 bg-brand-600 hover:bg-brand-700 text-white rounded-2xl font-bold transition-all text-center text-sm shadow-lg shadow-brand-100">Manage Booking</a>
        </div>
    </div>
</div>

<script>
document.getElementById('pageTitle').innerText = 'Dashboard';

// Wrapped in a function that can be called multiple times (for AJAX compatibility)
function initDashboard() {
    const calendarEl = document.getElementById('adminCalendar');
    if (!calendarEl || typeof FullCalendar === 'undefined') return;

    // Check if calendar already initialized
    if (calendarEl.innerHTML.trim() !== '') return;

    const calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: 'timeGridWeek',
        locale: 'id',
        allDaySlot: false,
        slotMinTime: '07:00:00',
        slotMaxTime: '19:00:00',
        expandRows: true,
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'timeGridWeek,dayGridMonth,listWeek'
        },
        events: <?= $eventsJson ?>,
        eventClick: function(info) {
            const p = info.event.extendedProps;
            const event = info.event;
            
            // Populate Modal
            document.getElementById('modalTitle').innerText = event.title;
            document.getElementById('modalDept').innerHTML = `<i data-lucide="users" class="w-4 h-4 text-gray-400"></i> ${p.department}`;
            document.getElementById('modalRoom').innerHTML = `<i data-lucide="map-pin" class="w-4 h-4 text-gray-400"></i> ${p.room}`;
            document.getElementById('modalParticipants').innerHTML = `<i data-lucide="user-check" class="w-4 h-4 text-gray-400"></i> ${p.participants} People`;
            document.getElementById('modalNotes').innerText = p.notes;
            
            const start = new Date(event.start);
            document.getElementById('modalStart').innerHTML = `<i data-lucide="calendar" class="w-4 h-4 text-gray-400"></i> ${start.toLocaleDateString('id-ID', {day:'numeric', month:'short', hour:'2-digit', minute:'2-digit'})}`;
            
            const statusEl = document.getElementById('modalStatus');
            statusEl.innerText = p.status;
            statusEl.className = 'inline-block px-3 py-1 rounded-full text-[10px] font-bold uppercase tracking-widest mb-6 ';
            if (p.status === 'Pending') statusEl.classList.add('bg-orange-100', 'text-orange-600');
            else if (p.status === 'Booked') statusEl.classList.add('bg-yellow-100', 'text-yellow-700');
            else statusEl.classList.add('bg-blue-100', 'text-blue-600');

            openModal();
            lucide.createIcons(); // Refresh icons in modal
        },
        height: 'auto',
        buttonText: { today: 'Hari Ini', month: 'Bulan', week: 'Minggu', list: 'List' }
    });
    calendar.render();
    
    // Re-trigger Lucide just in case
    if (typeof lucide !== 'undefined') lucide.createIcons();
}

function openModal() {
    const modal = document.getElementById('trainingModal');
    const content = document.getElementById('modalContent');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
    setTimeout(() => {
        content.classList.remove('scale-95', 'opacity-0');
        content.classList.add('scale-100', 'opacity-100');
    }, 10);
}

function closeModal() {
    const modal = document.getElementById('trainingModal');
    const content = document.getElementById('modalContent');
    content.classList.remove('scale-100', 'opacity-100');
    content.classList.add('scale-95', 'opacity-0');
    setTimeout(() => {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }, 300);
}

// Run immediately for first load and AJAX loads
initDashboard();

// Also keep the event listener for standard full-page reloads
document.addEventListener('DOMContentLoaded', initDashboard);
</script>

<?php require_once __DIR__ . '/../includes/layout_bottom.php'; ?>
