<?php
// user/download_template.php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: ../index.php"); exit;
}

$filename = "Template_Peserta_TMS.csv";
header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="' . $filename . '";');

// Buka output stream
$output = fopen('php://output', 'w');

// Tulis header (No, Nama Peserta, Gender)
fputcsv($output, ['No', 'Nama Peserta', 'Gender (L/P)']);

// Tulis data contoh
fputcsv($output, ['1', 'Budi Santoso', 'L']);
fputcsv($output, ['2', 'Siti Aminah', 'P']);

fclose($output);
exit;
