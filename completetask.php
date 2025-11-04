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
        $sql_select = "SELECT status FROM tasks WHERE id = :task_id AND user_id = :user_id";
        $stmt_select = $pdo->prepare($sql_select);
        $stmt_select->execute([':task_id' => $task_id, ':user_id' => $user_id]);
        $task = $stmt_select->fetch();

        if ($task) {
            $new_status = ($task['status'] === 'completed') ? 'pending' : 'completed';
            $success_msg = ($new_status === 'completed') ? "Görev tamamlandı olarak işaretlendi!" : "Görev beklemede durumuna geri alındı.";

            $sql_update = "UPDATE tasks SET status = :new_status WHERE id = :task_id AND user_id = :user_id";

            $stmt_update = $pdo->prepare($sql_update);
            $stmt_update->execute([
                ':new_status' => $new_status,
                ':task_id' => $task_id,
                ':user_id' => $user_id
            ]);

            $_SESSION['success_message'] = $success_msg;

        } else {
            $_SESSION['error_message'] = "Görev bulunamadı veya yetkiniz yok.";
        }

    } catch (PDOException $e) {
        $_SESSION['error_message'] = "Görevin durumu güncellenirken bir veritabanı hatası oluştu: " . $e->getMessage();
    }
} else {
    $_SESSION['error_message'] = "İşlem için geçerli görev ID'si sağlanmadı.";
}

header('Location: index.php');
exit;
?>