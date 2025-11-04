<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

include 'dbconfig.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$task_id = isset($_GET['id']) ? $_GET['id'] : null;

if ($task_id) {
    try {
        global $pdo;


        $sql = "DELETE FROM tasks WHERE id = :task_id AND user_id = :user_id";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':task_id' => $task_id,
            ':user_id' => $user_id
        ]);

        if ($stmt->rowCount() > 0) {
            $_SESSION['success_message'] = "Görev başarıyla silindi!";
        } else {
            $_SESSION['error_message'] = "Silinecek görev bulunamadı veya yetkiniz yok.";
        }

    } catch (PDOException $e) {
        $_SESSION['error_message'] = "Görevi silerken bir veritabanı hatası oluştu: " . $e->getMessage();
    }
} else {
    $_SESSION['error_message'] = "Silme işlemi için geçerli görev ID'si sağlanmadı.";
}

header('Location: index.php');
exit;
?>