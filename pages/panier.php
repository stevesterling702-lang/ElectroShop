<?php
require_once __DIR__ . '/../includes/session.php';
require_once '../includes/db.php';
require_once '../includes/asset_helpers.php';

// ─────────────────────────────────────────────
//  VÉRIFICATION CONNEXION
// ─────────────────────────────────────────────
function isConnecte() {
    return isset($_SESSION['user_id']);
}

function isAjax() {
    return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
           strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

function requireConnexion() {
    if (!isConnecte()) {
        if (isAjax()) {
            echo json_encode(['success' => false, 'message' => 'Vous devez être connecté.', 'redirect' => '../pages/connection.php']);
            exit;
        } else {
            header('Location: ../pages/connection.php');
            exit;
        }
    }
}

// ─────────────────────────────────────────────
//  FONCTIONS PANIER — MYSQLI PROCÉDURAL
// ─────────────────────────────────────────────

function getPanier($conn, $userId) {
    $userId = (int)$userId;
    $sql = "SELECT p.id AS panier_id, p.quantite,
                   pr.id AS produit_id, pr.nom, pr.marque, pr.prix, pr.stock, pr.img,
                   (pr.prix * p.quantite) AS sous_total
            FROM panier p
            JOIN produits pr ON p.produit_id = pr.id
            WHERE p.user_id = $userId AND pr.actif = 1
            ORDER BY p.id DESC";
    $result = mysqli_query($conn, $sql);
    $items = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $row['img_url'] = resolve_public_asset_url($row['img'] ?? '');
        $items[] = $row;
    }
    return $items;
}

function getNbArticles($conn, $userId) {
    $userId = (int)$userId;
    $result = mysqli_query($conn, "SELECT COALESCE(SUM(quantite), 0) as total FROM panier WHERE user_id = $userId");
    $row = mysqli_fetch_assoc($result);
    return (int)$row['total'];
}

function getTotalPanier($conn, $userId) {
    $userId = (int)$userId;
    $result = mysqli_query($conn, "
        SELECT COALESCE(SUM(pr.prix * pa.quantite), 0) AS total
        FROM panier pa
        JOIN produits pr ON pa.produit_id = pr.id
        WHERE pa.user_id = $userId AND pr.actif = 1
    ");
    $row = mysqli_fetch_assoc($result);
    return (float)$row['total'];
}

function ajouterAuPanier($conn, $userId, $produitId, $quantite = 1) {
    $userId    = (int)$userId;
    $produitId = (int)$produitId;
    $quantite  = (int)$quantite;

    // Vérifier que le produit existe
    $result  = mysqli_query($conn, "SELECT id, stock, nom FROM produits WHERE id = $produitId AND actif = 1");
    $produit = mysqli_fetch_assoc($result);

    if (!$produit) {
        return ['success' => false, 'message' => 'Produit introuvable ou indisponible.'];
    }

    // Vérifier quantite déjà dans le panier
    $result   = mysqli_query($conn, "SELECT quantite FROM panier WHERE user_id = $userId AND produit_id = $produitId");
    $existant = mysqli_fetch_assoc($result);
    $qteActuelle = $existant ? (int)$existant['quantite'] : 0;
    $nouvQte     = $qteActuelle + $quantite;

    if ($nouvQte > $produit['stock']) {
        return ['success' => false, 'message' => "Stock insuffisant. Disponible : {$produit['stock']}"];
    }

    // Insérer ou mettre à jour
    $sql = "INSERT INTO panier (user_id, produit_id, quantite)
            VALUES ($userId, $produitId, $quantite)
            ON DUPLICATE KEY UPDATE quantite = quantite + $quantite";
    mysqli_query($conn, $sql);

    $nom = htmlspecialchars($produit['nom']);
    return [
        'success'    => true,
        'message'    => "« $nom » ajouté au panier.",
        'nbArticles' => getNbArticles($conn, $userId)
    ];
}

function mettreAJourQuantite($conn, $userId, $panierItemId, $quantite) {
    $userId       = (int)$userId;
    $panierItemId = (int)$panierItemId;
    $quantite     = (int)$quantite;

    if ($quantite < 1) {
        return supprimerDuPanier($conn, $userId, $panierItemId);
    }

    // Vérifier stock
    $result = mysqli_query($conn, "
        SELECT pa.id, pr.stock, pr.nom
        FROM panier pa
        JOIN produits pr ON pa.produit_id = pr.id
        WHERE pa.id = $panierItemId AND pa.user_id = $userId
    ");
    $item = mysqli_fetch_assoc($result);

    if (!$item) {
        return ['success' => false, 'message' => 'Article introuvable.'];
    }

    if ($quantite > $item['stock']) {
        return ['success' => false, 'message' => "Stock insuffisant. Disponible : {$item['stock']}"];
    }

    mysqli_query($conn, "UPDATE panier SET quantite = $quantite WHERE id = $panierItemId AND user_id = $userId");

    return [
        'success'    => true,
        'message'    => 'Quantité mise à jour.',
        'nbArticles' => getNbArticles($conn, $userId)
    ];
}

function supprimerDuPanier($conn, $userId, $panierItemId) {
    $userId       = (int)$userId;
    $panierItemId = (int)$panierItemId;

    mysqli_query($conn, "DELETE FROM panier WHERE id = $panierItemId AND user_id = $userId");

    if (mysqli_affected_rows($conn) === 0) {
        return ['success' => false, 'message' => 'Article introuvable.'];
    }

    return [
        'success'    => true,
        'message'    => 'Article supprimé.',
        'nbArticles' => getNbArticles($conn, $userId)
    ];
}

function viderPanier($conn, $userId) {
    $userId = (int)$userId;
    mysqli_query($conn, "DELETE FROM panier WHERE user_id = $userId");
    return ['success' => true, 'message' => 'Panier vidé.', 'nbArticles' => 0];
}

// ─────────────────────────────────────────────
//  TRAITEMENT AJAX
// ─────────────────────────────────────────────
if (isAjax() && $_SERVER['REQUEST_METHOD'] === 'POST') {
    requireConnexion();
    csrf_require();
    header('Content-Type: application/json');

    $userId = $_SESSION['user_id'];
    $action = $_POST['action'] ?? '';

    switch ($action) {
        case 'ajouter':
            $produitId = (int)($_POST['produit_id'] ?? 0);
            $quantite  = max(1, (int)($_POST['quantite'] ?? 1));
            echo json_encode(ajouterAuPanier($conn, $userId, $produitId, $quantite));
            break;

        case 'modifier':
            $panierItemId = (int)($_POST['panier_id'] ?? 0);
            $quantite     = (int)($_POST['quantite'] ?? 1);
            echo json_encode(mettreAJourQuantite($conn, $userId, $panierItemId, $quantite));
            break;

        case 'supprimer':
            $panierItemId = (int)($_POST['panier_id'] ?? 0);
            echo json_encode(supprimerDuPanier($conn, $userId, $panierItemId));
            break;

        case 'vider':
            echo json_encode(viderPanier($conn, $userId));
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Action inconnue.']);
    }
    exit;
}

// ─────────────────────────────────────────────
//  AFFICHAGE PAGE
// ─────────────────────────────────────────────
requireConnexion();
$userId  = $_SESSION['user_id'];
$items   = getPanier($conn, $userId);
$total   = getTotalPanier($conn, $userId);
$nbItems = getNbArticles($conn, $userId);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <title>Mon Panier — ElectroShop</title>
<style>
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

body {
    font-family: 'Poppins', sans-serif;
    background: #f8f9fa;
    color: #222;
    min-height: 100vh;
}

/* ─── HEADER ─── */
header {
    height: 90px;
    background: #111;
    position: sticky; top: 0;
    width: 100%; z-index: 100;
    padding: 0 50px;
    display: flex; justify-content: space-between; align-items: center;
    color: #fff;
    box-shadow: 0 4px 20px rgba(0,0,0,0.3);
}
.logo a { font-size: 22px; font-weight: 800; text-transform: uppercase; color: #fff; letter-spacing: 2px; text-decoration: none; }
.logo a span { color: #ff4242; }
header nav ul { display: flex; gap: 2rem; list-style: none; }
header nav ul li a { color: rgba(255,255,255,0.8); text-decoration: none; font-size: 13px; font-weight: 500; text-transform: uppercase; letter-spacing: 1px; transition: color 0.2s; }
header nav ul li a:hover { color: #ff4242; }
.header-icons { display: flex; align-items: center; gap: 8px; }
.icon-btn { width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: rgba(255,255,255,0.85); font-size: 15px; cursor: pointer; background: rgba(255,255,255,0.08); border: 1px solid rgba(255,255,255,0.12); transition: all 0.2s; text-decoration: none; }
.icon-btn:hover { background: rgba(255,66,66,0.2); color: #fff; border-color: rgba(255,66,66,0.5); }
.cart-badge { position: absolute; top: -3px; right: -3px; width: 16px; height: 16px; background: #ff4242; border-radius: 50%; font-size: 9px; font-weight: 700; color: #fff; display: flex; align-items: center; justify-content: center; border: 2px solid #111; }
.icon-btn { position: relative; }

/* ─── PAGE CONTENT ─── */
.page-wrapper { max-width: 1100px; margin: 0 auto; padding: 50px 20px; }

.page-top {
    display: flex; align-items: center; gap: 14px;
    margin-bottom: 36px;
}
.page-top h1 {
    font-size: 2rem; font-weight: 800; color: #222;
}
.page-top h1 span { color: #ff4242; }
.badge-count {
    background: #ff4242; color: #fff;
    font-size: 11px; font-weight: 700;
    padding: 4px 12px; border-radius: 50px;
}

/* ─── LAYOUT ─── */
.cart-layout {
    display: grid;
    grid-template-columns: 1fr 320px;
    gap: 24px;
    align-items: start;
}
@media (max-width: 820px) { .cart-layout { grid-template-columns: 1fr; } }

/* ─── ITEMS ─── */
.cart-items { display: flex; flex-direction: column; gap: 14px; }

.cart-item {
    background: #fff;
    border: 1px solid #f0f0f0;
    border-radius: 16px;
    padding: 18px 20px;
    display: grid;
    grid-template-columns: 90px 1fr auto;
    gap: 16px;
    align-items: center;
    transition: all 0.3s;
    animation: fadeIn 0.3s ease;
}
.cart-item:hover {
    border-color: #ff4242;
    box-shadow: 0 8px 24px rgba(255,66,66,0.1);
    transform: translateY(-2px);
}
.cart-item img {
    width: 90px; height: 90px;
    object-fit: contain; border-radius: 10px;
    background: #f8f9fa; padding: 8px;
}
.item-no-img {
    width: 90px; height: 90px; border-radius: 10px;
    background: #f8f9fa;
    display: flex; align-items: center; justify-content: center;
    font-size: 2rem;
}
.item-info { display: flex; flex-direction: column; gap: 4px; }
.item-marque { font-size: 10px; text-transform: uppercase; letter-spacing: 1.5px; color: #aaa; }
.item-nom { font-size: 15px; font-weight: 700; color: #222; }
.item-prix-unit { font-size: 13px; color: #aaa; }

.item-actions { display: flex; flex-direction: column; align-items: flex-end; gap: 10px; }

.qty-control {
    display: flex; align-items: center; gap: 8px;
    background: #f8f9fa; border-radius: 8px; padding: 6px 10px;
    border: 1px solid #eee;
}
.qty-btn {
    background: none; border: none; color: #222;
    font-size: 18px; cursor: pointer; padding: 0 4px;
    transition: color 0.15s; line-height: 1; font-weight: 600;
}
.qty-btn:hover { color: #ff4242; }
.qty-value { min-width: 24px; text-align: center; font-weight: 700; font-size: 15px; }

.item-sous-total { font-size: 17px; font-weight: 800; color: #ff4242; }

.btn-suppr {
    background: none; border: none;
    color: #ccc; cursor: pointer; font-size: 12px;
    font-family: 'Poppins', sans-serif;
    display: flex; align-items: center; gap: 4px;
    transition: color 0.2s;
}
.btn-suppr:hover { color: #ff4242; }

/* ─── PANIER VIDE ─── */
.empty-cart {
    text-align: center; padding: 80px 20px;
    background: #fff; border-radius: 16px;
    border: 2px dashed #f0f0f0;
}
.empty-cart .empty-icon { font-size: 4rem; margin-bottom: 16px; }
.empty-cart p { color: #aaa; margin-bottom: 24px; font-size: 15px; }
.btn-shop {
    display: inline-flex; align-items: center; gap: 8px;
    background: #ff4242; color: #fff;
    padding: 14px 28px; border-radius: 50px;
    font-weight: 600; font-size: 14px; text-decoration: none;
    transition: all 0.25s;
}
.btn-shop:hover { background: #cc2222; transform: translateY(-2px); }

/* ─── RÉSUMÉ ─── */
.cart-summary {
    background: #fff;
    border: 1px solid #f0f0f0;
    border-radius: 16px;
    padding: 24px;
    position: sticky; top: 110px;
    box-shadow: 0 4px 16px rgba(0,0,0,0.06);
}
.cart-summary h2 {
    font-size: 16px; font-weight: 800; color: #222;
    margin-bottom: 20px; padding-bottom: 14px;
    border-bottom: 1px solid #f0f0f0;
}
.summary-line {
    display: flex; justify-content: space-between;
    font-size: 14px; color: #888; margin-bottom: 10px;
}
.summary-line.total {
    color: #222; font-weight: 800; font-size: 20px;
    margin-top: 14px; padding-top: 14px;
    border-top: 2px solid #f0f0f0;
}
.summary-line.total span:last-child { color: #ff4242; }

.btn-checkout {
    width: 100%;
    background: #ff4242; color: #fff; border: none;
    padding: 16px; border-radius: 50px;
    font-family: 'Poppins', sans-serif;
    font-size: 15px; font-weight: 700;
    cursor: pointer; margin-top: 20px;
    transition: all 0.25s; letter-spacing: 0.5px;
    display: flex; align-items: center; justify-content: center; gap: 8px;
}
.btn-checkout:hover { background: #cc2222; transform: translateY(-2px); box-shadow: 0 10px 24px rgba(255,66,66,0.3); }

.btn-vider {
    width: 100%; background: transparent; color: #aaa;
    border: 1px solid #eee; padding: 11px;
    border-radius: 50px; font-family: 'Poppins', sans-serif;
    cursor: pointer; margin-top: 10px;
    font-size: 13px; transition: all 0.2s;
}
.btn-vider:hover { border-color: #ff4242; color: #ff4242; }

/* ─── TOAST ─── */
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
}
#toast.show { transform: translateY(0); opacity: 1; }
#toast.error { border-color: #e74c3c; }
#toast.success { border-color: #2ecc71; }

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to   { opacity: 1; transform: translateY(0); }
}
</style>
</head>
<body>

<!-- ─── HEADER ─── -->
<header>
    <div class="logo"><a href="../Acceuil.php">Electro<span>Shop</span></a></div>
    <nav>
        <ul>
            <li><a href="../Acceuil.php">Accueil</a></li>
            <li><a href="products.php">Boutique</a></li>
            <li><a href="orders.php">Commandes</a></li>
            <li><a href="contact.php">Contact</a></li>
        </ul>
    </nav>
    <div class="header-icons">
        <?php if (isset($_SESSION['user_id'])): ?>
            <span style="color:rgba(255,255,255,0.7);font-size:13px">
                <i class="fa-solid fa-user" style="color:#ff4242"></i>
                <?= htmlspecialchars($_SESSION['user_name']) ?>
            </span>
            <a href="../php/logout.php" class="icon-btn" title="Déconnexion">
                <i class="fa-solid fa-right-from-bracket"></i>
            </a>
        <?php else: ?>
            <a href="connection.php" class="icon-btn" title="Connexion">
                <i class="fa-solid fa-user"></i>
            </a>
        <?php endif; ?>
        <a href="panier.php" class="icon-btn">
            <i class="fa-solid fa-cart-shopping"></i>
            <?php if ($nbItems > 0): ?>
                <span class="cart-badge"><?= $nbItems ?></span>
            <?php endif; ?>
        </a>
    </div>
</header>

<!-- ─── CONTENU ─── -->
<div class="page-wrapper">

    <div class="page-top">
        <h1>Mon <span>Panier</span></h1>
        <?php if ($nbItems > 0): ?>
            <span class="badge-count"><?= $nbItems ?> article<?= $nbItems > 1 ? 's' : '' ?></span>
        <?php endif; ?>
    </div>

    <div class="cart-layout">

        <!-- Articles -->
        <div class="cart-items" id="cartItems">
            <?php if (empty($items)): ?>
                <div class="empty-cart">
                    <div class="empty-icon">🛒</div>
                    <p>Votre panier est vide pour le moment.</p>
                    <a href="products.php" class="btn-shop">
                        <i class="fa-solid fa-bag-shopping"></i> Découvrir nos produits
                    </a>
                </div>
            <?php else: ?>
                <?php foreach ($items as $item): ?>
                <div class="cart-item" id="item-<?= $item['panier_id'] ?>">

                    <?php if ($item['img']): ?>
                        <img src="<?= htmlspecialchars($item['img_url']) ?>" alt="<?= htmlspecialchars($item['nom']) ?>">
                    <?php else: ?>
                        <div class="item-no-img">📦</div>
                    <?php endif; ?>

                    <div class="item-info">
                        <span class="item-marque"><?= htmlspecialchars($item['marque']) ?></span>
                        <span class="item-nom"><?= htmlspecialchars($item['nom']) ?></span>
                        <span class="item-prix-unit" data-prix="<?= $item['prix'] ?>">
                            <?= number_format($item['prix'], 0, ',', ' ') ?> FCFA / unité
                        </span>
                    </div>

                    <div class="item-actions">
                        <div class="qty-control">
                            <button class="qty-btn" onclick="modifierQte(<?= $item['panier_id'] ?>, <?= $item['quantite'] - 1 ?>)">−</button>
                            <span class="qty-value" id="qty-<?= $item['panier_id'] ?>"><?= $item['quantite'] ?></span>
                            <button class="qty-btn" onclick="modifierQte(<?= $item['panier_id'] ?>, <?= $item['quantite'] + 1 ?>)">+</button>
                        </div>
                        <span class="item-sous-total" id="st-<?= $item['panier_id'] ?>">
                            <?= number_format($item['sous_total'], 0, ',', ' ') ?> FCFA
                        </span>
                        <button class="btn-suppr" onclick="supprimer(<?= $item['panier_id'] ?>)">
                            <i class="fa-solid fa-trash"></i> Retirer
                        </button>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Résumé -->
        <?php if (!empty($items)): ?>
        <aside class="cart-summary">
            <h2><i class="fa-solid fa-receipt" style="color:#ff4242"></i> Récapitulatif</h2>
            <div class="summary-line">
                <span>Sous-total</span>
                <span id="sousTotal"><?= number_format($total, 0, ',', ' ') ?> FCFA</span>
            </div>
            <div class="summary-line">
                <span>Livraison</span>
                <span>À calculer</span>
            </div>
            <div class="summary-line total">
                <span>Total</span>
                <span id="totalFinal"><?= number_format($total, 0, ',', ' ') ?> FCFA</span>
            </div>
            <button class="btn-checkout" onclick="window.location.href='checkout.php'">
                Passer la commande <i class="fa-solid fa-arrow-right"></i>
            </button>
            <button class="btn-vider" onclick="viderPanier()">
                <i class="fa-solid fa-trash"></i> Vider le panier
            </button>
        </aside>
        <?php endif; ?>

    </div>
</div>

<div id="toast"></div>

<script>
function showToast(msg, type = 'success') {
    const t = document.getElementById('toast');
    const icons = { success: '✅', error: '❌' };
    t.innerHTML = `<span>${icons[type] || ''}</span> ${msg}`;
    t.className = `show ${type}`;
    clearTimeout(t._timer);
    t._timer = setTimeout(() => t.className = '', 3000);
}

async function ajax(data) {
    const fd = new FormData();
    for (const [k, v] of Object.entries(data)) fd.append(k, v);
    fd.append('csrf_token', document.querySelector('meta[name="csrf-token"]').content);
    const res = await fetch('panier.php', {
        method: 'POST',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        body: fd
    });
    return res.json();
}

async function modifierQte(panierItemId, nouvelleQte) {
    if (nouvelleQte < 0) return;
    if (nouvelleQte === 0) { supprimer(panierItemId); return; }

    const res = await ajax({ action: 'modifier', panier_id: panierItemId, quantite: nouvelleQte });
    if (res.success) {
        document.getElementById(`qty-${panierItemId}`).textContent = nouvelleQte;
        recalculerSousTotal(panierItemId, nouvelleQte);
        recalculerTotal();
        // Mettre à jour les boutons +/-
        const item = document.getElementById(`item-${panierItemId}`);
        const btns = item.querySelectorAll('.qty-btn');
        btns[0].setAttribute('onclick', `modifierQte(${panierItemId}, ${nouvelleQte - 1})`);
        btns[1].setAttribute('onclick', `modifierQte(${panierItemId}, ${nouvelleQte + 1})`);
        showToast(res.message, 'success');
    } else {
        showToast(res.message, 'error');
    }
}

function recalculerSousTotal(panierItemId, qte) {
    const item = document.getElementById(`item-${panierItemId}`);
    const prix = parseFloat(item.querySelector('[data-prix]').dataset.prix);
    const st   = prix * qte;
    document.getElementById(`st-${panierItemId}`).textContent =
        Math.round(st).toLocaleString('fr-FR') + ' FCFA';
}

function recalculerTotal() {
    let total = 0;
    document.querySelectorAll('[id^="st-"]').forEach(el => {
        total += parseInt(el.textContent.replace(/\D/g, ''), 10);
    });
    const fmt = total.toLocaleString('fr-FR') + ' FCFA';
    const st  = document.getElementById('sousTotal');
    const tf  = document.getElementById('totalFinal');
    if (st) st.textContent = fmt;
    if (tf) tf.textContent = fmt;
}

async function supprimer(panierItemId) {
    const res = await ajax({ action: 'supprimer', panier_id: panierItemId });
    if (res.success) {
        const el = document.getElementById(`item-${panierItemId}`);
        el.style.transition = 'opacity .3s, transform .3s';
        el.style.opacity    = '0';
        el.style.transform  = 'translateX(30px)';
        setTimeout(() => {
            el.remove();
            recalculerTotal();
            if (document.querySelectorAll('.cart-item').length === 0) {
                location.reload();
            }
        }, 300);
        showToast(res.message, 'success');
    } else {
        showToast(res.message, 'error');
    }
}

async function viderPanier() {
    if (!confirm('Vider tout le panier ?')) return;
    const res = await ajax({ action: 'vider' });
    if (res.success) {
        showToast(res.message, 'success');
        setTimeout(() => location.reload(), 800);
    } else {
        showToast(res.message, 'error');
    }
}
</script>
</body>
</html>
