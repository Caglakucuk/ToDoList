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
$message = '';

$today = date('Y-m-d');
$monday_this_week = date('Y-m-d', strtotime('monday this week'));
$sunday_this_week = date('Y-m-d', strtotime('sunday this week'));

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['task_title'])) {

    $title = trim($_POST['task_title']);
    $date = $_POST['task_date'];
    $description = trim($_POST['task_description']);

    if (empty($title) || empty($date)) {
        $message = '<div class="alert alert-danger">Başlık ve Bitiş Tarihi alanları boş bırakılamaz!</div>';

    } elseif ($date < $monday_this_week || $date > $sunday_this_week) {
        $message = '<div class="alert alert-warning">Sadece **bu hafta** (' . date('d.m', strtotime($monday_this_week)) . ' - ' . date('d.m', strtotime($sunday_this_week)) . ') için görev ekleyebilirsiniz.</div>';
    } else {

        try {
            $sql = "INSERT INTO tasks (user_id, title, description, due_date, status) 
                    VALUES (:user_id, :title, :description, :due_date, 'pending')";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                ':user_id' => $user_id,
                ':title' => $title,
                ':description' => $description,
                ':due_date' => $date
            ]);

            $_SESSION['success_message'] = 'Görev başarıyla eklendi! (Bitiş Tarihi: ' . date('d.m.Y', strtotime($date)) . ')';
            header('Location: index.php');
            exit;

        } catch (PDOException $e) {
            $message = '<div class="alert alert-danger">Görev eklenirken bir veritabanı hatası oluştu: ' . $e->getMessage() . '</div>';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Yeni Görev Ekle</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        :root {
            --soft-pink-bg: #fce4ec;
            --soft-pink-header: #ff80ab;
            --soft-pink-accent: #e91e63;
            --soft-pink-hover: #d81b60;
        }

        body {
            background-color: var(--soft-pink-bg);
            color: #4a4a4a;
            min-height: 100vh;
        }
        .container {
            max-width: 600px;
        }
        .card {
            border: none;
            border-radius: 1rem;
            box-shadow: 0 10px 25px rgba(233, 30, 99, 0.1);
        }
        .card-header {
            background-color: var(--soft-pink-header);
            color: white;
            font-weight: bold;
            border-radius: 1rem 1rem 0 0;
        }
        .btn-add-task {
            background-color: var(--soft-pink-accent);
            border-color: var(--soft-pink-accent);
            color: white;
            transition: background-color 0.3s ease;
        }
        .btn-add-task:hover {
            background-color: var(--soft-pink-hover);
            border-color: var(--soft-pink-hover);
            color: white;
        }
    </style>
</head>
<body>

<div class="container mt-5">
    <div class="card">
        <div class="card-header">
            <h4 class="mb-0"><i class="fas fa-plus-square me-2"></i> Yeni Görev Ekle</h4>
        </div>
        <div class="card-body">

            <?php echo $message; ?>
            <p class="text-muted small mb-3">
                <i class="fas fa-info-circle me-1"></i> Görev paneli sadece **Bu Hafta** (<?php echo date('d.m.Y', strtotime($monday_this_week)); ?> - <?php echo date('d.m.Y', strtotime($sunday_this_week)); ?>) bitiş tarihli görevleri desteklemektedir.
            </p>

            <form action="addtask.php" method="POST">

                <div class="mb-3">
                    <label for="task_title" class="form-label fw-bold">Görev Başlığı <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="task_title" name="task_title" required placeholder="Örn: Proje dokümantasyonunu tamamla">
                </div>

                <div class="mb-3">
                    <label for="task_date" class="form-label fw-bold">Bitiş Tarihi <span class="text-danger">*</span></label>
                    <input type="date" class="form-control" id="task_date" name="task_date"
                           required
                           min="<?php echo $monday_this_week; ?>"
                           max="<?php echo $sunday_this_week; ?>"
                           value="<?php echo $today; ?>">
                </div>

                <div class="mb-4">
                    <label for="task_description" class="form-label fw-bold">Açıklama (İsteğe Bağlı)</label>
                    <textarea class="form-control" id="task_description" name="task_description" rows="3" placeholder="Görevin detayları..."></textarea>
                </div>

                <div class="d-flex justify-content-between">
                    <a href="index.php" class="btn btn-secondary"><i class="fas fa-arrow-left me-1"></i> Geri Dön</a>
                    <button type="submit" class="btn btn-add-task fw-bold"><i class="fas fa-save me-1"></i> Görevi Kaydet</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>