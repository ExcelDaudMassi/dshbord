<?php
// user/final_confirmation.php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: /TrainingPHP/index.php"); exit;
}
require_once __DIR__ . '/../config/database.php';

$userId = $_SESSION['user_id'];
$tid = (int)($_GET['id'] ?? 0);

if (!$tid) {
    header("Location: my_bookings.php"); exit;
}

// Fetch booking data
$stmt = $pdo->prepare("
    SELECT t.*, r.name as room_name, r.location
    FROM trainings t
    JOIN rooms r ON t.room_id = r.id
    WHERE t.id = :tid AND t.user_id = :uid
");
$stmt->execute(['tid' => $tid, 'uid' => $userId]);
$training = $stmt->fetch();

if (!$training) {
    die("Data tidak ditemukan atau Anda tidak memiliki akses.");
}

// ── Auto-create tabel committees jika belum ada ──────────────────
$pdo->exec("CREATE TABLE IF NOT EXISTS committees (
    id INT AUTO_INCREMENT PRIMARY KEY,
    training_id INT NOT NULL,
    name VARCHAR(255) NOT NULL,
    role VARCHAR(100) DEFAULT 'Panitia',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (training_id) REFERENCES trainings(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// Ambil data peserta yang sudah ada di database
$stmtPart = $pdo->prepare("SELECT name, department as dept, gender FROM participants WHERE training_id = :tid");
$stmtPart->execute(['tid' => $tid]);
$existingParticipants = $stmtPart->fetchAll(PDO::FETCH_ASSOC);

// Ambil data panitia yang sudah ada di database
$stmtComm = $pdo->prepare("SELECT name, role FROM committees WHERE training_id = :tid");
$stmtComm->execute(['tid' => $tid]);
$existingCommittees = $stmtComm->fetchAll(PDO::FETCH_ASSOC);

// Action form submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $total_final = (int)$_POST['total_final'];
    $male_final = (int)$_POST['male_final'];
    $female_final = (int)$_POST['female_final'];
    
    $names = $_POST['p_name'] ?? [];
    $depts = $_POST['p_dept'] ?? [];
    $genders = $_POST['p_gender'] ?? [];

    // Data Panitia
    $c_names = $_POST['c_name'] ?? [];
    $c_roles = $_POST['c_role'] ?? [];

    // ── STEP 1: Simpan Peserta (Transaksi Utama) ─────────────────
    $pdo->beginTransaction();
    try {
        $pdo->prepare("DELETE FROM participants WHERE training_id = :tid")->execute(['tid' => $tid]);

        $stmtInsertP = $pdo->prepare("INSERT INTO participants (training_id, name, gender, department) VALUES (:tid, :n, :g, :d)");
        foreach ($names as $i => $name) {
            $name = trim($name);
            if (!empty($name)) {
                $stmtInsertP->execute(['tid' => $tid, 'n' => $name, 'g' => $genders[$i] ?? 'L', 'd' => $depts[$i] ?? '']);
            }
        }

        $pdo->commit();
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = "Gagal simpan peserta: " . $e->getMessage();
    }

    // ── STEP 2: Simpan Panitia (Terpisah, Tidak Bergantung Transaksi Peserta) ─
    if (!isset($error)) {
        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS committees (
                id INT AUTO_INCREMENT PRIMARY KEY,
                training_id INT NOT NULL,
                name VARCHAR(255) NOT NULL,
                role VARCHAR(100) DEFAULT 'Panitia',
                FOREIGN KEY (training_id) REFERENCES trainings(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

            $pdo->prepare("DELETE FROM committees WHERE training_id = :tid")->execute(['tid' => $tid]);

            $stmtInsertC = $pdo->prepare("INSERT INTO committees (training_id, name, role) VALUES (:tid, :n, :r)");
            foreach ($c_names as $i => $cname) {
                $cname = trim($cname);
                if (!empty($cname)) {
                    $stmtInsertC->execute(['tid' => $tid, 'n' => $cname, 'r' => trim($c_roles[$i] ?? 'Panitia')]);
                }
            }
        } catch (Exception $e) {
            $error = "Gagal simpan panitia: " . $e->getMessage();
        }
    }

    // ── STEP 3: Update Status ────────────────────────────────────
    if (!isset($error)) {
        try {
            $pdo->prepare("UPDATE trainings SET status = 'pending' WHERE id = :tid")->execute(['tid' => $tid]);
            header("Location: /TrainingPHP/user/my_bookings.php?msg=submitted"); exit;
        } catch (Exception $e) {
            $error = "Gagal update status: " . $e->getMessage();
        }
    }
}

require_once __DIR__ . '/../includes/layout_top.php';
?>

<style>
    /* Toast Animation */
    @keyframes slideIn {
        from { transform: translateY(-20px); opacity: 0; }
        to { transform: translateY(0); opacity: 1; }
    }
    @keyframes fadeOut {
        from { opacity: 1; }
        to { opacity: 0; }
    }
    .toast-animate { animation: slideIn 0.3s ease-out forwards; }
    .toast-fade { animation: fadeOut 0.5s ease-in forwards; }
</style>

<!-- Toast Container -->
<div id="toastContainer" class="fixed top-6 left-1/2 -translate-x-1/2 z-[9999] flex flex-col gap-3"></div>

<div class="max-w-6xl mx-auto pb-10">

    <!-- Header Section -->
    <div class="mb-8">
        <div class="flex items-center gap-3 mb-2">
            <span class="bg-gray-100 text-gray-600 text-[10px] font-bold uppercase tracking-wider px-2 py-1 rounded">H-14 MILESTONE</span>
            <span class="text-xs font-semibold text-gray-500 flex items-center gap-1">
                <i data-lucide="clock" class="w-3.5 h-3.5"></i>
                Action Required by <?= date('M d, Y', strtotime('-14 days', strtotime($training['start_date']))) ?>
            </span>
        </div>
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-extrabold text-gray-900 mb-2">Final Booking Confirmation</h1>
                <p class="text-gray-500 max-w-2xl text-sm">Your training event is exactly two weeks away. Please provide the final, committed participant numbers and complete roster to lock in catering and room configurations.</p>
            </div>
            <span class="bg-red-50 text-red-600 border border-red-100 px-4 py-2 rounded-full text-sm font-bold flex items-center gap-2">
                <i data-lucide="alert-triangle" class="w-4 h-4"></i> Pending Final Data
            </span>
        </div>
    </div>

    <!-- Main Content -->
    <form method="POST" id="finalConfirmForm" class="grid grid-cols-1 lg:grid-cols-12 gap-8">
        
        <!-- Left Column: Forms -->
        <div class="lg:col-span-8 space-y-6">
            
            <!-- Final Headcount -->
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
                <div class="p-5 border-b border-gray-100 flex items-center gap-3">
                    <i data-lucide="users" class="w-5 h-5 text-brand-600"></i>
                    <h2 class="text-lg font-bold text-gray-900">Final Headcount</h2>
                </div>
                <div class="p-6">
                    <div class="grid grid-cols-3 gap-6">
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-2">Total Participants <span class="text-red-500">*</span></label>
                            <input type="number" name="total_final" required min="1" value="<?= $training['participant_count'] ?>"
                                class="w-full border border-gray-200 rounded-md p-2.5 text-sm outline-none focus:border-brand-500">
                            <p class="text-[10px] text-gray-400 mt-1">Original estimate: <?= $training['participant_count'] ?></p>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-2">Male Count</label>
                            <input type="number" name="male_final" min="0" placeholder="0"
                                class="w-full border border-gray-200 rounded-md p-2.5 text-sm outline-none focus:border-brand-500">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-2">Female Count</label>
                            <input type="number" name="female_final" min="0" placeholder="0"
                                class="w-full border border-gray-200 rounded-md p-2.5 text-sm outline-none focus:border-brand-500">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Participant Roster -->
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
                <div class="p-5 border-b border-gray-100 flex items-center justify-between gap-3 flex-wrap">
                    <div class="flex items-center gap-3">
                        <i data-lucide="clipboard-list" class="w-5 h-5 text-brand-600"></i>
                        <div>
                            <h2 class="text-lg font-bold text-gray-900">Daftar Peserta (Roster)</h2>
                            <p class="text-xs text-gray-500">Isi data peserta manual atau import dari file CSV.</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button" onclick="downloadTemplate()" class="bg-green-50 border border-green-200 text-green-700 px-4 py-2 rounded-xl text-xs font-bold flex items-center gap-2 hover:bg-green-100 transition-colors">
                            <i data-lucide="download" class="w-4 h-4"></i> Download Template CSV
                        </button>
                        <button type="button" onclick="document.getElementById('csvFileInput').click()" class="bg-brand-600 hover:bg-brand-700 text-white px-4 py-2 rounded-xl text-xs font-bold flex items-center gap-2 transition-colors">
                            <i data-lucide="file-up" class="w-4 h-4"></i> Import CSV
                        </button>
                    </div>
                    <input type="file" id="csvFileInput" accept=".csv" class="hidden" onchange="handleCSVImport(event)">
                </div>
                
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-gray-50 border-b border-gray-200 text-[10px] font-bold text-gray-500 uppercase tracking-wider">
                            <tr>
                                <th class="px-5 py-3 w-1/3">Nama Lengkap</th>
                                <th class="px-5 py-3 w-1/3">Divisi</th>
                                <th class="px-5 py-3">Jenis Kelamin</th>
                                <th class="px-5 py-3 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="rosterBody" class="divide-y divide-gray-100">
                            <!-- Rows will be injected here via JS -->
                        </tbody>
                    </table>
                </div>
                
                <div class="p-4 bg-gray-50/50 border-t border-gray-100 flex flex-col sm:flex-row items-center justify-between gap-4">
                    <div class="flex flex-wrap items-center gap-4 text-[11px] text-gray-500">
                        <div class="flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-brand-500"></span>
                            <span>Kolom A: <strong class="text-gray-700">Nama</strong></span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-brand-500"></span>
                            <span>Kolom B: <strong class="text-gray-700">Divisi</strong></span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-brand-500"></span>
                            <span>Kolom C: <strong class="text-gray-700">Jenis Kelamin</strong></span>
                        </div>
                        <div class="ml-2 pl-4 border-l border-gray-200 text-blue-600 font-medium">
                            <i data-lucide="terminal" class="w-3 h-3 inline mr-1"></i> Clean Tool: scripts/convert_csv.py
                        </div>
                    </div>
                    <div class="flex items-center gap-4">
                        <button type="button" onclick="clearAllParticipants()" class="text-red-500 text-xs font-bold hover:text-red-700 flex items-center gap-1 transition-colors">
                            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i> Hapus Semua
                        </button>
                        <button type="button" onclick="addRows(5)" class="text-brand-600 text-xs font-bold hover:underline flex items-center gap-1 whitespace-nowrap flex-shrink-0">
                            <i data-lucide="plus" class="w-3.5 h-3.5"></i> Tambah 5 baris
                        </button>
                    </div>
                </div>
            </div>

            <!-- Committee Roster (Panitia) -->
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
                <div class="p-5 border-b border-gray-100 flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <i data-lucide="user-cog" class="w-5 h-5 text-brand-600"></i>
                        <div>
                            <h2 class="text-lg font-bold text-gray-900">Daftar Panitia</h2>
                            <p class="text-xs text-gray-500">List panitia penyelenggara untuk koordinasi lapangan.</p>
                        </div>
                    </div>
                    <button type="button" onclick="addCommitteeRows(1)" class="bg-gray-50 border border-gray-200 text-gray-700 px-3 py-1.5 rounded-lg text-xs font-bold hover:bg-gray-100 transition-colors flex items-center gap-2">
                        <i data-lucide="plus" class="w-3.5 h-3.5"></i> Tambah Panitia
                    </button>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-gray-50 border-b border-gray-200 text-[10px] font-bold text-gray-500 uppercase tracking-wider">
                            <tr>
                                <th class="px-5 py-3 w-1/2">Nama Panitia</th>
                                <th class="px-5 py-3 w-1/2">Peran / Jabatan</th>
                                <th class="px-5 py-3 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="committeeBody" class="divide-y divide-gray-100">
                            <!-- JS Rows -->
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Confirmation Checkbox & Submit -->
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6 flex items-start sm:items-center justify-between flex-col sm:flex-row gap-4">
                <label class="flex items-start gap-3 cursor-pointer group">
                    <div class="mt-0.5">
                        <input type="checkbox" required class="w-4 h-4 text-brand-600 border-gray-300 rounded focus:ring-brand-500">
                    </div>
                    <div>
                        <p class="text-sm font-medium text-gray-800">I confirm that these participant details are final and accurate.</p>
                        <p class="text-[10px] text-gray-500 mt-0.5">I understand changes after this point may incur administrative fees.</p>
                    </div>
                </label>
                <button type="submit" class="bg-[#0f2e8a] hover:bg-[#0a2060] text-white px-6 py-3 rounded-md font-bold flex items-center gap-2 transition-colors whitespace-nowrap w-full sm:w-auto justify-center">
                    <i data-lucide="check-circle-2" class="w-4 h-4"></i> Confirm Final Details
                </button>
            </div>

        </div>

        <!-- Right Column: Summary Card -->
        <div class="lg:col-span-4">
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden sticky top-6">
                <!-- Top Pattern Header -->
                <div class="bg-[#2c4bbb] h-20 relative overflow-hidden flex items-end p-4">
                    <!-- Dots Pattern SVG -->
                    <svg class="absolute inset-0 w-full h-full opacity-10" width="100%" height="100%" xmlns="http://www.w3.org/2000/svg">
                        <defs><pattern id="dots" x="0" y="0" width="10" height="10" patternUnits="userSpaceOnUse"><circle fill="#ffffff" cx="2" cy="2" r="1"></circle></pattern></defs>
                        <rect x="0" y="0" width="100%" height="100%" fill="url(#dots)"></rect>
                    </svg>
                    <span class="relative z-10 border border-white/30 text-white text-[10px] font-bold px-2.5 py-1 rounded tracking-wider bg-black/10 backdrop-blur-sm">
                        REF: TRN-2026-<?= str_pad($training['id'], 4, '0', STR_PAD_LEFT) ?>
                    </span>
                </div>
                
                <div class="p-6">
                    <h3 class="text-xl font-bold text-gray-900 leading-tight mb-1"><?= htmlspecialchars($training['title']) ?></h3>
                    <p class="text-sm text-gray-500 mb-6">Facilitator: BBSO Team</p>

                    <div class="space-y-5">
                        <div class="flex items-start gap-4">
                            <i data-lucide="calendar" class="w-5 h-5 text-gray-400 mt-0.5"></i>
                            <div>
                                <p class="text-sm font-bold text-gray-900"><?= date('M d - M d, Y', strtotime($training['start_date'])) ?></p>
                                <p class="text-xs text-gray-500"><?= date('h:i A', strtotime($training['start_date'])) ?> - <?= date('h:i A', strtotime($training['end_date'])) ?> (WITA)</p>
                            </div>
                        </div>
                        <div class="flex items-start gap-4">
                            <i data-lucide="building-2" class="w-5 h-5 text-gray-400 mt-0.5"></i>
                            <div>
                                <p class="text-sm font-bold text-gray-900"><?= htmlspecialchars($training['room_name']) ?></p>
                                <p class="text-xs text-gray-500"><?= htmlspecialchars($training['location']) ?></p>
                            </div>
                        </div>
                        <div class="flex items-start gap-4">
                            <i data-lucide="utensils" class="w-5 h-5 text-gray-400 mt-0.5"></i>
                            <div>
                                <p class="text-sm font-bold text-gray-900">Standard Catering Package</p>
                                <p class="text-xs text-gray-500">Includes lunch and 2 breaks</p>
                            </div>
                        </div>
                    </div>

                    <div class="mt-8 border border-gray-200 bg-gray-50 rounded-lg p-4">
                        <p class="text-[10px] font-bold text-gray-500 tracking-wider uppercase mb-2">Original Booking Estimate</p>
                        <div class="flex items-baseline gap-2">
                            <span class="text-3xl font-extrabold text-gray-900"><?= $training['participant_count'] ?></span>
                            <span class="text-sm text-gray-600 font-medium">Participants</span>
                        </div>
                        <p class="text-[10px] text-gray-500 italic mt-1">Locked at time of initial request.</p>
                    </div>

                    <div class="mt-4 text-center">
                        <a href="book.php" class="text-xs font-bold text-[#0f2e8a] hover:underline flex items-center justify-center gap-1">
                            View Full Original Booking <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>

    </form>
</div>

<script>
    document.getElementById('pageTitle').innerText = 'Final Confirmation';
    
    const rosterBody = document.getElementById('rosterBody');
    const STORAGE_KEY = 'final_roster_<?= $tid ?>';

    // ── Download Template CSV ─────────────────────────────────────
    function downloadTemplate() {
        // Petunjuk Excel agar koma dikenali sebagai pemisah kolom
        // Kolom A = Nama, Kolom B = Divisi, Kolom C = Jenis Kelamin
        const sepHint = 'sep=,\n'; // Baris khusus untuk Excel Indonesia/regional

        // Hanya header — biarkan user yang mengisi datanya
        const header = 'Nama,Divisi,Jenis Kelamin';

        // Gabungkan (hanya header, tanpa contoh data)
        const isiCSV = sepHint + header;

        // BOM (\uFEFF) = memastikan karakter Indonesia terbaca dengan benar di Excel
        const blob = new Blob(['\uFEFF' + isiCSV], { type: 'text/csv;charset=utf-8;' });
        const url  = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href     = url;
        link.download = 'template_peserta_training.csv';
        link.click();
        URL.revokeObjectURL(url);
    }

    function clearAllParticipants() {
        if (confirm('Apakah Anda yakin ingin menghapus SEMUA peserta yang sudah diisi?')) {
            rosterBody.innerHTML = '';
            addRows(3);
            saveToStorage();
            lucide.createIcons();
        }
    }

    function createRow(name = '', dept = '', gender = 'L') {
        const tr = document.createElement('tr');
        tr.className = 'group hover:bg-gray-50/50 transition-colors';
        tr.innerHTML = `
            <td class="px-5 py-3">
                <input type="text" name="p_name[]" value="${escHtml(name)}" placeholder="Masukkan nama..." 
                    class="w-full text-sm font-bold outline-none bg-transparent border-b border-transparent focus:border-brand-500 transition-colors py-1 text-gray-900"
                    oninput="saveToStorage()">
            </td>
            <td class="px-5 py-3">
                <input type="text" name="p_dept[]" value="${escHtml(dept)}" placeholder="Nama divisi" 
                    class="w-full text-sm outline-none bg-transparent border-b border-transparent focus:border-brand-500 transition-colors py-1 text-gray-500 font-medium"
                    oninput="saveToStorage()">
            </td>
            <td class="px-5 py-3">
                <select name="p_gender[]" onchange="saveToStorage()"
                    class="w-full text-sm outline-none bg-transparent border-b border-transparent focus:border-brand-500 transition-colors py-1 font-semibold text-gray-700">
                    <option value="L" ${gender === 'L' ? 'selected' : ''}>Laki-laki</option>
                    <option value="P" ${gender === 'P' ? 'selected' : ''}>Perempuan</option>
                </select>
            </td>
            <td class="px-5 py-3 text-center">
                <button type="button" onclick="this.closest('tr').remove(); saveToStorage();" class="text-gray-300 hover:text-red-500 transition-colors">
                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                </button>
            </td>
        `;
        return tr;
    }

    function escHtml(str) {
        return String(str).replace(/&/g,'&amp;').replace(/"/g,'&quot;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
    }

    function addRows(count = 1) {
        for(let i = 0; i < count; i++) rosterBody.appendChild(createRow());
        lucide.createIcons();
        saveToStorage();
    }

    // ── Auto-Save ke sessionStorage ──────────────────────────────
    function saveToStorage() {
        const rows = [];
        rosterBody.querySelectorAll('tr').forEach(tr => {
            const inputs = tr.querySelectorAll('input, select');
            if (inputs.length >= 3) {
                rows.push({ name: inputs[0].value, dept: inputs[1].value, gender: inputs[2].value });
            }
        });

        const committees = [];
        document.getElementById('committeeBody')?.querySelectorAll('tr').forEach(tr => {
            const inputs = tr.querySelectorAll('input');
            if (inputs.length >= 2) {
                committees.push({ name: inputs[0].value, role: inputs[1].value });
            }
        });

        sessionStorage.setItem(STORAGE_KEY, JSON.stringify({
            total:  document.querySelector('input[name="total_final"]')?.value || '',
            male:   document.querySelector('input[name="male_final"]')?.value || '',
            female: document.querySelector('input[name="female_final"]')?.value || '',
            rows, committees
        }));
    }

    // ── Committees Logic ──────────────────────────────
    const committeeBody = document.getElementById('committeeBody');

    function createCommitteeRow(name = '', role = 'Panitia') {
        const tr = document.createElement('tr');
        tr.className = 'group hover:bg-gray-50/50 transition-colors';
        tr.innerHTML = `
            <td class="px-5 py-3">
                <input type="text" name="c_name[]" value="${escHtml(name)}" placeholder="Nama panitia..." 
                    class="w-full text-sm font-bold outline-none bg-transparent border-b border-transparent focus:border-brand-500 transition-colors py-1 text-gray-900">
            </td>
            <td class="px-5 py-3">
                <input type="text" name="c_role[]" value="${escHtml(role)}" placeholder="Contoh: Ketua Panitia, PIC Konsumsi..." 
                    class="w-full text-sm outline-none bg-transparent border-b border-transparent focus:border-brand-500 transition-colors py-1 text-gray-500 font-medium">
            </td>
            <td class="px-5 py-3 text-center">
                <button type="button" onclick="this.closest('tr').remove()" class="text-gray-300 hover:text-red-500 transition-colors">
                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                </button>
            </td>
        `;
        return tr;
    }

    function addCommitteeRows(count = 1) {
        for(let i = 0; i < count; i++) committeeBody.appendChild(createCommitteeRow());
        lucide.createIcons();
    }

    // ── Restore dari Database atau sessionStorage saat halaman dimuat ─────────
    function restoreFromStorage() {
        const saved = sessionStorage.getItem(STORAGE_KEY);
        const dbData = <?= json_encode($existingParticipants) ?>;
        const dbComm = <?= json_encode($existingCommittees) ?>;

        let savedData = null;
        if (saved) {
            try { savedData = JSON.parse(saved); } catch(e) {}
        }

        // Restore Peserta
        if (savedData?.rows?.length > 0) {
            if (savedData.total) document.querySelector('input[name="total_final"]').value = savedData.total;
            if (savedData.male)  document.querySelector('input[name="male_final"]').value  = savedData.male;
            if (savedData.female) document.querySelector('input[name="female_final"]').value = savedData.female;
            savedData.rows.forEach(r => rosterBody.appendChild(createRow(r.name, r.dept, r.gender)));
        } else if (dbData?.length > 0) {
            dbData.forEach(p => rosterBody.appendChild(createRow(p.name, p.dept, p.gender)));
            document.querySelector('input[name="total_final"]').value = dbData.length;
        } else {
            addRows(3);
        }

        // Restore Panitia — cek sessionStorage dulu, fallback ke DB
        const commSource = (savedData?.committees?.length > 0) ? savedData.committees : dbComm;
        if (commSource?.length > 0) {
            commSource.forEach(c => committeeBody.appendChild(createCommitteeRow(c.name, c.role)));
        } else {
            addCommitteeRows(2);
        }

        lucide.createIcons();
    }

    // Hapus storage setelah submit berhasil
    document.getElementById('finalConfirmForm').addEventListener('submit', function() {
        sessionStorage.removeItem(STORAGE_KEY);
    });

    // Auto-save headcount saat berubah
    document.querySelector('input[name="total_final"]')?.addEventListener('input', saveToStorage);
    document.querySelector('input[name="male_final"]')?.addEventListener('input', saveToStorage);
    document.querySelector('input[name="female_final"]')?.addEventListener('input', saveToStorage);

    // ── CSV Import Logic via Frontend ────────────────────────────
    function handleCSVImport(event) {
        const file = event.target.files[0];
        if (!file) return;

        const reader = new FileReader();
        reader.onload = function(e) {
            const text = e.target.result;
            let semuaBaris = text.split('\n');

            // 1. Bersihkan baris 'sep=' jika ada
            if (semuaBaris[0]?.trim().toLowerCase().startsWith('sep=')) {
                semuaBaris = semuaBaris.slice(1);
            }

            // 2. Ambil baris Header untuk menentukan Index Kolom (Nama, Divisi, Gender)
            const barisHeader = semuaBaris[0]?.trim() || '';
            const pemisah = barisHeader.includes(';') ? ';' : ',';
            const kolomHeader = barisHeader.split(pemisah).map(h => h.replace(/['"]/g,'').trim().toLowerCase());

            // Cari posisi index (Smart Mapping)
            let idxNama = kolomHeader.findIndex(h => h.includes('nama') || h.includes('name'));
            let idxDivisi = kolomHeader.findIndex(h => h.includes('divisi') || h.includes('dept') || h.includes('division') || h.includes('div'));
            let idxGender = kolomHeader.findIndex(h => h.includes('kelamin') || h.includes('gender') || h.includes('sex'));

            // Default jika tidak ketemu (Nama=0, Divisi=1, Gender=2)
            if (idxNama === -1) idxNama = 0;
            if (idxDivisi === -1) idxDivisi = 1;
            if (idxGender === -1) idxGender = 2;

            // 3. Hapus baris header dari data yang akan diproses
            const dataMurni = semuaBaris.slice(1);

            // 4. BERSIHKAN ROSTER TOTAL (Agar data tidak campur antar training)
            rosterBody.innerHTML = '';
            
            let jumlahDitambahkan = 0;

            dataMurni.forEach((baris) => {
                const trimmedBaris = baris.trim();
                if (!trimmedBaris) return;

                const kolom = trimmedBaris.split(pemisah);

                // Ambil data berdasarkan Index yang sudah dideteksi
                const nama = kolom[idxNama]?.replace(/['"]/g, '').trim();
                const divisi = kolom[idxDivisi]?.replace(/['"]/g, '').trim() || '';
                const genderMentah = kolom[idxGender]?.replace(/['"]/g, '').trim().toLowerCase() || 'l';

                let jenis_kelamin = 'L';
                if (genderMentah === 'p' || genderMentah.startsWith('per') || genderMentah === 'female' || genderMentah === 'wanita') {
                    jenis_kelamin = 'P';
                }

                // Tambahkan jika bukan baris header yang tersisa
                if (nama && !['nama', 'name', 'no', 'nomor'].includes(nama.toLowerCase())) {
                    rosterBody.appendChild(createRow(nama, divisi, jenis_kelamin));
                    jumlahDitambahkan++;
                }
            });

            lucide.createIcons();
            saveToStorage();

            // Auto-update total headcount
            document.querySelector('input[name="total_final"]').value = rosterBody.querySelectorAll('tr').length;
            saveToStorage();

            // Notif Keren
            showToast(`🔥 ${jumlahDitambahkan} peserta berhasil diimport ke roster!`, 'success');
        };
        reader.readAsText(file);
        event.target.value = ''; // Reset input file
    }

    function showToast(message, type = 'success') {
        const container = document.getElementById('toastContainer');
        const toast = document.createElement('div');
        toast.className = `toast-animate flex items-center gap-3 px-6 py-3 rounded-full shadow-2xl border bg-white border-gray-100 text-gray-800 font-bold text-sm min-w-[320px]`;
        
        toast.innerHTML = `
            <div class="flex items-center justify-center w-8 h-8 rounded-full bg-green-50 text-green-500">
                <i data-lucide="check" class="w-4 h-4"></i>
            </div>
            <div class="flex-1">${message}</div>
        `;

        container.appendChild(toast);
        lucide.createIcons();

        setTimeout(() => {
            toast.classList.add('toast-fade');
            setTimeout(() => toast.remove(), 500);
        }, 3000);
    }

    // Init
    restoreFromStorage();
</script>

<?php require_once __DIR__ . '/../includes/layout_bottom.php'; ?>
