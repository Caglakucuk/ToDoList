<?php
global $pdo;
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
$task = null;
$error_message = '';

if ($task_id) {
    try {
        $sql = "SELECT id, title, description, due_date, status 
                FROM tasks
                WHERE id = :task_id AND user_id = :user_id";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([':task_id' => $task_id, ':user_id' => $user_id]);
        $task = $stmt->fetch();

        if (!$task) {
            $error_message = "Hata: Görev bulunamadı veya bu görevi görüntüleme yetkiniz yok.";
        }

    } catch (PDOException $e) {
        $error_message = "Veritabanı hatası: Görev detayları yüklenemedi. " . $e->getMessage();
    }
} else {
    $error_message = "Hata: Görüntülemek için geçerli bir görev ID'si sağlanmadı.";
}

$status_text = '';
$status_class = '';
if ($task) {
    if ($task['status'] === 'completed') {
        $status_text = 'Tamamlandı';
        $status_class = 'bg-success';
    } else {
        $status_text = 'Beklemede';
        $status_class = 'bg-warning text-dark';
    }
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Görev Detayları | <?php echo $task ? htmlspecialchars($task['title']) : 'Hata'; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">

    <style>
        :root {
            --soft-pink-bg: #fce4ec;
            --soft-pink-header: #ff80ab;
            --soft-pink-accent: #e91e63;
        }

        body {
            background-color: var(--soft-pink-bg);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .task-detail-card {
            max-width: 700px;
            width: 100%;
            border-radius: 1.5rem;
            box-shadow: 0 10px 30px rgba(233, 30, 99, 0.2);
        }

        .task-detail-card .card-header {
            background-color: var(--soft-pink-header);
            color: white;
            font-size: 1.5rem;
            font-weight: bold;
            border-radius: 1.5rem 1.5rem 0 0;
            padding: 1.5rem;
        }

        .btn-action {
            font-weight: bold;
        }
    </style>

</head>
<body>

<div class="container">
    <div class="card task-detail-card mx-auto">
        <?php if ($error_message): ?>
            <div class="alert alert-danger p-4 mb-0" role="alert">
                <?php echo $error_message; ?>
                <div class="mt-3"><a href="index.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Ana Sayfaya Dön</a></div>
            </div>
        <?php elseif ($task): ?>
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="text-truncate"><i class="fas fa-clipboard-list me-2"></i> <?php echo htmlspecialchars($task['title']); ?></span>
                <span class="badge <?php echo $status_class; ?> fs-6 py-2 px-3"><?php echo $status_text; ?></span>
            </div>
            <div class="card-body p-5">

                <h6 class="text-muted mb-3"><i class="far fa-calendar-alt me-1"></i> Bitiş Tarihi:</h6>
                <p class="fs-5 fw-bold text-danger mb-4"><?php echo date('d.m.Y', strtotime($task['due_date'])); ?></p>

                <h6 class="text-muted mb-3"><i class="fas fa-info-circle me-1"></i> Görev Açıklaması:</h6>
                <div class="alert alert-light border border-secondary-subtle p-3 mb-4">
                    <?php
                    echo nl2br(htmlspecialchars(isset($task['description']) ? $task['description'] : 'Bu görev için detaylı bir açıklama sağlanmamıştır.'));
                    ?>
                </div>

                <hr class="my-4">

                <div class="d-flex justify-content-between">

                    <?php if ($task['status'] === 'completed'): ?>
                        <a href="completetask.php?id=<?php echo $task['id']; ?>" class="btn btn-warning btn-action">
                            <i class="fas fa-undo"></i> Beklemeye Al
                        </a>
                    <?php else: ?>
                        <a href="completetask.php?id=<?php echo $task['id']; ?>" class="btn btn-success btn-action">
                            <i class="fas fa-check"></i> Tamamlandı Olarak İşaretle
                        </a>
                    <?php endif; ?>

                    <a href="deletetask.php?id=<?php echo $task['id']; ?>"
                       onclick="return confirm('Bu görevi kalıcı olarak silmek istediğinizden emin misiniz?')"
                       class="btn btn-danger btn-action">
                        <i class="fas fa-trash-alt"></i> Görevi Sil
                    </a>
                </div>

                <div class="mt-4 text-center">
                    <a href="index.php" class="btn btn-outline-secondary"><i class="fas fa-arrow-left"></i> Ana Sayfaya Dön</a>
                </div>

            </div>
        <?php endif; ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>