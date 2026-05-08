<?php
// admin/export_csv.php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php"); exit;
}
require_once '../config/database.php';

$tid = (int)($_GET['id'] ?? 0);
if (!$tid) exit('ID tidak valid');

// Get training info for filename
$stmt = $pdo->prepare("SELECT title FROM trainings WHERE id = :id");
$stmt->execute(['id' => $tid]);
$training = $stmt->fetch();
if (!$training) exit('Event tidak ditemukan');

$filename = "Peserta_" . preg_replace('/[^A-Za-z0-9_\-]/', '_', $training['title']) . "_" . date('Ymd') . ".csv";

// Get participants
$stmtP = $pdo->prepare("SELECT name, department as divisi, gender FROM participants WHERE training_id = :id");
$stmtP->execute(['id' => $tid]);
$participants = $stmtP->fetchAll(PDO::FETCH_ASSOC);

// Tambahkan BOM untuk Excel
echo "\xEF\xBB\xBF";
// Tambahkan petunjuk pemisah untuk Excel
echo "sep=,\n";

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '";');

$output = fopen('php://output', 'w');

// Header CSV (Persis template user)
fputcsv($output, ['Nama', 'Divisi', 'Jenis Kelamin']);

// Data
foreach ($participants as $p) {
    // Gunakan format L/P agar konsisten dengan template
    fputcsv($output, [$p['name'], $p['divisi'], $p['gender']]);
}

fclose($output);
exit;
