<?php
// setup.php — Jalankan di browser: http://localhost/TrainingPHP/setup.php
require_once __DIR__ . '/config/database.php';
$log = [];

// 1. Fix ENUM status
try {
    $pdo->exec("ALTER TABLE trainings MODIFY COLUMN status 
        ENUM('draft','pending','approved','final','cancelled','booked','confirmed','rejected') 
        NOT NULL DEFAULT 'pending'");
    $log[] = "✅ ENUM status berhasil diperluas.";
} catch(Exception $e) { $log[] = "⚠️ ENUM: " . $e->getMessage(); }

// 2. Buat tabel committees
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS committees (
        id INT AUTO_INCREMENT PRIMARY KEY,
        training_id INT NOT NULL,
        name VARCHAR(255) NOT NULL,
        role VARCHAR(100) DEFAULT 'Panitia',
        FOREIGN KEY (training_id) REFERENCES trainings(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $log[] = "✅ Tabel 'committees' siap.";
} catch(Exception $e) { $log[] = "❌ committees: " . $e->getMessage(); }

// 3. Cek isi tabel committees
try {
    $rows = $pdo->query("SELECT c.*, t.title FROM committees c JOIN trainings t ON c.training_id = t.id")->fetchAll(PDO::FETCH_ASSOC);
    $log[] = "📋 Isi committees: " . count($rows) . " baris.";
    foreach($rows as $r) $log[] = "&nbsp;&nbsp;→ [{$r['training_id']}] {$r['title']} | {$r['name']} ({$r['role']})";
} catch(Exception $e) { $log[] = "❌ Cek committees: " . $e->getMessage(); }

// 4. Cek status semua trainings
try {
    $trainings = $pdo->query("SELECT id, title, status FROM trainings ORDER BY id DESC LIMIT 10")->fetchAll(PDO::FETCH_ASSOC);
    $log[] = "📋 Status 10 training terakhir:";
    foreach($trainings as $t) $log[] = "&nbsp;&nbsp;→ [{$t['id']}] {$t['title']} — <b>{$t['status']}</b>";
} catch(Exception $e) { $log[] = "❌ Cek trainings: " . $e->getMessage(); }
?>
<!DOCTYPE html><html><head><title>Setup DB</title>
<style>body{font-family:monospace;padding:30px;background:#f0f2f5}.box{background:#fff;border-radius:12px;padding:24px;max-width:700px;box-shadow:0 2px 8px rgba(0,0,0,.1)}p{margin:6px 0;font-size:14px}h2{margin-bottom:16px}</style>
</head><body><div class="box">
<h2>🔧 Database Setup & Diagnostik</h2>
<?php foreach($log as $l): ?><p><?= $l ?></p><?php endforeach; ?>
<hr style="margin:20px 0">
<p><a href="/TrainingPHP/admin/bookings_manage.php">→ Kembali ke Admin</a></p>
<p><a href="/TrainingPHP/user/my_bookings.php">→ Kembali ke My Bookings</a></p>
</div></body></html>
