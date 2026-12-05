<?php
require_once __DIR__ . '/../includes/session.php';
require_once '../includes/db.php';
require_once '../includes/asset_helpers.php';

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

// ── Récupérer les produits depuis la BDD ──────────
$produits = [];
$result = mysqli_query($conn, "
    SELECT p.*, c.nom as categorie_nom
    FROM produits p
    LEFT JOIN categories c ON p.categorie_id = c.id
    WHERE p.actif = 1
    ORDER BY p.created_at DESC
");
while ($row = mysqli_fetch_assoc($result)) {
    $row['img_url'] = resolve_public_asset_url($row['img'] ?? '');
    $produits[] = $row;
}

// ── Si BDD vide → produits statiques de démonstration ──
// if (empty($produits)) {
//     $produits = [
//         ['id'=>1,'nom'=>'Samsung Galaxy S24 Ultra','marque'=>'Samsung','prix'=>550000,'stock'=>15,'categorie_nom'=>'Smartphones','description'=>'Écran Dynamic AMOLED 6.8" · 200MP · S Pen · Snapdragon 8 Gen 3 · 5000mAh','img'=>'https://images.unsplash.com/photo-1610945265064-0e34e5519bbf?w=600&q=80'],
//         ['id'=>2,'nom'=>'Sony WH-1000XM5','marque'=>'Sony','prix'=>95000,'stock'=>20,'categorie_nom'=>'Audio','description'=>'Réduction de bruit active · 30h d\'autonomie · Charge rapide · Hi-Res Audio · Bluetooth 5.2','img'=>'https://images.unsplash.com/photo-1583394838336-acd977736f90?w=600&q=80'],
//         ['id'=>3,'nom'=>'MacBook Air M2 13"','marque'=>'Apple','prix'=>780000,'stock'=>8,'categorie_nom'=>'Ordinateurs','description'=>'Puce Apple M2 · 8 Go RAM · 256 Go SSD · Écran Liquid Retina · 18h autonomie · 1.24 kg','img'=>'https://images.unsplash.com/photo-1541807084-5c52b6b3adef?w=600&q=80'],
//         ['id'=>4,'nom'=>'iPhone 15 Pro Max','marque'=>'Apple','prix'=>890000,'stock'=>10,'categorie_nom'=>'Smartphones','description'=>'Puce A17 Pro · Caméra 48MP avec zoom 5x · Titane spatial · USB-C · Action Button','img'=>'https://images.unsplash.com/photo-1511707171634-5f897ff02aa9?w=600&q=80'],
//         ['id'=>5,'nom'=>'Dell XPS 13 Plus','marque'=>'Dell','prix'=>760000,'stock'=>6,'categorie_nom'=>'Ordinateurs','description'=>'Intel Core i7-1360P · 16 Go RAM · 512 Go SSD · Écran OLED 13.4" · Windows 11 Pro','img'=>'https://images.unsplash.com/photo-1517336714731-489689fd1ca8?w=600&q=80'],
//         ['id'=>6,'nom'=>'Samsung Smart TV 55" QLED','marque'=>'Samsung','prix'=>420000,'stock'=>5,'categorie_nom'=>'Télévisions','description'=>'Résolution 4K Ultra HD · Quantum HDR · Smart TV Tizen · 3x HDMI · Dolby Atmos · AirSlim Design','img'=>'https://images.unsplash.com/photo-1593359677879-a4bb92f829e1?w=600&q=80'],
//         ['id'=>7,'nom'=>'JBL Flip 6','marque'=>'JBL','prix'=>42000,'stock'=>30,'categorie_nom'=>'Audio','description'=>'Enceinte Bluetooth portable · IP67 étanche · 12h autonomie · Son stéréo · PartyBoost · 274g','img'=>'https://images.unsplash.com/photo-1608043152269-423dbba4e7e1?w=600&q=80'],
//         ['id'=>8,'nom'=>'Canon EOS R50','marque'=>'Canon','prix'=>510000,'stock'=>7,'categorie_nom'=>'Accessoires','description'=>'Capteur APS-C 24.2MP · Vidéo 4K · Autofocus IA · Écran tactile orientable · Wi-Fi & Bluetooth','img'=>'https://images.unsplash.com/photo-1516035069371-29a1b244cc32?w=600&q=80'],
//         ['id'=>9,'nom'=>'iPad Air 5 Wi-Fi 64 Go','marque'=>'Apple','prix'=>380000,'stock'=>12,'categorie_nom'=>'Accessoires','description'=>'Puce Apple M1 · Écran Liquid Retina 10.9" · Compatible Apple Pencil 2 · Touch ID · USB-C','img'=>'https://images.unsplash.com/photo-1544244015-0df4b3ffc6b0?w=600&q=80'],
//         ['id'=>10,'nom'=>'Logitech MX Master 3S','marque'=>'Logitech','prix'=>28000,'stock'=>25,'categorie_nom'=>'Accessoires','description'=>'Souris ergonomique sans fil · 8000 DPI · Molette MagSpeed · Recharge USB-C · 70h autonomie','img'=>'https://images.unsplash.com/photo-1527864550417-7fd91fc51a46?w=600&q=80'],
//         ['id'=>11,'nom'=>'Samsung Galaxy Watch 6 Classic','marque'=>'Samsung','prix'=>145000,'stock'=>14,'categorie_nom'=>'Accessoires','description'=>'Montre connectée 43mm · Suivi santé avancé · ECG · GPS · Bluetooth · Waterproof 5ATM','img'=>'https://images.unsplash.com/photo-1546435770-a3e426bf472b?w=600&q=80'],
//         ['id'=>12,'nom'=>'HP LaserJet Pro M404dn','marque'=>'HP','prix'=>185000,'stock'=>9,'categorie_nom'=>'Accessoires','description'=>'Imprimante laser monochrome · 38 ppm · Recto-verso auto · USB & Ethernet · Bac 250 feuilles','img'=>'https://images.unsplash.com/photo-1527443224154-c4a3942d3acf?w=600&q=80'],
//     ];
// }
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ElectroShop — Boutique</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.0/css/all.min.css"
          integrity="sha512-DxV+EoADOkOygM4IR9yXP8Sb2qwgidEmeqAEmDKIOfPRQZOWbXCzLC6vjbZyy0vPisbH2SyW27+ddLVCN+OMzQ=="
          crossorigin="anonymous" referrerpolicy="no-referrer">
    <link rel="stylesheet" href="../css/products.css">
</head>
<body>

<!--  HEADER  -->
<header class="header-dark">
    <div class="logo">
        <a href="../Acceuil.php">Electro<span>Shop</span></a>
    </div>
    <nav>
        <ul>
            <li><a href="../Acceuil.php">Accueil</a></li>
            <li><a href="./products.php" class="actif">Boutique</a></li>
            <li><a href="./orders.php">Commande</a></li>
            <li><a href="./contact.php">Contact</a></li>
        </ul>
    </nav>
    <div class="header-icons">
        <a class="icon-btn" href="./products.php" aria-label="Recherche">
            <i class="fa-solid fa-magnifying-glass"></i>
        </a>
        <a class="icon-btn" href="<?= $isLoggedIn ? './panier.php' : './connection.php' ?>" aria-label="Panier">
            <i class="fa-solid fa-cart-shopping"></i>
            <?php if ($nbPanier > 0): ?>
                <span class="cart-badge" id="cartBadge"><?= $nbPanier ?></span>
            <?php else: ?>
                <span class="cart-badge" id="cartBadge" style="display:none">0</span>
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

<!--  HERO SECTION  -->
<main class="page-shell">
    <section class="page-heading">
        <span class="page-kicker"><i class="fa-solid fa-bolt"></i> Catalogue</span>
        <h1>Nos Produits</h1>
        <p>Une sélection moderne de smartphones, laptops, audio et accessoires pour vos besoins du quotidien.</p>
    </section>

    <!--  GRILLE PRODUITS  -->
    <section class="products-grid">

        <?php if (empty($produits)): ?>
            <div style="grid-column:1/-1;text-align:center;padding:80px 20px;color:#aaa">
                <i class="fa-solid fa-box-open" style="font-size:3rem;margin-bottom:16px;display:block"></i>
                <p style="font-size:16px">Aucun produit disponible pour le moment.</p>
            </div>

        <?php else: ?>
            <?php foreach ($produits as $p): ?>
            <article class="product-card">
                <div class="product-media">
                    <!-- Badge stock faible -->
                    <?php if ((int)$p['stock'] <= 3 && (int)$p['stock'] > 0): ?>
                        <span class="product-tag tag-warn">Stock limité</span>
                    <?php elseif ((int)$p['stock'] === 0): ?>
                        <span class="product-tag tag-out">Rupture</span>
                    <?php else: ?>
                        <span class="product-tag"><?= htmlspecialchars($p['categorie_nom']) ?></span>
                    <?php endif; ?>

                    <img src="<?= htmlspecialchars($p['img_url']) ?>"
                         alt="<?= htmlspecialchars($p['nom']) ?>"
                         loading="lazy"
                         onerror="this.src='https://images.unsplash.com/photo-1468495244123-6c6c332eeece?w=600&q=80'">
                </div>

                <div class="product-body">
                    <div class="product-category"><?= htmlspecialchars($p['categorie_nom']) ?></div>
                    <h2 class="product-title"><?= htmlspecialchars($p['nom']) ?></h2>
                    <p class="product-text"><?= htmlspecialchars($p['description']) ?></p>
                    <div class="product-footer">
                        <div class="product-price">
                            <?= number_format((float)$p['prix'], 0, ',', ' ') ?> F
                            <span>
                                <?php if ((int)$p['stock'] > 0): ?>
                                    <i class="fa-solid fa-circle-check" style="color:#2ecc71;font-size:10px"></i>
                                    <?= $p['stock'] ?> en stock
                                <?php else: ?>
                                    <i class="fa-solid fa-circle-xmark" style="color:#e74c3c;font-size:10px"></i>
                                    Rupture de stock
                                <?php endif; ?>
                            </span>
                        </div>
                        <!-- Bouton désactivé si rupture de stock -->
                        <button class="product-action btn-cart"
                                data-id="<?= (int)$p['id'] ?>"
                                type="button"
                                <?= (int)$p['stock'] === 0 ? 'disabled style="opacity:.4;cursor:not-allowed"' : '' ?>>
                            <?= (int)$p['stock'] === 0 ? 'Indisponible' : 'Ajouter' ?>
                        </button>
                    </div>
                </div>
            </article>
            <?php endforeach; ?>
        <?php endif; ?>

    </section>
</main>

<!--  FOOTER  -->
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
                <li><a href="./orders.php">Livraison</a></li>
                <li><a href="./Acceuil.php">Retours</a></li>
                <li><a href="./Acceuil.php">FAQ</a></li>
            </ul>
        </div>
    </div>
    <div class="footer-bottom">
        <span>&copy; 2026 ElectroShop. Tous droits réservés.</span>
        <span>Fait avec soin au <a href="./contact.php">Cameroun</a></span>
    </div>
</footer>

<!--  TOAST  -->
<div id="toast"></div>

<style>
#toast {
    position: fixed; bottom: 28px; right: 28px;
    background: #fff; color: #222;
    padding: 14px 20px; border-radius: 12px;
    font-size: 13px; font-weight: 500;
    box-shadow: 0 8px 30px rgba(0,0,0,0.15);
    border-left: 4px solid #ff4242;
    transform: translateY(120%); opacity: 0;
    transition: all 0.35s cubic-bezier(.34,1.56,.64,1);
    z-index: 999; max-width: 300px;
    display: flex; align-items: center; gap: 10px;
    font-family: 'Poppins', sans-serif;
}
#toast.show    { transform: translateY(0); opacity: 1; }
#toast.error   { border-color: #e74c3c; }
#toast.success { border-color: #2ecc71; }
.tag-warn { background: #f39c12 !important; }
.tag-out  { background: #e74c3c !important; }
</style>

<script>
const isLoggedIn = <?= $isLoggedIn ? 'true' : 'false' ?>;

// ── Toast 
function showToast(msg, type = 'success') {
    const t = document.getElementById('toast');
    const icons = { success: '✅', error: '❌', info: 'ℹ️' };
    t.innerHTML = `<span>${icons[type] || ''}</span> ${msg}`;
    t.className = `show ${type}`;
    clearTimeout(t._timer);
    t._timer = setTimeout(() => t.className = '', 3000);
}

// ── Badge panier 
function updateBadge(nb) {
    const badge = document.getElementById('cartBadge');
    if (!badge) return;
    badge.textContent = nb;
    badge.style.display = nb > 0 ? 'flex' : 'none';
}

// ── Ajouter au panier 
document.querySelectorAll('.btn-cart').forEach(btn => {
    btn.addEventListener('click', async () => {

        // Pas connecté → redirection
        if (!isLoggedIn) {
            window.location.href = './connection.php';
            return;
        }

        const produitId = btn.dataset.id;
        const originalText = btn.innerHTML;

        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i>';

        try {
            const fd = new FormData();
            fd.append('action', 'ajouter');
            fd.append('produit_id', produitId);
            fd.append('quantite', '1');
            fd.append('csrf_token', document.querySelector('meta[name="csrf-token"]').content);

            const res = await fetch('./panier.php', {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: fd
            });

            const data = await res.json();

            if (data.success) {
                showToast(data.message, 'success');
                updateBadge(data.nbArticles);
                // Animation bouton
                btn.innerHTML = '<i class="fa-solid fa-check"></i> Ajouté !';
                btn.style.background = '#2ecc71';
                btn.style.borderColor = '#2ecc71';
                btn.style.color = '#fff';
                setTimeout(() => {
                    btn.innerHTML = originalText;
                    btn.style.background = '';
                    btn.style.borderColor = '';
                    btn.style.color = '';
                    btn.disabled = false;
                }, 2000);
            } else {
                showToast(data.message, 'error');
                btn.disabled = false;
                btn.innerHTML = originalText;
            }
        } catch (err) {
            showToast('Erreur réseau. Réessayez.', 'error');
            btn.disabled = false;
            btn.innerHTML = originalText;
        }
    });
});
</script>
</body>
</html>
