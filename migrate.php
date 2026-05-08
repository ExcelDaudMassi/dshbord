<?php
// migrate.php — One-click Database Migration Tool
// Akses: http://localhost/TrainingPHP/migrate.php
// HAPUS file ini setelah selesai digunakan!
session_start();
require_once __DIR__ . '/config/database.php';

$migrations = [
    [
        'name'  => 'Add gender column to participants',
        'check' => "SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'participants' AND COLUMN_NAME = 'gender'",
        'sql'   => "ALTER TABLE `participants` ADD COLUMN `gender` ENUM('L','P') NOT NULL DEFAULT 'L' AFTER `name`",
    ],
    [
        'name'  => 'Add department column to participants',
        'check' => "SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'participants' AND COLUMN_NAME = 'department'",
        'sql'   => "ALTER TABLE `participants` ADD COLUMN `department` VARCHAR(150) DEFAULT NULL AFTER `gender`",
    ],
];

$results = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($migrations as $m) {
        $exists = (int) $pdo->query($m['check'])->fetchColumn();
        if ($exists) {
            $results[] = ['name' => $m['name'], 'status' => 'skipped', 'msg' => 'Kolom sudah ada, dilewati.'];
        } else {
            try {
                $pdo->exec($m['sql']);
                $results[] = ['name' => $m['name'], 'status' => 'success', 'msg' => 'Berhasil diterapkan!'];
            } catch (Exception $e) {
                $results[] = ['name' => $m['name'], 'status' => 'error', 'msg' => $e->getMessage()];
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>DB Migration Tool</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Inter', sans-serif; background: #f8fafc; min-height: 100vh; display: flex; align-items: flex-start; justify-content: center; padding: 3rem 1rem; }
        .card { background: white; border-radius: 24px; padding: 2.5rem; max-width: 640px; width: 100%; box-shadow: 0 4px 24px rgba(0,0,0,0.08); border: 1px solid #e2e8f0; }
        .header { display: flex; align-items: center; gap: 1rem; margin-bottom: 2rem; }
        .icon { background: #eff6ff; border-radius: 16px; padding: 14px; }
        .icon svg { display: block; color: #2563eb; }
        h1 { font-size: 1.4rem; font-weight: 800; color: #0f172a; }
        p.sub { font-size: 0.8rem; color: #94a3b8; font-weight: 600; margin-top: 2px; }
        .warning { background: #fff7ed; border: 1px solid #fed7aa; color: #c2410c; border-radius: 12px; padding: 1rem; font-size: 0.8rem; font-weight: 600; margin-bottom: 1.5rem; display: flex; gap: 0.75rem; align-items: flex-start; }
        .migration-list { border: 1px solid #f1f5f9; border-radius: 16px; overflow: hidden; margin-bottom: 1.5rem; }
        .migration-item { padding: 1rem 1.25rem; border-bottom: 1px solid #f8fafc; display: flex; justify-content: space-between; align-items: center; }
        .migration-item:last-child { border-bottom: none; }
        .migration-name { font-size: 0.85rem; font-weight: 700; color: #334155; }
        .migration-sql { font-size: 0.72rem; color: #94a3b8; font-family: monospace; margin-top: 3px; }
        .badge { font-size: 0.7rem; font-weight: 800; padding: 4px 10px; border-radius: 9999px; text-transform: uppercase; letter-spacing: 0.05em; flex-shrink: 0; }
        .badge-pending { background: #f1f5f9; color: #64748b; }
        .badge-success { background: #dcfce7; color: #16a34a; }
        .badge-skipped { background: #fef9c3; color: #a16207; }
        .badge-error   { background: #fee2e2; color: #dc2626; }
        .result-msg { font-size: 0.72rem; margin-top: 2px; }
        button[type=submit] { width: 100%; background: #2563eb; color: white; border: none; padding: 1rem; border-radius: 14px; font-size: 0.95rem; font-weight: 800; cursor: pointer; transition: background 0.2s; }
        button[type=submit]:hover { background: #1d4ed8; }
        .done-notice { background: #f0fdf4; border: 1px solid #bbf7d0; color: #15803d; border-radius: 12px; padding: 1rem; font-size: 0.8rem; font-weight: 700; margin-top: 1rem; text-align: center; }
    </style>
</head>
<body>
<div class="card">
    <div class="header">
        <div class="icon">
            <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M3 5v14a9 3 0 0 0 18 0V5"/><path d="M3 12a9 3 0 0 0 18 0"/></svg>
        </div>
        <div>
            <h1>Database Migration Tool</h1>
            <p class="sub">BBSO Training Management System</p>
        </div>
    </div>

    <div class="warning">
        ⚠️ Hapus file <strong>migrate.php</strong> ini setelah selesai digunakan untuk keamanan.
    </div>

    <div class="migration-list">
        <?php foreach ($migrations as $i => $m):
            $result = $results[$i] ?? null;
            $status = $result['status'] ?? 'pending';
            $badgeLabel = ['pending' => 'Menunggu', 'success' => '✓ Berhasil', 'skipped' => '→ Dilewati', 'error' => '✗ Error'];
        ?>
        <div class="migration-item">
            <div>
                <div class="migration-name"><?= htmlspecialchars($m['name']) ?></div>
                <div class="migration-sql"><?= htmlspecialchars($m['sql']) ?></div>
                <?php if ($result && $result['msg']): ?>
                <div class="result-msg" style="color: <?= $status === 'error' ? '#dc2626' : '#64748b' ?>">
                    → <?= htmlspecialchars($result['msg']) ?>
                </div>
                <?php endif; ?>
            </div>
            <span class="badge badge-<?= $status ?>"><?= $badgeLabel[$status] ?></span>
        </div>
        <?php endforeach; ?>
    </div>

    <?php if (empty($results)): ?>
    <form method="POST">
        <button type="submit">▶ Jalankan Semua Migration</button>
    </form>
    <?php else: ?>
        <?php $allOk = !in_array('error', array_column($results, 'status')); ?>
        <div class="done-notice">
            <?= $allOk ? '✅ Migration selesai! Silakan hapus file migrate.php ini.' : '❌ Ada error. Cek pesan di atas.' ?>
        </div>
        <form method="POST" style="margin-top: 1rem">
            <button type="submit" style="background: #64748b">↺ Jalankan Ulang</button>
        </form>
    <?php endif; ?>
</div>
</body>
</html>
