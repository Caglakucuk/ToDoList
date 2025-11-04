<?php
global $pdo;
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

require 'dbconfig.php';

$error_message = '';
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim(htmlspecialchars(isset($_POST['username']) ? $_POST['username'] : ''));
    $email    = trim(htmlspecialchars(isset($_POST['email']) ? $_POST['email'] : ''));
    $password = isset($_POST['password']) ? $_POST['password'] : '';

    if (empty($username) || empty($email) || empty($password)) {
        $error_message = "Lütfen tüm alanları doldurun.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Geçersiz e-posta formatı.";
    } elseif (strlen($password) < 6) {
        $error_message = "Şifreniz en az 6 karakter olmalıdır.";
    }

    if (empty($error_message)) {
        try {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = :email OR username = :username");
            $stmt->execute(['email' => $email, 'username' => $username]);
            $count = $stmt->fetchColumn();

            if ($count > 0) {
                $error_message = "Bu e-posta adresi veya kullanıcı adı zaten kullanımda.";
            } else {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO users (username, email, password) VALUES (:username, :email, :password)");

                $stmt->execute([
                        'username' => $username,
                        'email'    => $email,
                        'password' => $hashed_password
                ]);

                $_SESSION['success_message'] = "Kayıt başarılı! Şimdi giriş yapabilirsiniz.";
                header("Location: login.php");
                exit();
            }

        } catch (\PDOException $e) {
            $error_message = "Kayıt sırasında bir veritabanı hatası oluştu.";
        }
    }
}

$session_error = isset($_SESSION['error_message']) ? $_SESSION['error_message'] : '';
unset($_SESSION['error_message']);

$session_success = isset($_SESSION['success_message']) ? $_SESSION['success_message'] : '';
unset($_SESSION['success_message']);
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kayıt Ol | Görev Sistemi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        :root {
            --soft-pink-bg: #fce4ec;
            --soft-pink-header: #ff80ab;
            --soft-pink-accent: #e91e63;
            --soft-pink-hover: #d81b60;
            --text-color: #4a4a4a;
        }

        body {
            background-color: #ffffff;
            color: var(--text-color);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .navbar {
            background-color: var(--soft-pink-header) !important;
        }
        .navbar-brand, .navbar a {
            color: white !important;
        }
        .btn-outline-light:hover {
            color: var(--soft-pink-header) !important;
            background-color: white !important;
        }

        .card {
            border: none;
            border-radius: 1rem;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }

        .card-header {
            background-color: var(--soft-pink-header) !important;
            color: white !important;
            border-radius: 1rem 1rem 0 0 !important;
            border-bottom: none;
            padding: 1.5rem;
        }

        .btn-primary {
            background-color: var(--soft-pink-accent);
            border-color: var(--soft-pink-accent);
            transition: all 0.3s ease;
        }
        .btn-primary:hover {
            background-color: var(--soft-pink-hover);
            border-color: var(--soft-pink-hover);
        }

        .card-footer a {
            color: var(--soft-pink-accent);
            font-weight: bold;
            text-decoration: none;
        }
        .card-footer a:hover {
            text-decoration: underline;
        }

        .form-control:focus {
            border-color: var(--soft-pink-header);
            box-shadow: 0 0 0 0.25rem rgba(255, 128, 171, 0.25);
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand" href="index.html">📋 Görev Yöneticisi</a>
        <div class="d-flex">
            <a class="btn btn-outline-light me-2" href="login.php">Giriş Yap</a>
            <a class="btn btn-outline-light me-2" href="register.php">Kayıt Ol</a>
        </div>
    </div>
</nav>

<div class="container my-auto pt-5 pb-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card shadow-lg">
                <div class="card-header text-center">
                    <h4 class="mb-0">Yeni Hesap Oluştur</h4>
                </div>
                <div class="card-body p-4">

                    <?php if (!empty($error_message)): ?>
                        <div class="alert alert-danger" role="alert">
                            <?php echo $error_message; ?>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($session_error)): ?>
                        <div class="alert alert-danger" role="alert">
                            <?php echo $session_error; ?>
                        </div>
                    <?php endif; ?>

                    <form action="register.php" method="POST">

                        <div class="mb-3">
                            <label for="username" class="form-label">Kullanıcı Adı</label>
                            <input type="text" class="form-control" id="username" name="username" required
                                   value="<?php echo htmlspecialchars(isset($username) ? $username : ''); ?>">
                        </div>

                        <div class="mb-3">
                            <label for="email" class="form-label">E-posta Adresi</label>
                            <input type="email" class="form-control" id="email" name="email" required
                                   value="<?php echo htmlspecialchars(isset($email) ? $email : ''); ?>">
                        </div>

                        <div class="mb-4">
                            <label for="password" class="form-label">Şifre</label>
                            <input type="password" class="form-control" id="password" name="password" required>
                            <div class="form-text">Güçlü bir şifre seçin.</div>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary btn-lg">Kaydol</button>
                        </div>
                    </form>
                </div>
                <div class="card-footer text-center py-3">
                    <small>Zaten hesabınız var mı? <a href="login.php">Giriş Yapın!</a></small>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
