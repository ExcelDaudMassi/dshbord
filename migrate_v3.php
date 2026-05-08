<?php
/**
 * migrate_v3.php — Jalankan SEKALI via browser: http://localhost/TrainingPHP/migrate_v3.php
 * Lalu hapus file ini setelah selesai.
 */
require_once __DIR__ . '/config/database.php';
$log = [];

try {
    // 1. Update ENUM status di tabel trainings
    $pdo->exec("ALTER TABLE trainings MODIFY COLUMN status 
        ENUM('draft','pending','approved','final','cancelled','booked','confirmed','rejected') 
        NOT NULL DEFAULT 'pending'");
    $log[] = "✅ Kolom 'status' di tabel trainings berhasil diupdate (ENUM diperluas).";

    // 2. Buat tabel committees jika belum ada
    $pdo->exec("CREATE TABLE IF NOT EXISTS committees (
        id INT AUTO_INCREMENT PRIMARY KEY,
        training_id INT NOT NULL,
        name VARCHAR(255) NOT NULL,
        role VARCHAR(100) DEFAULT 'Panitia',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (training_id) REFERENCES trainings(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $log[] = "✅ Tabel 'committees' siap digunakan.";

    // 3. Sinkronisasi status lama → baru
    $pdo->exec("UPDATE trainings SET status = 'approved' WHERE status = 'booked'");
    $pdo->exec("UPDATE trainings SET status = 'final'    WHERE status = 'confirmed'");
    $pdo->exec("UPDATE trainings SET status = 'cancelled' WHERE status = 'rejected'");
    $log[] = "✅ Status lama (booked/confirmed/rejected) sudah dimigrasi ke status baru.";

} catch (Exception $e) {
    $log[] = "❌ Error: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html>
<head><title>Migrasi V3</title>
<style>body{font-family:monospace;padding:40px;background:#f8f9fa;} .box{background:#fff;border-radius:12px;padding:30px;max-width:600px;box-shadow:0 2px 8px rgba(0,0,0,.07);} p{margin:8px 0;font-size:15px;}</style>
</head>
<body>
<div class="box">
    <h2>🚀 Migrasi Database V3</h2>
    <?php foreach ($log as $l): ?>
        <p><?= $l ?></p>
    <?php endforeach; ?>
    <hr style="margin:20px 0">
    <p><strong>Selesai!</strong> Silakan <a href="/TrainingPHP/admin/bookings_manage.php">kembali ke dashboard</a>.</p>
    <p style="color:#e53e3e;font-size:12px">⚠️ Hapus file ini setelah selesai migrasi!</p>
</div>
</body>
</html>
