<?php
// admin/training_form.php — Form Tambah / Edit Training
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php"); exit;
}
require_once '../config/database.php';

$id = (int)($_GET['id'] ?? 0);
$isEdit = $id > 0;
$training = [];
$errors = [];

// Load existing data for edit
if ($isEdit) {
    $stmt = $pdo->prepare("SELECT * FROM trainings WHERE id = :id");
    $stmt->execute(['id' => $id]);
    $training = $stmt->fetch();
    if (!$training) { header("Location: trainings.php"); exit; }
}

// Load categories for dropdown
$categories = $pdo->query("SELECT id, name FROM categories ORDER BY name ASC")->fetchAll();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Process location (from dropdown or custom input)
    $locationType = $_POST['location_type'] ?? 'preset';
    $location = trim($_POST['location_custom'] ?? '');
    if ($locationType === 'preset') {
        $location = trim($_POST['location_preset'] ?? '');
    }

    $data = [
        'category_id' => (int)$_POST['category_id'],
        'title'       => trim($_POST['title'] ?? ''),
        'description' => trim($_POST['description'] ?? ''),
        'instructor'  => trim($_POST['instructor'] ?? ''),
        'location'    => $location,
        'layout'      => $_POST['layout'] ?? '1',
        'start_date'  => $_POST['start_date'] ?? '',
        'end_date'    => $_POST['end_date'] ?? '',
        'capacity'    => (int)($_POST['capacity'] ?? 0),
        'price'       => (float)(str_replace('.', '', $_POST['price'] ?? '0')),
        'status'      => $_POST['status'] ?? 'draft',
    ];

    // Validasi
    if (empty($data['title']))      $errors[] = 'Judul pelatihan wajib diisi.';
    if ($data['category_id'] <= 0)  $errors[] = 'Kategori wajib dipilih.';
    if (empty($data['start_date'])) $errors[] = 'Tanggal mulai wajib diisi.';
    if (empty($data['end_date']))   $errors[] = 'Tanggal selesai wajib diisi.';
    if ($data['capacity'] <= 0)     $errors[] = 'Kapasitas harus lebih dari 0.';
    if (!empty($data['start_date']) && !empty($data['end_date']) && $data['end_date'] <= $data['start_date'])
        $errors[] = 'Waktu selesai harus setelah waktu mulai.';

    // Pengecekan Bentrok Ruangan & Waktu
    if (empty($errors) && !empty($data['location']) && !in_array(strtolower($data['location']), ['tba', 'tbd', 'online'])) {
        $conflictQuery = "
            SELECT title, start_date, end_date FROM trainings 
            WHERE location = :loc 
            AND status != 'completed'
            AND (
                (start_date <= :end_dt AND end_date >= :start_dt) -- Overlap logic
            )
        ";
        $conflictParams = [
            'loc' => $data['location'],
            'start_dt' => $data['start_date'],
            'end_dt' => $data['end_date']
        ];
        
        if ($isEdit) {
            $conflictQuery .= " AND id != :id";
            $conflictParams['id'] = $id;
        }

        $stmtConflict = $pdo->prepare($conflictQuery);
        $stmtConflict->execute($conflictParams);
        $conflict = $stmtConflict->fetch();

        if ($conflict) {
            $c_start = date('d M Y H:i', strtotime($conflict['start_date']));
            $c_end = date('d M Y H:i', strtotime($conflict['end_date']));
            $errors[] = "Bentrok! Ruangan '{$data['location']}' sudah dipakai untuk '{$conflict['title']}' pada {$c_start} s/d {$c_end}.";
        }
    }

    if (empty($errors)) {
        if ($isEdit) {
            $sql = "UPDATE trainings SET category_id=:category_id, title=:title, description=:description, instructor=:instructor, location=:location, layout=:layout, start_date=:start_date, end_date=:end_date, capacity=:capacity, price=:price, status=:status WHERE id=:id";
            $data['id'] = $id;
        } else {
            $sql = "INSERT INTO trainings (category_id, title, description, instructor, location, layout, start_date, end_date, capacity, price, status) VALUES (:category_id, :title, :description, :instructor, :location, :layout, :start_date, :end_date, :capacity, :price, :status)";
        }
        $pdo->prepare($sql)->execute($data);
        header("Location: trainings.php?msg=" . ($isEdit ? 'updated' : 'created')); exit;
    }

    // Re-populate form with posted data on error
    $training = $data;
}

// Prepare location helper for form
$currentLoc = $training['location'] ?? '';
$isPresetLoc = in_array($currentLoc, ['Ruang 1', 'Ruang 2', 'Ruang 3', 'Ruang 4', 'Ruang 5', 'Ruang 6', 'Ruang 7', '']);
$locType = $isEdit && !$isPresetLoc ? 'custom' : 'preset';

require_once '../includes/layout_top.php';
?>

<div class="max-w-4xl mx-auto space-y-8">
    <!-- Page Header -->
    <div class="flex items-center gap-4">
        <a href="trainings.php" class="p-2 rounded-xl bg-white border border-gray-200 hover:bg-gray-50 transition-colors text-gray-500">
            <i data-lucide="arrow-left" class="w-5 h-5"></i>
        </a>
        <div>
            <h1 class="text-2xl font-bold text-gray-900"><?= $isEdit ? 'Edit Pelatihan' : 'Tambah Pelatihan Baru' ?></h1>
            <p class="text-gray-500 mt-0.5"><?= $isEdit ? 'Perbarui informasi program pelatihan.' : 'Isi form di bawah untuk menambahkan program pelatihan baru.' ?></p>
        </div>
    </div>

    <!-- Error Messages -->
    <?php if (!empty($errors)): ?>
    <div class="bg-red-50 border border-red-200 rounded-2xl p-5 space-y-2 shadow-sm">
        <h3 class="font-bold text-red-800 flex items-center gap-2"><i data-lucide="alert-triangle" class="w-5 h-5"></i> Gagal Menyimpan!</h3>
        <?php foreach ($errors as $e): ?>
        <p class="text-red-700 text-sm ml-7 flex items-start gap-2">• <?= $e ?></p>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <form method="POST" id="trainingForm" class="space-y-6">
        <!-- Informasi Dasar -->
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
            <div class="p-6 border-b border-gray-50 flex items-center gap-3">
                <div class="bg-blue-50 p-2 rounded-lg"><i data-lucide="file-text" class="w-5 h-5 text-brand-600"></i></div>
                <h2 class="font-bold text-gray-900">Informasi Dasar</h2>
            </div>
            <div class="p-6 space-y-5">
                <!-- Judul -->
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Judul Pelatihan <span class="text-red-500">*</span></label>
                    <input type="text" name="title" value="<?= htmlspecialchars($training['title'] ?? '') ?>" required
                        class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-brand-500 focus:border-brand-500 outline-none transition-all"
                        placeholder="Contoh: Workshop Pengembangan Web Modern">
                </div>
                <!-- Kategori & Instruktur -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Kategori <span class="text-red-500">*</span></label>
                        <select name="category_id" required class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-brand-500 focus:border-brand-500 outline-none transition-all bg-white">
                            <option value="">-- Pilih Kategori --</option>
                            <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>" <?= ($training['category_id'] ?? '') == $cat['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cat['name']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Instruktur</label>
                        <input type="text" name="instructor" value="<?= htmlspecialchars($training['instructor'] ?? '') ?>"
                            class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-brand-500 focus:border-brand-500 outline-none transition-all"
                            placeholder="Nama instruktur / trainer">
                    </div>
                </div>
                <!-- Lokasi -->
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Pilih Ruangan / Lokasi</label>
                    <div class="flex gap-4">
                        <select name="location_type" id="locationType" class="px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-brand-500 focus:border-brand-500 outline-none transition-all bg-gray-50 text-gray-700 w-1/3" onchange="toggleLocationInput()">
                            <option value="preset" <?= $locType === 'preset' ? 'selected' : '' ?>>Standar BBSO</option>
                            <option value="custom" <?= $locType === 'custom' ? 'selected' : '' ?>>Lainnya (Manual)</option>
                        </select>
                        <div class="flex-1">
                            <select name="location_preset" id="locationPreset" class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-brand-500 focus:border-brand-500 outline-none transition-all bg-white <?= $locType === 'custom' ? 'hidden' : '' ?>">
                                <option value="">-- Pilih Ruang --</option>
                                <?php for($i=1; $i<=7; $i++): $r = "Ruang $i"; ?>
                                <option value="<?= $r ?>" <?= $currentLoc === $r ? 'selected' : '' ?>><?= $r ?></option>
                                <?php endfor; ?>
                            </select>
                            <input type="text" name="location_custom" id="locationCustom" value="<?= htmlspecialchars($locType === 'custom' ? $currentLoc : '') ?>"
                                class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-brand-500 focus:border-brand-500 outline-none transition-all <?= $locType === 'preset' ? 'hidden' : '' ?>"
                                placeholder="Ketik nama lokasi khusus...">
                        </div>
                    </div>
                </div>
                <!-- Deskripsi -->
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Deskripsi Program</label>
                    <textarea name="description" rows="4"
                        class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-brand-500 focus:border-brand-500 outline-none transition-all resize-none"
                        placeholder="Jelaskan materi, tujuan, dan manfaat pelatihan ini..."><?= htmlspecialchars($training['description'] ?? '') ?></textarea>
                </div>
            </div>
        </div>

        <!-- Room Layout Selection -->
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
            <div class="p-6 border-b border-gray-50 flex items-center gap-3">
                <div class="bg-purple-50 p-2 rounded-lg"><i data-lucide="layout" class="w-5 h-5 text-purple-600"></i></div>
                <h2 class="font-bold text-gray-900">Pilih Layout Ruangan</h2>
            </div>
            <div class="p-6">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                    <?php
                    $layouts = [
                        ['1', 'Classroom', 'Kursi menghadap depan ke instruktur.', 'layout-template'],
                        ['2', 'U-Shape', 'Meja membentuk huruf U, cocok untuk diskusi.', 'magnet'],
                        ['3', 'Group / Round', 'Peserta dibagi dalam beberapa kelompok kecil.', 'users']
                    ];
                    foreach ($layouts as [$val, $label, $desc, $icon]):
                        $checked = ($training['layout'] ?? '1') === $val;
                    ?>
                    <label class="cursor-pointer group relative">
                        <input type="radio" name="layout" value="<?= $val ?>" <?= $checked ? 'checked' : '' ?> class="sr-only peer">
                        <div class="h-full p-5 rounded-2xl border-2 transition-all peer-checked:border-purple-500 peer-checked:bg-purple-50 peer-checked:shadow-md border-gray-200 hover:border-purple-200 flex flex-col items-center text-center">
                            
                            <!-- Simple Layout Visuals -->
                            <div class="w-24 h-24 mb-4 bg-white rounded-xl border border-gray-200 shadow-sm flex items-center justify-center peer-checked:border-purple-300 peer-checked:shadow-purple-100 overflow-hidden relative">
                                <?php if($val === '1'): // Classroom ?>
                                    <div class="flex flex-col gap-2 p-2 w-full h-full">
                                        <div class="w-full h-3 bg-gray-300 rounded-sm mb-1"></div>
                                        <div class="flex justify-between gap-1"><div class="w-4 h-2 bg-brand-200 rounded-sm"></div><div class="w-4 h-2 bg-brand-200 rounded-sm"></div><div class="w-4 h-2 bg-brand-200 rounded-sm"></div></div>
                                        <div class="flex justify-between gap-1"><div class="w-4 h-2 bg-brand-200 rounded-sm"></div><div class="w-4 h-2 bg-brand-200 rounded-sm"></div><div class="w-4 h-2 bg-brand-200 rounded-sm"></div></div>
                                        <div class="flex justify-between gap-1"><div class="w-4 h-2 bg-brand-200 rounded-sm"></div><div class="w-4 h-2 bg-brand-200 rounded-sm"></div><div class="w-4 h-2 bg-brand-200 rounded-sm"></div></div>
                                    </div>
                                <?php elseif($val === '2'): // U-Shape ?>
                                    <div class="w-16 h-16 border-t-8 border-l-8 border-r-8 border-brand-200 rounded-t-lg mt-2 relative">
                                        <div class="w-8 h-2 bg-gray-300 absolute -top-5 left-2 rounded-sm"></div>
                                    </div>
                                <?php elseif($val === '3'): // Group ?>
                                    <div class="grid grid-cols-2 gap-3 p-3">
                                        <div class="w-6 h-6 rounded-full bg-brand-200 border-2 border-white ring-1 ring-brand-100"></div>
                                        <div class="w-6 h-6 rounded-full bg-brand-200 border-2 border-white ring-1 ring-brand-100"></div>
                                        <div class="w-6 h-6 rounded-full bg-brand-200 border-2 border-white ring-1 ring-brand-100"></div>
                                        <div class="w-6 h-6 rounded-full bg-brand-200 border-2 border-white ring-1 ring-brand-100"></div>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="flex items-center gap-2 mb-1 justify-center">
                                <span class="font-bold text-gray-900 group-hover:text-purple-700 transition-colors">Layout <?= $val ?></span>
                            </div>
                            <span class="text-xs font-semibold text-purple-600 mb-1"><?= $label ?></span>
                            <p class="text-[10px] text-gray-500 leading-relaxed"><?= $desc ?></p>
                            
                            <!-- Check icon -->
                            <div class="absolute top-3 right-3 w-5 h-5 bg-purple-500 text-white rounded-full flex items-center justify-center opacity-0 peer-checked:opacity-100 transition-opacity transform scale-50 peer-checked:scale-100">
                                <i data-lucide="check" class="w-3 h-3"></i>
                            </div>
                        </div>
                    </label>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Jadwal & Kapasitas -->
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
            <div class="p-6 border-b border-gray-50 flex items-center gap-3">
                <div class="bg-green-50 p-2 rounded-lg"><i data-lucide="calendar" class="w-5 h-5 text-green-600"></i></div>
                <h2 class="font-bold text-gray-900">Jadwal & Kapasitas</h2>
            </div>
            <div class="p-6">
                <div class="bg-blue-50 border border-blue-100 rounded-xl p-4 mb-5 flex gap-3 text-blue-800 text-sm">
                    <i data-lucide="info" class="w-5 h-5 flex-shrink-0 text-blue-600"></i>
                    <p>Sistem akan otomatis mencegah bentrok ruangan. Pastikan waktu mulai dan selesai diisi dengan akurat, termasuk <b>jam pelaksanaannya</b>.</p>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Tanggal & Waktu Mulai <span class="text-red-500">*</span></label>
                        <input type="datetime-local" name="start_date" required
                            value="<?= isset($training['start_date']) ? date('Y-m-d\TH:i', strtotime($training['start_date'])) : '' ?>"
                            class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-brand-500 focus:border-brand-500 outline-none transition-all">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Tanggal & Waktu Selesai <span class="text-red-500">*</span></label>
                        <input type="datetime-local" name="end_date" required
                            value="<?= isset($training['end_date']) ? date('Y-m-d\TH:i', strtotime($training['end_date'])) : '' ?>"
                            class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-brand-500 focus:border-brand-500 outline-none transition-all">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Kapasitas Peserta <span class="text-red-500">*</span></label>
                        <input type="number" name="capacity" min="1" required
                            value="<?= htmlspecialchars($training['capacity'] ?? '30') ?>"
                            class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-brand-500 focus:border-brand-500 outline-none transition-all"
                            placeholder="Jumlah maksimum peserta">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Biaya Pendaftaran (Rp)</label>
                        <input type="number" name="price" min="0" step="1000"
                            value="<?= htmlspecialchars((int)($training['price'] ?? 0)) ?>"
                            class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-brand-500 focus:border-brand-500 outline-none transition-all"
                            placeholder="0 = Gratis">
                    </div>
                </div>
            </div>
        </div>

        <!-- Status & Publikasi -->
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
            <div class="p-6 border-b border-gray-50 flex items-center gap-3">
                <div class="bg-orange-50 p-2 rounded-lg"><i data-lucide="radio" class="w-5 h-5 text-orange-600"></i></div>
                <h2 class="font-bold text-gray-900">Status Publikasi</h2>
            </div>
            <div class="p-6">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <?php
                    $statuses = [
                        ['draft',     'Draft',     'Belum ditampilkan ke user. Simpan sebagai rancangan.',     'orange', 'file'],
                        ['published', 'Published', 'Ditampilkan ke user dan bisa di-booking.',                  'green',  'globe'],
                        ['completed', 'Selesai',   'Training telah selesai, tidak bisa di-booking lagi.',       'blue',   'check-check'],
                    ];
                    foreach ($statuses as [$val, $label, $desc, $clr, $icon]):
                        $checked = ($training['status'] ?? 'draft') === $val;
                    ?>
                    <label class="cursor-pointer">
                        <input type="radio" name="status" value="<?= $val ?>" <?= $checked ? 'checked' : '' ?> class="sr-only peer">
                        <div class="p-4 rounded-xl border-2 transition-all peer-checked:border-<?= $clr ?>-500 peer-checked:bg-<?= $clr ?>-50 border-gray-200 hover:border-gray-300">
                            <div class="flex items-center gap-2 mb-2">
                                <i data-lucide="<?= $icon ?>" class="w-4 h-4 text-<?= $clr ?>-600"></i>
                                <span class="font-bold text-gray-900 text-sm"><?= $label ?></span>
                            </div>
                            <p class="text-xs text-gray-500"><?= $desc ?></p>
                        </div>
                    </label>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Submit Buttons -->
        <div class="flex gap-4 justify-end pb-10">
            <a href="trainings.php" class="px-6 py-3 rounded-xl border border-gray-200 text-gray-600 font-semibold hover:bg-gray-50 transition-colors">Batal</a>
            <button type="submit" class="bg-brand-600 hover:bg-brand-700 text-white px-8 py-3 rounded-xl font-bold transition-all shadow-sm flex items-center gap-2">
                <i data-lucide="save" class="w-5 h-5"></i>
                <?= $isEdit ? 'Simpan Perubahan' : 'Tambah Pelatihan' ?>
            </button>
        </div>
    </form>
</div>

<script>
    document.getElementById('pageTitle').innerText = '<?= $isEdit ? 'Edit Pelatihan' : 'Tambah Pelatihan' ?>';
    
    function toggleLocationInput() {
        const type = document.getElementById('locationType').value;
        if (type === 'preset') {
            document.getElementById('locationPreset').classList.remove('hidden');
            document.getElementById('locationCustom').classList.add('hidden');
        } else {
            document.getElementById('locationPreset').classList.add('hidden');
            document.getElementById('locationCustom').classList.remove('hidden');
        }
    }
</script>
<?php require_once '../includes/layout_bottom.php'; ?>
