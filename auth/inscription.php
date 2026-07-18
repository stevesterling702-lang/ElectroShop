<?php
session_start();
require_once '../includes/db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    //  CORRECTION 1 : 'nom' correspond au name="nom" du HTML
    $username = mysqli_real_escape_string($conn, $_POST['nom']);
    $email    = mysqli_real_escape_string($conn, $_POST['email']);
    $password = $_POST['password'];
    //  CORRECTION 2 : 'confirm-password' avec tiret comme dans le HTML
    $confirm  = $_POST['confirm-password'];

    if (empty($username) || empty($email) || empty($password)) {
        $error = "Tous les champs sont obligatoires !";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Adresse email invalide !";

    } elseif (strlen($password) < 6) {
        $error = "Le mot de passe doit avoir au moins 6 caractères !";

    } elseif ($password !== $confirm) {
        $error = "Les mots de passe ne correspondent pas !";

    } else {

        $check = mysqli_query($conn, "SELECT id FROM utilisateurs WHERE email = '$email'");

        if (mysqli_num_rows($check) > 0) {
            $error = "Cet email est déjà utilisé !";

        } else {

            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            $sql = "INSERT INTO utilisateurs (role_id, user_name, email, user_password)
                    VALUES (2, '$username', '$email', '$hashed_password')";

            if (mysqli_query($conn, $sql)) {

                $new_user_id = mysqli_insert_id($conn);

                $_SESSION['user_id']   = $new_user_id;
                $_SESSION['user_name'] = $username;
                $_SESSION['role']      = 'client';

                header('Location: ../Acceuil.php');
                exit();

            } else {
                $error = "Erreur lors de l'inscription. Réessayez !";
            }
        }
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
    <title>Inscription — ElectroShop</title>
</head>
<body>
    <div class="container">

       
        <form method="post" action="">
            <h2>Register</h2>
            <p>Create a new account to get started</p>

          
            <?php if ($error): ?>
                <div class="error-msg">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <?= $error ?>
                </div>
            <?php endif; ?>

            <div class="input-icon">
                <i class="fa-solid fa-user"></i>
              
                <input type="text" name="nom" placeholder="Full Name"
                       value="<?= htmlspecialchars($_POST['nom'] ?? '') ?>" >
            </div>

            <div class="input-icon">
                <i class="fa-solid fa-envelope"></i>
               
                <input type="email" name="email" placeholder="Email Address"
                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" >
            </div>

            <div class="input-icon">
                <i class="fa-solid fa-lock"></i>
              
                <input type="password" name="password" placeholder="Password" >
            </div>

            <div class="input-icon">
                <i class="fa-solid fa-lock"></i>
               
                <input type="password" name="confirm-password" placeholder="Confirm Password" >
            </div>

           
            <button type="submit">Sign up</button>

          
            <p>Already have an account ? <a href="./login.php">Login</a></p>

        </form>
    </div>
</body>
</html>
