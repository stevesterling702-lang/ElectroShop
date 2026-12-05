<?php
require_once __DIR__ . '/../includes/session.php';
require_once '../includes/db.php';

$isLoggedIn = isset($_SESSION['user_id']);
$userName   = $isLoggedIn ? $_SESSION['user_name'] : '';

// Nombre d'articles dans le panier
$nbPanier = 0;
if ($isLoggedIn) {
    $uid      = (int)$_SESSION['user_id'];
    $result   = mysqli_query($conn, "SELECT COALESCE(SUM(quantite), 0) as total FROM panier WHERE user_id = $uid");
    $row      = mysqli_fetch_assoc($result);
    $nbPanier = (int)$row['total'];
}

$error   = '';
$success = '';

// ── Traitement du formulaire ──────────────────────
csrf_require();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nom     = trim($_POST['nom'] ?? '');
    $email   = trim($_POST['email'] ?? '');
    $sujet   = trim($_POST['sujet'] ?? '');
    $message = trim($_POST['message'] ?? '');

    // Vérifications
    if (empty($nom) || empty($email) || empty($sujet) || empty($message)) {
        $error = "Veuillez remplir tous les champs !";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Adresse email invalide !";
    } elseif (strlen($message) < 10) {
        $error = "Votre message est trop court !";
    } else {
        //  Enregistrement du message en BDD
        try {
            db_execute($conn,
                "INSERT INTO messages (nom, email, sujet, message) VALUES (?, ?, ?, ?)",
                'ssss', [$nom, $email, $sujet, $message]
            );
            $success = "Merci " . e($nom) . " ! Votre message a bien été envoyé. Nous vous répondrons sous 24h.";
            // Vider les champs après envoi
            $_POST = [];
        } catch (RuntimeException $ex) {
            error_log($ex->getMessage());
            $error = "Erreur lors de l'envoi. Réessayez !";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ElectroShop — Contact</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.0/css/all.min.css"
          integrity="sha512-DxV+EoADOkOygM4IR9yXP8Sb2qwgidEmeqAEmDKIOfPRQZOWbXCzLC6vjbZyy0vPisbH2SyW27+ddLVCN+OMzQ=="
          crossorigin="anonymous" referrerpolicy="no-referrer">
    <link rel="stylesheet" href="../css/contact.css">
</head>
<body>

<!-- ═══════ HEADER ═══════ -->
<header class="header-dark">
    <div class="logo">
        <a href="../Acceuil.php">Electro<span>Shop</span></a>
    </div>
    <nav>
        <ul>
            <li><a href="../Acceuil.php">Accueil</a></li>
            <li><a href="./products.php">Boutique</a></li>
            <li><a href="./orders.php">Commande</a></li>
            <li><a href="./contact.php" class="actif">Contact</a></li>
        </ul>
    </nav>
    <div class="header-icons">
        <a class="icon-btn" href="./products.php" aria-label="Recherche">
            <i class="fa-solid fa-magnifying-glass"></i>
        </a>
        <a class="icon-btn" href="<?= $isLoggedIn ? './panier.php' : './connection.php' ?>" aria-label="Panier">
            <i class="fa-solid fa-cart-shopping"></i>
            <?php if ($nbPanier > 0): ?>
                <span class="cart-badge"><?= $nbPanier ?></span>
            <?php endif; ?>
        </a>
        <?php if ($isLoggedIn): ?>
            <div class="auth-chip user-chip">
                <i class="fa-solid fa-user"></i>
                <span><?= htmlspecialchars($userName) ?></span>
            </div>
            <a class="auth-chip logout-chip" href="../php/logout.php">
                <i class="fa-solid fa-right-from-bracket"></i>
                <span>Logout</span>
            </a>
        <?php else: ?>
            <a class="auth-chip login-chip" href="./connection.php">
                <i class="fa-solid fa-user"></i>
                <span>Connexion</span>
            </a>
        <?php endif; ?>
    </div>
</header>

<!-- ═══════ CONTENU ═══════ -->
<main class="page-shell">
    <section class="page-heading">
        <span class="page-kicker"><i class="fa-solid fa-headset"></i> Assistance</span>
        <h1>Contact</h1>
        <p>Besoin d'un renseignement, d'un devis ou d'une assistance ? Écrivez-nous et notre équipe vous répondra rapidement.</p>
    </section>

    <section class="contact-layout">

        <!-- ── Formulaire ── -->
        <div class="contact-card">

            <!-- Alerte erreur -->
            <?php if ($error): ?>
                <div class="alert alert-error">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <?= e($error) ?>
                </div>
            <?php endif; ?>

            <!-- Alerte succès -->
            <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="fa-solid fa-circle-check"></i>
                    <?= $success ?>
                </div>
            <?php endif; ?>

            <form class="contact-form" action="" method="post">
                <?= csrf_field() ?>

                <div class="form-row">
                    <div class="input-group">
                        <label for="nom">Nom</label>
                        <input id="nom" name="nom" type="text"
                               placeholder="Votre nom complet"
                               value="<?= htmlspecialchars($_POST['nom'] ?? ($isLoggedIn ? $userName : '')) ?>"
                               required>
                    </div>
                    <div class="input-group">
                        <label for="email">Email</label>
                        <input id="email" name="email" type="email"
                               placeholder="votre@email.com"
                               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                               required>
                    </div>
                </div>

                <div class="input-group">
                    <label for="sujet">Sujet</label>
                    <select id="sujet" name="sujet" required>
                        <option value="">-- Choisissez un sujet --</option>
                        <option value="Commande" <?= (($_POST['sujet'] ?? '') === 'Commande') ? 'selected' : '' ?>>Suivi de commande</option>
                        <option value="Produit"  <?= (($_POST['sujet'] ?? '') === 'Produit')  ? 'selected' : '' ?>>Information produit</option>
                        <option value="Paiement" <?= (($_POST['sujet'] ?? '') === 'Paiement') ? 'selected' : '' ?>>Problème de paiement</option>
                        <option value="Livraison"<?= (($_POST['sujet'] ?? '') === 'Livraison')? 'selected' : '' ?>>Livraison</option>
                        <option value="Retour"   <?= (($_POST['sujet'] ?? '') === 'Retour')   ? 'selected' : '' ?>>Retour produit</option>
                        <option value="Autre"    <?= (($_POST['sujet'] ?? '') === 'Autre')    ? 'selected' : '' ?>>Autre</option>
                    </select>
                </div>

                <div class="input-group">
                    <label for="message">Message</label>
                    <textarea id="message" name="message"
                              placeholder="Écrivez votre message ici..."
                              required><?= htmlspecialchars($_POST['message'] ?? '') ?></textarea>
                </div>

                <button class="submit-btn" type="submit">
                    <i class="fa-solid fa-paper-plane"></i> Envoyer le message
                </button>

            </form>
        </div>

        <!-- ── Infos contact ── -->
        <aside class="contact-info">
            <h2>Nos coordonnées</h2>
            <p>ElectroShop accompagne ses clients partout au Cameroun avec un service simple, rapide et humain.</p>

            <div class="info-list">
                <div class="info-item">
                    <i class="fa-solid fa-envelope"></i>
                    <div>
                        <strong>Email</strong>
                        <span>support@electroshop.cm</span>
                    </div>
                </div>
                <div class="info-item">
                    <i class="fa-solid fa-phone"></i>
                    <div>
                        <strong>Téléphone</strong>
                        <span>+237 6 75 34 11 22</span>
                    </div>
                </div>
                <div class="info-item">
                    <i class="fa-solid fa-mobile-screen"></i>
                    <div>
                        <strong>WhatsApp</strong>
                        <span>+237 6 75 34 11 22</span>
                    </div>
                </div>
                <div class="info-item">
                    <i class="fa-solid fa-location-dot"></i>
                    <div>
                        <strong>Localisation</strong>
                        <span>Douala, Cameroun</span>
                    </div>
                </div>
                <div class="info-item">
                    <i class="fa-solid fa-clock"></i>
                    <div>
                        <strong>Horaires</strong>
                        <span>Lun–Sam : 8h00 – 18h00</span>
                    </div>
                </div>
            </div>

            <!-- Réseaux sociaux -->
            <div class="social-links">
                <a href="#" class="social-btn" title="Facebook">
                    <i class="fa-brands fa-facebook-f"></i>
                </a>
                <a href="#" class="social-btn" title="Instagram">
                    <i class="fa-brands fa-instagram"></i>
                </a>
                <a href="#" class="social-btn" title="WhatsApp">
                    <i class="fa-brands fa-whatsapp"></i>
                </a>
            </div>
        </aside>

    </section>
</main>

<!-- ═══════ FOOTER ═══════ -->
<footer>
    <div class="footer-top">
        <div class="footer-brand">
            <span class="footer-logo">Electro<span>Shop</span></span>
            <p>Votre boutique électronique de confiance. Les meilleures marques au meilleur prix, livrées chez vous.</p>
        </div>
        <div class="footer-col">
            <h4>Boutique</h4>
            <ul>
                <li><a href="./products.php">Produits</a></li>
                <li><a href="./products.php">Nouveautés</a></li>
                <li><a href="./orders.php">Commandes</a></li>
            </ul>
        </div>
        <div class="footer-col">
            <h4>Mon compte</h4>
            <ul>
                <li><a href="./connection.php">Connexion</a></li>
                <li><a href="./inscription.php">Inscription</a></li>
                <li><a href="./orders.php">Mes commandes</a></li>
                <li><a href="./contact.php">Contact</a></li>
            </ul>
        </div>
        <div class="footer-col">
            <h4>Aide</h4>
            <ul>
                <li><a href="./contact.php">Contact</a></li>
                <li><a href="./contact.php">Livraison</a></li>
                <li><a href="./contact.php">Retours</a></li>
                <li><a href="./contact.php">FAQ</a></li>
            </ul>
        </div>
    </div>
    <div class="footer-bottom">
        <span>&copy; 2026 ElectroShop. Tous droits réservés.</span>
        <span>Fait avec soin au <a href="./contact.php">Cameroun</a></span>
    </div>
</footer>

<!-- ── Style alertes + select + social ── -->
<style>
.alert {
    padding: 12px 16px; border-radius: 10px;
    font-size: 13px; font-weight: 500;
    margin-bottom: 20px;
    display: flex; align-items: center; gap: 10px;
}
.alert-error   { background: #fff0f0; color: #e74c3c; border: 1px solid rgba(231,76,60,.2); }
.alert-success { background: #f0fff4; color: #27ae60; border: 1px solid rgba(39,174,96,.2); }

select {
    width: 100%;
    padding: 12px 16px;
    border-radius: 10px;
    border: 1.5px solid #eee;
    font-family: 'Poppins', sans-serif;
    font-size: 14px; color: #222;
    background: #fff;
    appearance: none;
    cursor: pointer;
    transition: border-color .2s;
    outline: none;
}
select:focus { border-color: #ff4242; }

.social-links {
    display: flex; gap: 10px;
    margin-top: 24px;
}
.social-btn {
    width: 40px; height: 40px;
    border-radius: 50%;
    background: #f5f5f5;
    color: #555;
    display: flex; align-items: center; justify-content: center;
    font-size: 16px; text-decoration: none;
    transition: all .2s;
}
.social-btn:hover { background: #ff4242; color: #fff; transform: translateY(-3px); }
</style>

</body>
</html>