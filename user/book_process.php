<?php
// user/book_process.php — Proses booking training (Sistem Perwakilan Divisi)
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: ../index.php"); exit;
}
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userId     = $_SESSION['user_id'];
    $trainingId = (int)($_POST['training_id'] ?? 0);

    if ($trainingId > 0) {
        // Cek kapasitas
        $cap = $pdo->prepare("
            SELECT t.capacity,
                (SELECT COUNT(*) FROM bookings WHERE training_id=:tid1 AND status NOT IN ('cancelled','rejected')) as booked
            FROM trainings t WHERE t.id=:tid2 AND t.status='published'
        ");
        $cap->execute(['tid1' => $trainingId, 'tid2' => $trainingId]);
        $t = $cap->fetch();

        if ($t && $t['booked'] < $t['capacity']) {
            $reg_nrp   = $_POST['reg_nrp'] ?? '';
            $reg_dept  = $_POST['reg_dept'] ?? '';
            $reg_phone = $_POST['reg_phone'] ?? '';
            $p_name    = $_POST['participant_name'] ?? '';
            $layout    = $_POST['layout'] ?? '1';
            $notes     = $_POST['notes'] ?? '';

            $ins = $pdo->prepare("
                INSERT INTO bookings (user_id, training_id, reg_nrp, reg_dept, reg_phone, participant_name, layout, notes, status, payment_status) 
                VALUES (:uid, :tid, :nrp, :dept, :phone, :pname, :lay, :notes, 'pending', 'unpaid')
            ");
            
            $params = [
                'uid'   => $userId,
                'tid'   => $trainingId,
                'nrp'   => $reg_nrp,
                'dept'  => $reg_dept,
                'phone' => $reg_phone,
                'pname' => $p_name,
                'lay'   => $layout,
                'notes' => $notes
            ];

            if ($ins->execute($params)) {
                header("Location: my_bookings.php?success=1"); exit;
            }
        } else {
            header("Location: index.php?error=full"); exit;
        }
    }
}

header("Location: index.php?error=booking_failed"); exit;
