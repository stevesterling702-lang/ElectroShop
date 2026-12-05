<?php
require_once __DIR__ . '/../includes/session.php';
require_once '../includes/db.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: ../pages/connection.php');
    exit();
}

$productId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($productId <= 0) {
    header('Location: produits.php?notice=not_found');
    exit();
}

$adminName = $_SESSION['user_name'] ?? 'Admin';

csrf_require();

// ── Messages non lus ──────────────────────────────
$r = mysqli_query($conn, "SELECT COUNT(*) AS total FROM messages WHERE lu = 0");
$messagesNonLus = $r ? (int)(mysqli_fetch_assoc($r)['total'] ?? 0) : 0;

// ── Récupérer le produit ──────────────────────────
$produit = db_select_one($conn, "
    SELECT p.*, c.nom AS categorie_nom
    FROM produits p
    LEFT JOIN categories c ON c.id = p.categorie_id
    WHERE p.id = ?
", 'i', [$productId]);

if (!$produit) {
    header('Location: produits.php?notice=not_found');
    exit();
}

// ── Vérifier les références ───────────────────────
$r1 = mysqli_query($conn, "SELECT COUNT(*) as t FROM order_items WHERE produit_id = $productId");
$nb_commandes = (int)mysqli_fetch_assoc($r1)['t'];

$r2 = mysqli_query($conn, "SELECT COUNT(*) as t FROM panier WHERE produit_id = $productId");
$nb_paniers = (int)mysqli_fetch_assoc($r2)['t'];

$hasHistory = $nb_commandes > 0;

// ── Traitement POST ───────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (isset($_POST['cancel'])) {
        header('Location: produits.php');
        exit();
    }

    if (isset($_POST['confirm'])) {

        if ($hasHistory) {
            // ✅ A des commandes → désactiver seulement
            mysqli_query($conn, "UPDATE produits SET actif = 0 WHERE id = $productId");

            // Retirer du panier des clients (pas de commandes = pas d'historique)
            if ($nb_paniers > 0) {
                mysqli_query($conn, "DELETE FROM panier WHERE produit_id = $productId");
            }

            header('Location: produits.php?notice=archived');
            exit();

        } else {
            // ✅ Aucune commande → suppression complète

            // 1. Supprimer du panier d'abord
            mysqli_query($conn, "DELETE FROM panier WHERE produit_id = $productId");

            // 2. Supprimer l'image si locale
            if (!empty($produit['img']) && !str_starts_with($produit['img'], 'http')) {
                $imgPath = dirname(__DIR__) . '/' . ltrim($produit['img'], '/');
                if (file_exists($imgPath)) {
                    @unlink($imgPath);
                }
            }

            // 3. Supprimer le produit
            $deleted = mysqli_query($conn, "DELETE FROM produits WHERE id = $productId");

            if ($deleted) {
                header('Location: produits.php?notice=deleted');
            } else {
                header('Location: produits.php?notice=error');
            }
            exit();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<title>Supprimer un produit — Admin ElectroShop</title>
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Poppins',sans-serif;background:#f6f7fb;color:#222;display:flex;min-height:100vh}
a{text-decoration:none}

/* ── SIDEBAR ── */
.sidebar{width:240px;background:#111;color:#fff;position:fixed;top:0;left:0;height:100vh;display:flex;flex-direction:column;padding:0 0 24px;overflow-y:auto}
.sidebar-logo{padding:24px 20px;border-bottom:1px solid rgba(255,255,255,.08);font-size:20px;font-weight:800;text-transform:uppercase;letter-spacing:2px}
.sidebar-logo span{color:#ff4242}
.nav-section{padding:20px 12px 8px}
.nav-label{font-size:10px;font-weight:600;text-transform:uppercase;letter-spacing:1.5px;color:#555;padding:0 10px 8px}
.nav-item{display:flex;align-items:center;gap:10px;padding:10px 12px;border-radius:8px;color:#888;font-size:13px;font-weight:500;transition:all .2s;margin-bottom:2px}
.nav-item:hover{background:#1a1a1a;color:#fff}
.nav-item.active{background:rgba(255,66,66,.15);color:#ff4242}
.nav-icon{width:18px;text-align:center}
.nav-badge{margin-left:auto;background:#ff4242;color:#fff;font-size:10px;font-weight:700;padding:2px 7px;border-radius:20px}
.sidebar-footer{margin-top:auto;padding:16px 12px 0;border-top:1px solid rgba(255,255,255,.06)}
.admin-chip{background:#1a1a1a;border-radius:10px;padding:12px;display:flex;align-items:center;gap:10px}
.admin-avatar{width:34px;height:34px;border-radius:50%;background:#ff4242;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:13px;color:#fff;flex-shrink:0}

/* ── MAIN ── */
.main{margin-left:240px;flex:1;display:flex;flex-direction:column}
.topbar{height:74px;background:#fff;border-bottom:1px solid #eee;display:flex;align-items:center;justify-content:space-between;padding:0 30px;position:sticky;top:0;z-index:5;box-shadow:0 2px 10px rgba(0,0,0,.04)}
.topbar h1{font-size:20px;font-weight:800}
.topbar h1 span{color:#ff4242}
.topbar p{font-size:12px;color:#999;margin-top:4px}
.content{padding:28px 30px}

/* ── CARD ── */
.card{max-width:820px;background:#fff;border:1px solid #efefef;border-radius:20px;box-shadow:0 10px 30px rgba(17,17,17,.05);overflow:hidden}
.card-head{padding:24px;border-bottom:1px solid #f3f3f3}
.card-head h2{font-size:18px;font-weight:800}
.card-head p{font-size:12px;color:#888;margin-top:6px}
.card-body{padding:24px}

/* ── ALERTES ── */
.warning{padding:16px 18px;border-radius:14px;font-size:13px;line-height:1.7;margin-bottom:20px;display:flex;align-items:flex-start;gap:10px}
.warning i{margin-top:2px;flex-shrink:0;font-size:16px}
.w-orange{background:#fff5e8;color:#9a6500;border:1px solid rgba(185,120,0,.16)}
.w-red{background:#fff0f0;color:#c23131;border:1px solid rgba(194,49,49,.16)}
.w-green{background:#eefcf2;color:#177344;border:1px solid rgba(23,115,68,.16)}

/* ── PRODUIT ROW ── */
.product-row{display:grid;grid-template-columns:110px 1fr;gap:18px;align-items:center;margin-bottom:22px}
.product-thumb{width:110px;height:110px;border-radius:18px;object-fit:cover;background:#f0f0f0}
.placeholder{width:110px;height:110px;border-radius:18px;background:#f0f0f0;display:flex;align-items:center;justify-content:center;color:#bbb;font-size:32px}
.meta h3{font-size:22px;font-weight:800}
.meta p{font-size:13px;color:#888;margin-top:6px}
.pill{display:inline-flex;align-items:center;gap:6px;padding:5px 12px;border-radius:999px;background:#f4f4f4;color:#666;font-size:11px;font-weight:700;margin-top:10px}

/* ── STATS MINI ── */
.grid{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-top:14px;margin-bottom:24px}
.mini{padding:14px;border:1px solid #f0f0f0;border-radius:14px;background:#fafafa;text-align:center}
.mini strong{display:block;font-size:20px;font-weight:800}
.mini span{display:block;font-size:11px;color:#888;margin-top:6px}

/* ── BOUTONS ── */
.actions{display:flex;gap:12px;flex-wrap:wrap;margin-top:20px}
.btn{display:inline-flex;align-items:center;gap:8px;padding:11px 20px;border-radius:999px;border:none;font-family:'Poppins',sans-serif;font-size:13px;font-weight:600;cursor:pointer;transition:all .2s;text-decoration:none}
.btn-danger{background:#c23131;color:#fff}
.btn-danger:hover{background:#a91d1d;transform:translateY(-1px)}
.btn-warning{background:#b97800;color:#fff}
.btn-warning:hover{background:#9a6500;transform:translateY(-1px)}
.btn-ghost{background:#f0f0f0;color:#555}
.btn-ghost:hover{background:#e4e4e4}

@media(max-width:768px){.sidebar{display:none}.main{margin-left:0}.product-row,.grid{grid-template-columns:1fr}.card{max-width:none}}
</style>
</head>
<body>

<!-- SIDEBAR -->
<aside class="sidebar">
    <div class="sidebar-logo">Electro<span>Shop</span></div>
    <div class="nav-section">
        <div class="nav-label">Principal</div>
        <a href="dashboard.php" class="nav-item"><span class="nav-icon"><i class="fa-solid fa-chart-line"></i></span> Dashboard</a>
        <a href="commandes.php" class="nav-item"><span class="nav-icon"><i class="fa-solid fa-box"></i></span> Commandes</a>
        <a href="messages.php" class="nav-item">
            <span class="nav-icon"><i class="fa-solid fa-envelope"></i></span> Messages
            <?php if ($messagesNonLus > 0): ?><span class="nav-badge"><?= $messagesNonLus ?></span><?php endif; ?>
        </a>
        <a href="paiements.php" class="nav-item"><span class="nav-icon"><i class="fa-solid fa-credit-card"></i></span> Paiements</a>
    </div>
    <div class="nav-section">
        <div class="nav-label">Catalogue</div>
        <a href="produits.php" class="nav-item active"><span class="nav-icon"><i class="fa-solid fa-tv"></i></span> Produits</a>
        <a href="ajouter_produit.php" class="nav-item"><span class="nav-icon"><i class="fa-solid fa-plus"></i></span> Ajouter produit</a>
        <a href="categories.php" class="nav-item"><span class="nav-icon"><i class="fa-solid fa-list"></i></span> Catégories</a>
    </div>
    <div class="nav-section">
        <div class="nav-label">Gestion</div>
        <a href="utilisateurs.php" class="nav-item"><span class="nav-icon"><i class="fa-solid fa-users"></i></span> Clients</a>
        <a href="../Acceuil.php" class="nav-item"><span class="nav-icon"><i class="fa-solid fa-globe"></i></span> Voir le site</a>
    </div>
    <div class="sidebar-footer">
        <div class="admin-chip">
            <div class="admin-avatar"><?= strtoupper(substr($adminName, 0, 1)) ?></div>
            <div>
                <div style="font-size:13px;font-weight:600;color:#fff"><?= htmlspecialchars($adminName) ?></div>
                <div style="font-size:11px;color:#666">Administrateur</div>
            </div>
            <a href="../php/logout.php" style="margin-left:auto;color:#555;font-size:14px" title="Déconnexion"><i class="fa-solid fa-right-from-bracket"></i></a>
        </div>
    </div>
</aside>

<!-- MAIN -->
<main class="main">
    <div class="topbar">
        <div>
            <h1>Suppression du <span>produit</span></h1>
            <p>Vérification avant retrait du catalogue.</p>
        </div>
    </div>

    <div class="content">
        <section class="card">
            <div class="card-head">
                <h2>Confirmer la suppression</h2>
                <p>Produit ID : <?= $productId ?></p>
            </div>
            <div class="card-body">

                <!-- Message selon le cas -->
                <?php if ($hasHistory): ?>
                    <div class="warning w-orange">
                        <i class="fa-solid fa-triangle-exclamation"></i>
                        <div>
                            <strong>Ce produit ne peut pas être supprimé définitivement.</strong><br>
                            Il est référencé dans <strong><?= $nb_commandes ?> commande(s)</strong>.
                            Il sera <strong>désactivé</strong> et retiré de la boutique, mais conservé pour l'historique des ventes.
                            <?php if ($nb_paniers > 0): ?>
                                <br>Il sera également retiré des <strong><?= $nb_paniers ?> panier(s)</strong> clients.
                            <?php endif; ?>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="warning w-red">
                        <i class="fa-solid fa-trash"></i>
                        <div>
                            <strong>Suppression définitive.</strong><br>
                            Ce produit n'est dans aucune commande. Il sera <strong>supprimé définitivement</strong> de la base de données.
                            <?php if ($nb_paniers > 0): ?>
                                Il sera aussi retiré des <strong><?= $nb_paniers ?> panier(s)</strong> clients.
                            <?php endif; ?>
                            Cette action est <strong>irréversible</strong>.
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Infos produit -->
                <div class="product-row">
                    <?php if (!empty($produit['img'])): ?>
                        <img class="product-thumb"
                             src="<?= htmlspecialchars(str_starts_with($produit['img'], 'http') ? $produit['img'] : '../' . $produit['img']) ?>"
                             alt="<?= htmlspecialchars($produit['nom']) ?>"
                             onerror="this.style.display='none'">
                    <?php else: ?>
                        <div class="placeholder"><i class="fa-solid fa-image"></i></div>
                    <?php endif; ?>

                    <div class="meta">
                        <h3><?= htmlspecialchars($produit['nom']) ?></h3>
                        <p><?= htmlspecialchars($produit['marque']) ?> · <?= htmlspecialchars($produit['categorie_nom'] ?? 'Sans catégorie') ?></p>
                        <p><?= number_format((float)$produit['prix'], 0, ',', ' ') ?> F · Stock : <?= (int)$produit['stock'] ?></p>
                        <span class="pill">
                            <i class="fa-solid fa-circle" style="font-size:8px;color:<?= $produit['actif'] ? '#2ecc71' : '#e74c3c' ?>"></i>
                            <?= (int)$produit['actif'] === 1 ? 'Actuellement visible' : 'Déjà masqué' ?>
                        </span>
                    </div>
                </div>

                <!-- Stats mini -->
                <div class="grid">
                    <div class="mini">
                        <strong><?= number_format((float)$produit['prix'], 0, ',', ' ') ?></strong>
                        <span>Prix (F)</span>
                    </div>
                    <div class="mini">
                        <strong><?= (int)$produit['stock'] ?></strong>
                        <span>Stock</span>
                    </div>
                    <div class="mini">
                        <strong style="color:<?= $nb_commandes > 0 ? '#b97800' : '#2ecc71' ?>"><?= $nb_commandes ?></strong>
                        <span>Commandes</span>
                    </div>
                    <div class="mini">
                        <strong><?= date('d/m/Y', strtotime($produit['created_at'])) ?></strong>
                        <span>Date ajout</span>
                    </div>
                </div>

                <!-- Formulaire actions -->
                <form method="post" action="">
                    <?= csrf_field() ?>
                    <div class="actions">
                        <?php if ($hasHistory): ?>
                            <button class="btn btn-warning" type="submit" name="confirm" value="1">
                                <i class="fa-solid fa-eye-slash"></i> Désactiver le produit
                            </button>
                        <?php else: ?>
                            <button class="btn btn-danger" type="submit" name="confirm" value="1"
                                    onclick="return confirm('Supprimer définitivement « <?= htmlspecialchars($produit['nom'], ENT_QUOTES) ?> » ?')">
                                <i class="fa-solid fa-trash"></i> Supprimer définitivement
                            </button>
                        <?php endif; ?>
                        <button class="btn btn-ghost" type="submit" name="cancel" value="1">
                            <i class="fa-solid fa-arrow-left"></i> Annuler
                        </button>
                        <a class="btn btn-ghost" href="modifier_produit.php?id=<?= $productId ?>">
                            <i class="fa-solid fa-pen"></i> Modifier à la place
                        </a>
                    </div>
                </form>

            </div>
        </section>
    </div>
</main>

</body>
</html>