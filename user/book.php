<?php
// user/book.php — Form Pemesanan Ruangan
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: /TrainingPHP/index.php"); exit;
}
require_once __DIR__ . '/../config/database.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $room_id = (int)($_POST['room_id'] ?? 0);
    $start_date = $_POST['start_date'] ?? '';
    $end_date = $_POST['end_date'] ?? '';
    $participant_count = (int)($_POST['participant_count'] ?? 0);
    $layout = $_POST['layout'] ?? 'classroom';
    $request_notes = trim($_POST['request_notes'] ?? '');
    $user_id = $_SESSION['user_id'];

    $fieldErrors = [];

    if (!$title)         $fieldErrors['title'] = true;
    if (!$room_id)       $fieldErrors['room_id'] = true;
    if (!$start_date)    $fieldErrors['start_date'] = true;
    if (!$end_date)      $fieldErrors['end_date'] = true;
    if ($participant_count <= 0) $fieldErrors['participant_count'] = true;

    if (!empty($fieldErrors)) {
        $error = 'Semua kolom bertanda * wajib diisi dengan benar.';
    } elseif (strtotime($start_date) >= strtotime($end_date)) {
        $fieldErrors['end_date'] = true;
        $error = 'Tanggal selesai harus lebih besar dari tanggal mulai.';
    } else {
        // Validasi Kapasitas
        $stmtRoom = $pdo->prepare("SELECT capacity, name FROM rooms WHERE id = :id");
        $stmtRoom->execute(['id' => $room_id]);
        $room = $stmtRoom->fetch();

        if (!$room) {
            $error = 'Ruangan tidak valid.';
        } elseif ($participant_count > $room['capacity']) {
            $error = "Kapasitas ruangan {$room['name']} maksimal {$room['capacity']} orang.";
        } else {
            // Validasi Bentrok Jadwal (Double Booking)
            $stmtConflict = $pdo->prepare("
                SELECT id FROM trainings 
                WHERE room_id = :rid 
                  AND status NOT IN ('cancelled', 'rejected')
                  AND (
                      (start_date <= :end AND end_date >= :start)
                  )
            ");
            $stmtConflict->execute([
                'rid' => $room_id,
                'start' => $start_date,
                'end' => $end_date
            ]);
            
            if ($stmtConflict->rowCount() > 0) {
                $error = "Maaf, Ruangan {$room['name']} sudah dibooking pada rentang tanggal/waktu tersebut.";
            } else {
                // Insert Booking
                $stmtInsert = $pdo->prepare("
                    INSERT INTO trainings (user_id, room_id, title, start_date, end_date, participant_count, layout, request_notes, status)
                    VALUES (:uid, :rid, :title, :start, :end, :pc, :layout, :req, 'pending')
                ");
                $successInsert = $stmtInsert->execute([
                    'uid' => $user_id, 'rid' => $room_id, 'title' => $title,
                    'start' => $start_date, 'end' => $end_date, 'pc' => $participant_count,
                    'layout' => $layout, 'req' => $request_notes
                ]);

                if ($successInsert) {
                    header("Location: /TrainingPHP/user/my_bookings.php?msg=booked"); exit;
                } else {
                    $error = 'Gagal menyimpan pemesanan.';
                }
            }
        }
    }
}

// Ambil daftar ruangan
$rooms = $pdo->query("SELECT * FROM rooms ORDER BY name ASC")->fetchAll();

require_once __DIR__ . '/../includes/layout_top.php';
?>

<?php
// Helper shorthand untuk error field
$fe = $fieldErrors ?? [];
?>
<div class="max-w-3xl mx-auto space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-900">Form Pemesanan Ruangan</h1>
        <p class="text-gray-500 mt-1">Lengkapi detail acara training Anda di bawah ini.</p>
    </div>

    <?php if ($error): ?>
    <div class="bg-red-50 border border-red-200 text-red-700 px-6 py-4 rounded-2xl flex items-center gap-3">
        <i data-lucide="alert-circle" class="w-5 h-5 flex-shrink-0"></i>
        <p class="text-sm font-semibold"><?= htmlspecialchars($error) ?></p>
    </div>
    <?php endif; ?>

    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        <form action="book.php" method="POST" class="p-8 space-y-6">
            
            <!-- Judul Training -->
            <div>
                <label class="block text-xs font-bold text-gray-400 uppercase mb-2">Nama / Judul Event Training <span class="text-red-500">*</span></label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                        <i data-lucide="type" class="w-5 h-5 text-gray-400"></i>
                    </div>
                    <input type="text" name="title" required value="<?= htmlspecialchars($_POST['title'] ?? '') ?>"
                        class="pl-11 w-full bg-gray-50 border <?= isset($fe['title']) ? 'border-red-400 bg-red-50' : 'border-gray-200' ?> text-gray-900 text-sm rounded-xl focus:ring-brand-500 focus:border-brand-500 block p-3 outline-none transition-all font-semibold" 
                        placeholder="Contoh: Pelatihan K3 Reguler Batch 10">
                </div>
            </div>

            <!-- Ruangan & Peserta -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-xs font-bold text-gray-400 uppercase mb-2">Pilih Ruangan <span class="text-red-500">*</span></label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                            <i data-lucide="map-pin" class="w-5 h-5 text-gray-400"></i>
                        </div>
                        <select name="room_id" required
                            class="pl-11 w-full bg-gray-50 border <?= isset($fe['room_id']) ? 'border-red-400 bg-red-50' : 'border-gray-200' ?> text-gray-900 text-sm rounded-xl focus:ring-brand-500 focus:border-brand-500 block p-3 outline-none transition-all font-semibold appearance-none">
                            <option value="">-- Pilih Ruangan --</option>
                            <?php foreach ($rooms as $r): ?>
                            <option value="<?= $r['id'] ?>" <?= (isset($_POST['room_id']) && $_POST['room_id'] == $r['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($r['name']) ?> (Max: <?= $r['capacity'] ?> org)
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="absolute inset-y-0 right-0 pr-4 flex items-center pointer-events-none">
                            <i data-lucide="chevron-down" class="w-4 h-4 text-gray-400"></i>
                        </div>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-400 uppercase mb-2">Jumlah Peserta <span class="text-red-500">*</span></label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                            <i data-lucide="users" class="w-5 h-5 text-gray-400"></i>
                        </div>
                        <input type="number" name="participant_count" min="1" required value="<?= htmlspecialchars($_POST['participant_count'] ?? '') ?>"
                            class="pl-11 w-full bg-gray-50 border <?= isset($fe['participant_count']) ? 'border-red-400 bg-red-50' : 'border-gray-200' ?> text-gray-900 text-sm rounded-xl focus:ring-brand-500 focus:border-brand-500 block p-3 outline-none transition-all font-semibold" 
                            placeholder="Maksimal sesuai kapasitas ruangan">
                    </div>
                </div>
            </div>

            <!-- Tanggal Mulai & Selesai -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-xs font-bold text-gray-400 uppercase mb-2">Tanggal & Waktu Mulai <span class="text-red-500">*</span></label>
                    <input type="datetime-local" name="start_date" required value="<?= htmlspecialchars($_POST['start_date'] ?? '') ?>"
                        class="w-full bg-gray-50 border <?= isset($fe['start_date']) ? 'border-red-400 bg-red-50' : 'border-gray-200' ?> text-gray-900 text-sm rounded-xl focus:ring-brand-500 focus:border-brand-500 block p-3 outline-none transition-all font-semibold">
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-400 uppercase mb-2">Tanggal & Waktu Selesai <span class="text-red-500">*</span></label>
                    <input type="datetime-local" name="end_date" required value="<?= htmlspecialchars($_POST['end_date'] ?? '') ?>"
                        class="w-full bg-gray-50 border <?= isset($fe['end_date']) ? 'border-red-400 bg-red-50' : 'border-gray-200' ?> text-gray-900 text-sm rounded-xl focus:ring-brand-500 focus:border-brand-500 block p-3 outline-none transition-all font-semibold">
                </div>
            </div>

            <!-- Layout Ruangan -->
            <div>
                <label class="block text-xs font-bold text-gray-400 uppercase mb-3">Pilihan Layout Ruangan</label>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <label class="cursor-pointer">
                        <input type="radio" name="layout" value="classroom" class="peer sr-only" <?= (!isset($_POST['layout']) || $_POST['layout'] === 'classroom') ? 'checked' : '' ?>>
                        <div class="rounded-xl border-2 border-gray-100 bg-white p-4 hover:bg-gray-50 peer-checked:border-brand-500 peer-checked:bg-blue-50 transition-all text-center">
                            <i data-lucide="layout-template" class="w-8 h-8 text-gray-400 peer-checked:text-brand-600 mx-auto mb-2"></i>
                            <span class="block text-sm font-bold text-gray-900">Classroom</span>
                        </div>
                    </label>
                    <label class="cursor-pointer">
                        <input type="radio" name="layout" value="u-shape" class="peer sr-only" <?= (isset($_POST['layout']) && $_POST['layout'] === 'u-shape') ? 'checked' : '' ?>>
                        <div class="rounded-xl border-2 border-gray-100 bg-white p-4 hover:bg-gray-50 peer-checked:border-brand-500 peer-checked:bg-blue-50 transition-all text-center">
                            <i data-lucide="magnet" class="w-8 h-8 text-gray-400 peer-checked:text-brand-600 mx-auto mb-2 transform rotate-180"></i>
                            <span class="block text-sm font-bold text-gray-900">U-Shape</span>
                        </div>
                    </label>
                    <label class="cursor-pointer">
                        <input type="radio" name="layout" value="o-shape" class="peer sr-only" <?= (isset($_POST['layout']) && $_POST['layout'] === 'o-shape') ? 'checked' : '' ?>>
                        <div class="rounded-xl border-2 border-gray-100 bg-white p-4 hover:bg-gray-50 peer-checked:border-brand-500 peer-checked:bg-blue-50 transition-all text-center">
                            <i data-lucide="circle-dashed" class="w-8 h-8 text-gray-400 peer-checked:text-brand-600 mx-auto mb-2"></i>
                            <span class="block text-sm font-bold text-gray-900">O-Shape / Round</span>
                        </div>
                    </label>
                </div>
            </div>

            <!-- Notes -->
            <div>
                <label class="block text-xs font-bold text-gray-400 uppercase mb-2">Request Tambahan Fasilitas (Opsional)</label>
                <div class="relative">
                    <div class="absolute top-3 left-0 pl-4 flex pointer-events-none">
                        <i data-lucide="message-square" class="w-5 h-5 text-gray-400"></i>
                    </div>
                    <textarea name="request_notes" rows="3"
                        class="pl-11 w-full bg-gray-50 border border-gray-200 text-gray-900 text-sm rounded-xl focus:ring-brand-500 focus:border-brand-500 block p-3 outline-none transition-all resize-none" 
                        placeholder="Contoh: Butuh tambahan 2 buah flipchart dan 1 proyektor tambahan."><?= htmlspecialchars($_POST['request_notes'] ?? '') ?></textarea>
                </div>
            </div>

            <!-- Submit -->
            <div class="pt-4 border-t border-gray-100">
                <button type="submit" class="w-full bg-brand-600 hover:bg-brand-700 text-white font-bold py-4 rounded-xl transition-all shadow-lg shadow-blue-100 text-lg flex justify-center items-center gap-2">
                    <i data-lucide="check-square" class="w-5 h-5"></i> Ajukan Pemesanan
                </button>
                <p class="text-center text-xs text-gray-400 mt-3 flex items-center justify-center gap-1">
                    <i data-lucide="info" class="w-3 h-3"></i> Pemesanan akan di-review oleh tim Admin (GS).
                </p>
            </div>
            
        </form>
    </div>
</div>

<script>document.getElementById('pageTitle').innerText = 'Booking Ruangan';</script>
<?php require_once __DIR__ . '/../includes/layout_bottom.php'; ?>
