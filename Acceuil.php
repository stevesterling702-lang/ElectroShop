<?php
require_once __DIR__ . '/includes/session.php';
require_once './includes/db.php';

$isLoggedIn = isset($_SESSION['user_id']);
$userName   = $isLoggedIn ? $_SESSION['user_name'] : '';

// Nombre d'articles dans le panier (si connecté)
$nbPanier = 0;
if ($isLoggedIn) {
    $uid    = (int)$_SESSION['user_id'];
    $result = mysqli_query($conn, "SELECT COALESCE(SUM(quantite), 0) as total FROM panier WHERE user_id = $uid");
    $row    = mysqli_fetch_assoc($result);
    $nbPanier = (int)$row['total'];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ElectroShop - Accueil</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.0/css/all.min.css"
          integrity="sha512-DxV+EoADOkOygM4IR9yXP8Sb2qwgidEmeqAEmDKIOfPRQZOWbXCzLC6vjbZyy0vPisbH2SyW27+ddLVCN+OMzQ=="
          crossorigin="anonymous" referrerpolicy="no-referrer">
    <link rel="stylesheet" href="./css/Acceuil.css">
</head>
<body>

<!-- ═══════ HEADER ═══════ -->
<header id="siteHeader">
    <div class="logo">
        <a href="./Acceuil.php">Electro<span>Shop</span></a>
    </div>

    <nav>
        <ul>
            <li><a href="./Acceuil.php" class="actif">Accueil</a></li>
            <li><a href="./pages/products.php">Boutique</a></li>
            <li><a href="./pages/orders.php">Commande</a></li>
            <li><a href="./pages/contact.php">Contact</a></li>
        </ul>
    </nav>

    <div class="header-icons">
        <a class="icon-btn" href="./pages/products.php" aria-label="Boutique">
            <i class="fa-solid fa-magnifying-glass"></i>
        </a>

        <!-- Icône panier avec compteur dynamique -->
        <a class="icon-btn" href="<?= $isLoggedIn ? './pages/panier.php' : './pages/connection.php' ?>" aria-label="Panier">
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
            <a class="auth-chip logout-chip" href="./php/logout.php">
                <i class="fa-solid fa-right-from-bracket"></i>
                <span>Logout</span>
            </a>
        <?php else: ?>
            <a class="auth-chip login-chip" href="./pages/connection.php">
                <i class="fa-solid fa-user"></i>
                <span>Connexion</span>
            </a>
        <?php endif; ?>
    </div>
</header>

<!-- ═══════ HERO ═══════ -->
<section class="hero">
    <div class="hero-bg"></div>
    <div class="hero-content">
        <div class="hero-tag">Nouvelle collection 2026</div>
        <h1>HEAD<span>PHONE</span></h1>
        <p class="hero-desc">Son cristallin - Design premium - Confort ultime</p>
        <div class="hero-cta">
            <!-- Si pas connecté → redirige vers connexion -->
            <a href="<?= $isLoggedIn ? './pages/products.php' : './pages/connection.php' ?>" class="btn btn-primary">
                Shop Now <i class="fa-solid fa-bag-shopping"></i>
            </a>
            <a href="#categorie" class="btn btn-outline">Voir les catégories</a>
        </div>
    </div>
    <div class="scroll-hint">
        <i class="fa-solid fa-chevron-down"></i>
        <span>Scroll</span>
    </div>
</section>

<!-- ═══════ CATEGORIES ═══════ -->
<section id="categorie">
    <h2 class="section-title">Recherche par catégorie</h2>
    <p class="section-sub">Trouvez exactement ce que vous cherchez</p>

    <div class="categorie-grid">
        <article class="categorie-card">
            <div class="categorie-image">
                <img src="https://images.unsplash.com/photo-1468495244123-6c6c332eeece?w=500&q=80" alt="Electroniques">
            </div>
            <div class="categorie-body">
                <h3 class="categorie-name">Electroniques</h3>
                <p class="categorie-count">124 produits</p>
                <!-- Si pas connecté → connexion, sinon → produits -->
                <a class="view-products-btn" href="<?= $isLoggedIn ? './pages/products.php' : './pages/connection.php' ?>">
                    Voir les produits
                </a>
            </div>
        </article>

        <article class="categorie-card">
            <div class="categorie-image">
                <img src="https://images.unsplash.com/photo-1517336714731-489689fd1ca8?w=500&q=80" alt="Laptops">
            </div>
            <div class="categorie-body">
                <h3 class="categorie-name">Laptops</h3>
                <p class="categorie-count">32 produits</p>
                <a class="view-products-btn" href="<?= $isLoggedIn ? './pages/products.php' : './pages/connection.php' ?>">
                    Voir les produits
                </a>
            </div>
        </article>

        <article class="categorie-card">
            <div class="categorie-image">
                <img src="https://images.unsplash.com/photo-1511707171634-5f897ff02aa9?w=500&q=80" alt="Smartphones">
            </div>
            <div class="categorie-body">
                <h3 class="categorie-name">Smartphones</h3>
                <p class="categorie-count">48 produits</p>
                <a class="view-products-btn" href="<?= $isLoggedIn ? './pages/products.php' : './pages/connection.php' ?>">
                    Voir les produits
                </a>
            </div>
        </article>

        <article class="categorie-card">
            <div class="categorie-image">
                <img src="https://images.unsplash.com/photo-1505740420928-5e560c06d30e?w=500&q=80" alt="Headphones">
            </div>
            <div class="categorie-body">
                <h3 class="categorie-name">Headphones</h3>
                <p class="categorie-count">61 produits</p>
                <a class="view-products-btn" href="<?= $isLoggedIn ? './pages/products.php' : './pages/connection.php' ?>">
                    Voir les produits
                </a>
            </div>
        </article>
    </div>
</section>

<!-- ═══════ PRODUITS VEDETTES ═══════ -->
<section id="produits">
    <h2 class="section-title">Produits vedettes</h2>
    <p class="section-sub">La sélection du moment</p>

    <div class="produits-grid">

        <!-- Produit 1 -->
        <article class="prod-card">
            <span class="prod-badge">Nouveau</span>
            <div class="prod-img">
                <img src="https://images.unsplash.com/photo-1610945265064-0e34e5519bbf?w=600&q=80" alt="Samsung Galaxy S24 Ultra">
                <button class="prod-wishlist" type="button" aria-label="Ajouter aux favoris">
                    <i class="fa-regular fa-heart"></i>
                </button>
            </div>
            <div class="prod-info">
                <div class="prod-cat">Smartphones</div>
                <div class="prod-name">Samsung Galaxy S24 Ultra</div>
                <div class="prod-stars">
                    <i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i>
                    <i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i>
                    <i class="fa-solid fa-star-half-stroke"></i>
                    <span>(128 avis)</span>
                </div>
                <div class="prod-footer">
                    <div class="prod-price">550 000 F <span class="old">620 000 F</span></div>
                    <!-- data-id = id du produit en BDD -->
                    <button class="btn-cart" data-id="1" aria-label="Ajouter au panier">
                        <i class="fa-solid fa-cart-plus"></i>
                    </button>
                </div>
            </div>
        </article>

        <!-- Produit 2 -->
        <article class="prod-card">
            <span class="prod-badge">Top vente</span>
            <div class="prod-img">
                <img src="https://images.unsplash.com/photo-1583394838336-acd977736f90?w=600&q=80" alt="Sony WH-1000XM5">
                <button class="prod-wishlist" type="button" aria-label="Ajouter aux favoris">
                    <i class="fa-regular fa-heart"></i>
                </button>
            </div>
            <div class="prod-info">
                <div class="prod-cat">Audio</div>
                <div class="prod-name">Sony WH-1000XM5</div>
                <div class="prod-stars">
                    <i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i>
                    <i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i>
                    <i class="fa-solid fa-star"></i>
                    <span>(247 avis)</span>
                </div>
                <div class="prod-footer">
                    <div class="prod-price">95 000 F <span class="old">120 000 F</span></div>
                    <button class="btn-cart" data-id="2" aria-label="Ajouter au panier">
                        <i class="fa-solid fa-cart-plus"></i>
                    </button>
                </div>
            </div>
        </article>

        <!-- Produit 3 -->
        <article class="prod-card">
            <span class="prod-badge dark-badge">Promo</span>
            <div class="prod-img">
                <img src="https://images.unsplash.com/photo-1541807084-5c52b6b3adef?w=600&q=80" alt="MacBook Air M2">
                <button class="prod-wishlist" type="button" aria-label="Ajouter aux favoris">
                    <i class="fa-regular fa-heart"></i>
                </button>
            </div>
            <div class="prod-info">
                <div class="prod-cat">Ordinateurs</div>
                <div class="prod-name">MacBook Air M2 13"</div>
                <div class="prod-stars">
                    <i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i>
                    <i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i>
                    <i class="fa-regular fa-star"></i>
                    <span>(89 avis)</span>
                </div>
                <div class="prod-footer">
                    <div class="prod-price">780 000 F <span class="old">900 000 F</span></div>
                    <button class="btn-cart" data-id="3" aria-label="Ajouter au panier">
                        <i class="fa-solid fa-cart-plus"></i>
                    </button>
                </div>
            </div>
        </article>

    </div>
</section>

<!-- ═══════ AVANTAGES ═══════ -->
<section id="avantages">
    <h2 class="section-title">Pourquoi choisir ElectroShop ?</h2>
    <p class="section-sub">Simple, rapide et fiable</p>
    <div class="avantages-grid">
        <article class="avantage-card">
            <div class="avantage-icon"><i class="fa-solid fa-bolt"></i></div>
            <h3>Commande en 1 minute</h3>
            <p>Choisissez votre produit, ajoutez au panier et finalisez rapidement votre achat.</p>
        </article>
        <article class="avantage-card">
            <div class="avantage-icon"><i class="fa-solid fa-mobile-screen"></i></div>
            <h3>Paiement Mobile Money</h3>
            <p>Payez facilement avec MTN MoMo ou Orange Money sans complexité.</p>
        </article>
        <article class="avantage-card">
            <div class="avantage-icon"><i class="fa-solid fa-truck-fast"></i></div>
            <h3>Livraison rapide</h3>
            <p>Recevez votre commande à Douala et dans plusieurs villes du Cameroun.</p>
        </article>
        <article class="avantage-card">
            <div class="avantage-icon"><i class="fa-solid fa-shield-halved"></i></div>
            <h3>Produits garantis</h3>
            <p>Tous nos produits sont certifiés et accompagnés d'un support fiable.</p>
        </article>
    </div>
</section>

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
                <li><a href="./pages/products.php">Produits</a></li>
                <li><a href="./pages/products.php">Nouveautés</a></li>
                <li><a href="./pages/orders.php">Commandes</a></li>
            </ul>
        </div>
        <div class="footer-col">
            <h4>Mon compte</h4>
            <ul>
                <li><a href="./pages/connection.php">Connexion</a></li>
                <li><a href="./pages/inscription.php">Inscription</a></li>
                <li><a href="./pages/orders.php">Mes commandes</a></li>
                <li><a href="./pages/contact.php">Contact</a></li>
            </ul>
        </div>
        <div class="footer-col">
            <h4>Aide</h4>
            <ul>
                <li><a href="./pages/contact.php">Contact</a></li>
                <li><a href="./pages/contact.php">Livraison</a></li>
                <li><a href="./pages/contact.php">Retours</a></li>
                <li><a href="./pages/contact.php">FAQ</a></li>
            </ul>
        </div>
    </div>
    <div class="footer-bottom">
        <span>&copy; 2026 ElectroShop. Tous droits réservés.</span>
        <span>Fait avec soin au <a href="./pages/contact.php">Cameroun</a></span>
    </div>
</footer>

 <!-- TOAST NOTIFICATION  -->
<div id="toast"></div>

<script>
const isLoggedIn = <?= $isLoggedIn ? 'true' : 'false' ?>;

// ── Header scroll 
const header = document.getElementById('siteHeader');
window.addEventListener('scroll', () => {
    header.classList.toggle('scrolled', window.scrollY > 60);
});

// ── Scroll reveal 
const observer = new IntersectionObserver((entries) => {
    entries.forEach(e => { if (e.isIntersecting) e.target.classList.add('is-visible'); });
}, { threshold: 0.1 });

document.querySelectorAll('.categorie-card, .prod-card, .avantage-card').forEach(el => observer.observe(el));

// ── Wishlist 
document.querySelectorAll('.prod-wishlist').forEach(btn => {
    btn.addEventListener('click', () => {
        const icon = btn.querySelector('i');
        icon.classList.toggle('fa-regular');
        icon.classList.toggle('fa-solid');
        btn.classList.toggle('active');
    });
});

// ── Toast notification 
function showToast(msg, type = 'success') {
    const t = document.getElementById('toast');
    const icons = { success: '✅', error: '❌', info: 'ℹ️' };
    t.innerHTML = `<span>${icons[type]}</span> ${msg}`;
    t.className = `show ${type}`;
    clearTimeout(t._timer);
    t._timer = setTimeout(() => t.className = '', 3000);
}

// ── Mettre à jour le badge panier ──────────────────
function updateBadge(nb) {
    const badge = document.getElementById('cartBadge');
    if (!badge) return;
    badge.textContent = nb;
    badge.style.display = nb > 0 ? 'flex' : 'none';
}

// ── Ajouter au panier (AJAX) ───────────────────────
document.querySelectorAll('.btn-cart').forEach(btn => {
    btn.addEventListener('click', async () => {

        // Si pas connecté → rediriger vers connexion
        if (!isLoggedIn) {
            window.location.href = './pages/connection.php';
            return;
        }

        const produitId = btn.dataset.id;
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i>';

        try {
            const fd = new FormData();
            fd.append('action', 'ajouter');
            fd.append('produit_id', produitId);
            fd.append('quantite', '1');
            fd.append('csrf_token', document.querySelector('meta[name="csrf-token"]').content);

            const res = await fetch('./pages/panier.php', {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: fd
            });

            const data = await res.json();

            if (data.success) {
                showToast(data.message, 'success');
                updateBadge(data.nbArticles);
            } else {
                showToast(data.message, 'error');
            }
        } catch (err) {
            showToast('Erreur réseau. Réessayez.', 'error');
        } finally {
            btn.disabled = false;
            btn.innerHTML = '<i class="fa-solid fa-cart-plus"></i>';
        }
    });
});
</script>

<!-- Style du toast -->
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
#toast.show  { transform: translateY(0); opacity: 1; }
#toast.error { border-color: #e74c3c; }
#toast.success { border-color: #2ecc71; }
#toast.info  { border-color: #3498db; }
</style>

</body>
</html>