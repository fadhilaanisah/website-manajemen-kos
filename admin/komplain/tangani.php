<?php
/* admin/komplain/tangani.php */
require_once '../../config/koneksi.php';
require_once '../../config/session.php';
requireAdmin();

$id   = intval($_GET['id'] ?? 0);
$aksi = $_GET['aksi'] ?? '';
$admin = $_SESSION['user_id'];

if (!in_array($aksi,['proses','selesai']) || !$id) { header("Location: index.php"); exit; }

if ($aksi === 'proses') {
    mysqli_query($conn,"UPDATE komplain SET status='diproses', ditangani_oleh=$admin WHERE id=$id");
} else {
    mysqli_query($conn,"UPDATE komplain SET status='selesai' WHERE id=$id");
}
header("Location: index.php?success=1"); exit;
