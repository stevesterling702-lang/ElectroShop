<!-- <?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$currentPage = $currentPage ?? '';
$forceDarkHeader = $forceDarkHeader ?? false;
$isLoggedIn = isset($_SESSION['user_id']);

$navItems = [
    'home' => ['./Acceuil.php', 'Accueil'],
    'products' => ['./products.php', 'Boutique'],
    'orders' => ['./mes_commandes.php', 'Commandes'],
    'contact' => ['./profil.php', 'Mon compte'],
];
?>
<header id="siteHeader" class="<?= $forceDarkHeader ? 'header-dark' : '' ?>">
    <div class="logo">
        <a href="./Acceuil.php">Electro<span>Shop</span></a>
    </div>

    <nav>
        <ul>
            <?php foreach ($navItems as $key => [$href, $label]): ?>
                <li><a href="<?= $href ?>" class="<?= $currentPage === $key ? 'actif' : '' ?>"><?= $label ?></a></li>
            <?php endforeach; ?>
        </ul>
    </nav>

    <div class="header-icons">
        <a class="icon-btn" href="./products.php" aria-label="Catalogue">
            <i class="fa-solid fa-magnifying-glass"></i>
        </a>

        <a class="icon-btn" href="./panier.php" aria-label="Panier">
            <i class="fa-solid fa-cart-shopping"></i>
            <span class="cart-badge"><?= $isLoggedIn ? '1' : '0' ?></span>
        </a>

        <?php if ($isLoggedIn): ?>
            <a class="auth-chip profile-chip" href="./profil.php">
                <i class="fa-solid fa-user"></i>
                <span><?= htmlspecialchars($_SESSION['user_name']) ?></span>
            </a>
            <a class="auth-chip logout-chip" href="../php/logout.php">
                <i class="fa-solid fa-right-from-bracket"></i>
                <span>Logout</span>
            </a>
        <?php else: ?>
            <a class="icon-btn" id="loginBtn" href="../auth/login.php" aria-label="Connexion">
                <i class="fa-solid fa-user"></i>
            </a>
        <?php endif; ?>
    </div>
</header> -->