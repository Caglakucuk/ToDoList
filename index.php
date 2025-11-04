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
$username = isset($_SESSION['username']) ? $_SESSION['username'] : 'Kullanıcı';

$days_of_week = [
        'Pazartesi', 'Salı', 'Çarşamba', 'Perşembe',
        'Cuma', 'Cumartesi', 'Pazar'
];

$monday_this_week = date('Y-m-d', strtotime('monday this week'));
$sunday_this_week = date('Y-m-d', strtotime('sunday this week'));

try {
    $sql = "SELECT id, title, description, due_date, status 
            FROM tasks
            WHERE user_id = :user_id 
            AND due_date BETWEEN :start_date AND :end_date 
            ORDER BY due_date ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
            ':user_id' => $user_id,
            ':start_date' => $monday_this_week,
            ':end_date' => $sunday_this_week
    ]);
    $user_tasks = $stmt->fetchAll();

} catch (PDOException $e) {
    $user_tasks = [];
    $_SESSION['error_message'] = "Görevler yüklenirken bir veritabanı hatası oluştu: " . $e->getMessage();
}

$tasks_by_day_name = array_fill_keys($days_of_week, []);
$tasks_by_day_count = array_fill_keys($days_of_week, 0);

foreach ($user_tasks as $task) {

    $timestamp = strtotime($task['due_date']);

    $day_index = date('w', $timestamp);
    $day_names_map = [
            0 => 'Pazar', 1 => 'Pazartesi', 2 => 'Salı', 3 => 'Çarşamba',
            4 => 'Perşembe', 5 => 'Cuma', 6 => 'Cumartesi'
    ];

    $day_name = $day_names_map[$day_index];

    if (in_array($day_name, $days_of_week)) {
        $tasks_by_day_name[$day_name][] = $task;
        $tasks_by_day_count[$day_name]++;
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ana Sayfa | Görev Yöneticisi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">

    <style>
        :root {
            --soft-pink-bg: #fce4ec;
            --soft-pink-header: #ff80ab;
            --soft-pink-accent: #e91e63;
            --soft-pink-hover: #d81b60;
            --text-color: #4a4a4a;
            --card-border: #f8bbd0;
        }

        body {
            background-color: #ffffff;
            color: var(--text-color);
            min-height: 100vh;
        }

        .navbar {
            background-color: var(--soft-pink-header) !important;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        .navbar-brand, .navbar a {
            color: white !important;
        }
        .btn-logout {
            background-color: white;
            color: var(--soft-pink-accent);
            border-color: var(--soft-pink-accent);
            font-weight: bold;
            transition: all 0.3s ease;
        }
        .btn-logout:hover {
            background-color: var(--soft-pink-hover);
            color: white;
            border-color: var(--soft-pink-hover);
        }

        .welcome-header {
            color: var(--soft-pink-accent);
            font-weight: 700;
        }

        .task-card {
            border: 2px solid var(--card-border);
            border-radius: 1.25rem;
            transition: transform 0.3s ease-in-out, box-shadow 0.3s ease-in-out;
            height: 100%;
        }
        .task-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(233, 30, 99, 0.2);
        }

        .task-card .card-header {
            background-color: var(--soft-pink-header);
            color: white;
            font-weight: bold;
            border-radius: 1rem 1rem 0 0;
            padding: 0.75rem 1.25rem;
            display: flex;
            align-items: center;
        }

        .task-card .card-body {
            padding: 1rem 1.25rem;
            min-height: 120px;
        }

        .task-list {
            list-style: none;
            padding: 0;
        }

        .task-list li {
            padding: 0.5rem 0;
            border-bottom: 1px dashed #f8bbd0;
            font-size: 0.95rem;
            display: flex;
            align-items: center;
            justify-content: flex-start;
        }
        .task-list li:last-child {
            border-bottom: none;
        }
        .btn-outline-light:hover {
            color: var(--soft-pink-header) !important;
            background-color: white !important;
        }


        .task-list .task-title {
            margin-left: 5px;
            word-break: break-word;
            flex-grow: 1;
            margin-right: 5px;
        }
        /* Yeni Stil: Başlığın link stilini kaldırır */
        .task-list li a.task-title-link {
            color: var(--text-color); /* Metin rengini korur */
            text-decoration: none; /* Alt çizgiyi kaldırır */
        }
        /* Tamamlanmış görev linki stilini de ayarla */
        .task-list li a.task-title-link[style*="line-through"] {
            color: #aaa !important; /* Çizgili rengi korur */
        }
        .task-list li a.task-title-link:hover {
            color: var(--soft-pink-accent); /* Hover rengi */
            text-decoration: underline;
        }


        .status-link {
            text-decoration: none;
            line-height: 1;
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

<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php">📋 Görev Yöneticisi</a>
        <div class="d-flex align-items-center">
            <span class="text-white me-3 d-none d-sm-inline">
                Hoş Geldiniz, <?php echo htmlspecialchars($username); ?>!
            </span>
            <a class="btn btn-outline-light me-2" href="logout.php">
                <i class="fas fa-sign-out-alt"></i> Çıkış Yap
            </a>
        </div>
    </div>
</nav>

<div class="container mt-5 mb-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="welcome-header">Haftalık Görev Paneli</h1>
        <a href="addtask.php" class="btn btn-add-task fw-bold">
            <i class="fas fa-plus-circle me-1"></i> Yeni Görev Ekle
        </a>
    </div>

    <?php if (isset($_SESSION['success_message'])): ?>
        <div class="alert alert-success text-center mb-4">
            <?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?>
        </div>
    <?php endif; ?>
    <?php if (isset($_SESSION['error_message'])): ?>
        <div class="alert alert-danger text-center mb-4">
            <?php echo $_SESSION['error_message']; unset($_SESSION['error_message']); ?>
        </div>
    <?php endif; ?>

    <p class="lead text-center mb-5">Bu hafta (<?php echo date('d.m', strtotime($monday_this_week)); ?> - <?php echo date('d.m.Y', strtotime($sunday_this_week)); ?>) tamamlamanız gereken işler:</p>

    <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-4 g-4">

        <?php foreach ($days_of_week as $day): ?>
            <div class="col">
                <div class="card task-card shadow-sm">
                    <div class="card-header">
                        <i class="far fa-calendar-alt me-2"></i> <?php echo $day; ?>
                    </div>
                    <div class="card-body">

                        <ul class="task-list">
                            <?php
                            $current_tasks = $tasks_by_day_name[$day];

                            if (empty($current_tasks)) {
                                echo '<li class="no-task-message">Henüz görev yok!</li>';
                            } else {
                                foreach ($current_tasks as $task) {

                                    $task_style = $task['status'] === 'completed' ? 'text-decoration: line-through; color: #aaa;' : '';

                                    if ($task['status'] === 'completed') {
                                        $status_icon = '<a href="completetask.php?id=' . $task['id'] . '" class="text-success status-link" title="Görevi Beklemeye Al">';
                                        $status_icon .= '<i class="fas fa-check-circle me-2 mt-1"></i>';
                                        $status_icon .= '</a>';
                                    } else {
                                        $status_icon = '<a href="completetask.php?id=' . $task['id'] . '" class="text-warning status-link" title="Görevi Tamamla">';
                                        $status_icon .= '<i class="fas fa-hourglass-half me-2 mt-1"></i>';
                                        $status_icon .= '</a>';
                                    }

                                    $delete_link = '<a href="deletetask.php?id=' . $task['id'] . '" 
                                                      onclick="return confirm(\'Bu görevi silmek istediğinizden emin misiniz? Bu işlem geri alınamaz.\')"
                                                      class="text-danger ms-auto" title="Görevi Sil">';
                                    $delete_link .= '<i class="fas fa-trash-alt"></i>';
                                    $delete_link .= '</a>';

                                    echo '<li>';

                                    echo '<div class="d-flex align-items-start flex-grow-1">';
                                    echo $status_icon;

                                    // *** GÖREV BAŞLIĞI ARTIK taskdetail.php'YE BAĞLANTI VERİYOR ***
                                    echo '<a href="taskdetail.php?id=' . $task['id'] . '" 
                                           class="task-title-link task-title" 
                                           style="' . $task_style . '">';
                                    echo htmlspecialchars($task['title']);
                                    echo '</a>';
                                    // ***************************************************************

                                    echo '</div>';

                                    echo $delete_link;

                                    echo '</li>';
                                }
                            }
                            ?>
                        </ul>

                        <p class="text-center text-muted mt-3 mb-0 task-counter" style="font-size: 0.85rem;">
                            Bugün için <?php echo $tasks_by_day_count[$day]; ?> görev var.
                        </p>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>