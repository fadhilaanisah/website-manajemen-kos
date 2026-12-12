<?php

require_once '../../config/koneksi.php';
require_once '../../config/session.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$application_id = filter_var($_POST['application_id'] ?? null, FILTER_VALIDATE_INT);
$action = $_POST['action'] ?? '';
if (!isValidCsrfToken($_POST['csrf_token'] ?? null)) {
    header('Location: index.php?error=' . urlencode('Sesi formulir tidak valid. Muat ulang halaman.'));
    exit;
}
if (!$application_id || !in_array($action, ['approve', 'reject'], true)) {
    header('Location: index.php?error=' . urlencode('Permohonan atau tindakan tidak valid.'));
    exit;
}

try {
    mysqli_begin_transaction($conn);

    $application_stmt = mysqli_prepare(
        $conn,
        "SELECT a.*, k.status AS room_status, k.harga_per_bulan
         FROM permohonan_kamar a
         JOIN kamar k ON k.id = a.kamar_id
         WHERE a.id = ?
         FOR UPDATE"
    );
    mysqli_stmt_bind_param($application_stmt, 'i', $application_id);
    mysqli_stmt_execute($application_stmt);
    $application_result = mysqli_stmt_get_result($application_stmt);
    $application = mysqli_fetch_assoc($application_result);
    mysqli_stmt_close($application_stmt);

    if (!$application || $application['status'] !== 'pending') {
        mysqli_rollback($conn);
        header('Location: index.php?error=' . urlencode('Permohonan ini sudah diproses atau tidak ditemukan.'));
        exit;
    }

    $admin_id = (int)$_SESSION['user_id'];
    if ($action === 'reject') {
        $update_stmt = mysqli_prepare(
            $conn,
            "UPDATE permohonan_kamar
             SET status = 'ditolak', password_hash = NULL, processed_by = ?, processed_at = NOW()
             WHERE id = ? AND status = 'pending'"
        );
        mysqli_stmt_bind_param($update_stmt, 'ii', $admin_id, $application_id);
        mysqli_stmt_execute($update_stmt);
        mysqli_stmt_close($update_stmt);
        mysqli_commit($conn);
        header('Location: index.php?success=rejected');
        exit;
    }

    if ($application['room_status'] !== 'tersedia') {
        mysqli_rollback($conn);
        header('Location: index.php?error=' . urlencode('Kamar sudah tidak tersedia. Pengajuan belum disetujui.'));
        exit;
    }
    if (empty($application['password_hash'])) {
        mysqli_rollback($conn);
        header('Location: index.php?error=' . urlencode('Pengajuan ini tidak memiliki password akun yang valid.'));
        exit;
    }

    $existing_user_stmt = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ? LIMIT 1");
    mysqli_stmt_bind_param($existing_user_stmt, 's', $application['email']);
    mysqli_stmt_execute($existing_user_stmt);
    $existing_user_result = mysqli_stmt_get_result($existing_user_stmt);
    $email_in_use = mysqli_num_rows($existing_user_result) > 0;
    mysqli_stmt_close($existing_user_stmt);

    if ($email_in_use) {
        mysqli_rollback($conn);
        header('Location: index.php?error=' . urlencode('Email pemohon sudah digunakan akun lain. Tolak pengajuan ini atau hubungi pemohon.'));
        exit;
    }

    $user_stmt = mysqli_prepare(
        $conn,
        "INSERT INTO users (nama, email, password, role) VALUES (?, ?, ?, 'penghuni')"
    );
    mysqli_stmt_bind_param(
        $user_stmt,
        'sss',
        $application['nama'],
        $application['email'],
        $application['password_hash']
    );
    mysqli_stmt_execute($user_stmt);
    $user_id = mysqli_insert_id($conn);
    mysqli_stmt_close($user_stmt);

    $room_id = (int)$application['kamar_id'];
    $tenant_stmt = mysqli_prepare(
        $conn,
        "INSERT INTO penghuni (user_id, kamar_id, no_ktp, no_hp, tgl_masuk, status)
         VALUES (?, ?, NULL, ?, ?, 'aktif')"
    );
    mysqli_stmt_bind_param(
        $tenant_stmt,
        'iiss',
        $user_id,
        $room_id,
        $application['no_hp'],
        $application['tgl_masuk']
    );
    mysqli_stmt_execute($tenant_stmt);
    $tenant_id = mysqli_insert_id($conn);
    mysqli_stmt_close($tenant_stmt);

    $room_stmt = mysqli_prepare($conn, "UPDATE kamar SET status = 'terisi' WHERE id = ? AND status = 'tersedia'");
    mysqli_stmt_bind_param($room_stmt, 'i', $room_id);
    mysqli_stmt_execute($room_stmt);
    $room_updated = mysqli_stmt_affected_rows($room_stmt) === 1;
    mysqli_stmt_close($room_stmt);
    if (!$room_updated) {
        mysqli_rollback($conn);
        header('Location: index.php?error=' . urlencode('Kamar sudah tidak tersedia. Pengajuan belum disetujui.'));
        exit;
    }

    $entry_date = new DateTime($application['tgl_masuk']);
    $bill_month = $entry_date->format('Y-m');
    $due_date = $entry_date->format('Y-m-10');
    if ((int)$entry_date->format('d') > 10) {
        $entry_date->modify('first day of next month');
        $due_date = $entry_date->format('Y-m-10');
    }
    $monthly_price = (float)$application['harga_per_bulan'];
    $bill_stmt = mysqli_prepare(
        $conn,
        "INSERT INTO tagihan (penghuni_id, bulan_tagihan, total, status, jatuh_tempo)
         VALUES (?, ?, ?, 'belum_bayar', ?)"
    );
    mysqli_stmt_bind_param($bill_stmt, 'isds', $tenant_id, $bill_month, $monthly_price, $due_date);
    mysqli_stmt_execute($bill_stmt);
    mysqli_stmt_close($bill_stmt);

    $approve_stmt = mysqli_prepare(
        $conn,
        "UPDATE permohonan_kamar
         SET status = 'disetujui', password_hash = NULL, processed_by = ?, processed_at = NOW()
         WHERE id = ? AND status = 'pending'"
    );
    mysqli_stmt_bind_param($approve_stmt, 'ii', $admin_id, $application_id);
    mysqli_stmt_execute($approve_stmt);
    mysqli_stmt_close($approve_stmt);

    mysqli_commit($conn);
    header('Location: index.php?success=approved');
    exit;
} catch (mysqli_sql_exception $e) {
    mysqli_rollback($conn);
    error_log($e->getMessage());
    header('Location: index.php?error=' . urlencode('Permohonan tidak dapat diproses. Periksa data kamar dan email pemohon.'));
    exit;
}
