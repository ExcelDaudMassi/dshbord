<?php
// admin/reports.php — placeholder agar tidak 404
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php"); exit;
}
require_once '../includes/layout_top.php';
?>
<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-900">Laporan</h1>
        <p class="text-gray-500 mt-1">Fitur laporan akan segera hadir.</p>
    </div>
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-16 text-center">
        <i data-lucide="bar-chart-2" class="w-16 h-16 text-gray-200 mx-auto mb-4"></i>
        <h3 class="text-xl font-bold text-gray-500">Coming Soon</h3>
        <p class="text-gray-400 mt-2 text-sm">Halaman laporan sedang dalam pengembangan.</p>
    </div>
</div>
<script>document.getElementById('pageTitle').innerText = 'Laporan';</script>
<?php require_once '../includes/layout_bottom.php'; ?>
