<?php
require_once __DIR__ . '/../includes/session.php';
require_once '../includes/db.php';

$error = '';
$email = '';

csrf_require();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $user = db_select_one($conn,
        "SELECT u.*, r.nom AS role
         FROM utilisateurs u
         JOIN roles r ON u.role_id = r.id
         WHERE u.email = ?",
        's', [$email]
    );

    if ($user && !$user['is_active']) {
        $error = "Ce compte est désactivé. Contactez l'administrateur.";

    } elseif ($user && password_verify($password, $user['user_password'])) {

        // Nouvel identifiant de session pour éviter la fixation de session
        session_regenerate_id(true);

        $_SESSION['user_id']   = $user['id'];
        $_SESSION['user_name'] = $user['user_name'];
        $_SESSION['role']      = $user['role'];

        if ($user['role'] === 'admin') {
            header('Location: ../admin/dashboard.php');
        } else {
            header('Location: ../Acceuil.php');
        }
        exit();

    } else {
        $error = "Email ou mot de passe incorrect !";
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.0/css/all.min.css"
        integrity="sha512-DxV+EoADOkOygM4IR9yXP8Sb2qwgidEmeqAEmDKIOfPRQZOWbXCzLC6vjbZyy0vPisbH2SyW27+ddLVCN+OMzQ=="
        crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link rel="stylesheet" href="../assets/css/auth.css">
    <title>Connexion — ElectroShop</title>
</head>
<body>
    <div class="container">

       
        <form action="" method="post">
            <?= csrf_field() ?>
            <h2>Login</h2>
            <p>Welcome back! Please login to your account</p>
            <?php if ($error): ?>
                <div class="error-msg">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <?= e($error) ?>
                </div>
            <?php endif; ?>

            <div class="input-icon">
                <i class="fa-solid fa-envelope"></i>
                <input type="email" name="email" placeholder="Email Address"
                       value="<?= e($email) ?>" required>
            </div>

            <div class="input-icon">
                <i class="fa-solid fa-lock"></i>
                <input type="password" name="password" placeholder="Password" required>
            </div>

           
            <button type="submit">Login</button>

            
            <p>Don't have an account ? <a href="./inscription.php">Sign Up</a></p>

        </form>
    </div>
</body>
</html>
