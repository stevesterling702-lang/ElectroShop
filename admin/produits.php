<?php
require_once __DIR__ . '/../includes/session.php';
require_once '../includes/db.php';
require_once '../includes/asset_helpers.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: ../pages/connection.php');
    exit();
}

$adminName = $_SESSION['user_name'] ?? 'Admin';

function admin_redirect_products(array $params = []): void
{
    $query = http_build_query($params);
    header('Location: produits.php' . ($query !== '' ? '?' . $query : ''));
    exit();
}

$messagesResult = mysqli_query($conn, "SELECT COUNT(*) AS total FROM messages WHERE lu = 0");
$messagesNonLus = $messagesResult ? (int) (mysqli_fetch_assoc($messagesResult)['total'] ?? 0) : 0;

csrf_require();

// ── Activer / masquer un produit (POST + CSRF) ──
$toggleId = isset($_POST['id']) ? (int) $_POST['id'] : 0;
$toggleValue = $_POST['toggle'] ?? null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $toggleId > 0 && ($toggleValue === '0' || $toggleValue === '1')) {
    db_execute($conn, "UPDATE produits SET actif = ? WHERE id = ?", 'ii', [(int) $toggleValue, $toggleId]);

    $params = $_GET;
    $params['notice'] = $toggleValue === '1' ? 'activated' : 'disabled';
    admin_redirect_products($params);
}

$categories = [];
$categoriesResult = mysqli_query($conn, "SELECT id, nom FROM categories ORDER BY nom ASC");
if ($categoriesResult) {
    while ($row = mysqli_fetch_assoc($categoriesResult)) {
        $categories[] = $row;
    }
}

$stats = [
    'total' => 0,
    'actifs' => 0,
    'inactifs' => 0,
    'stock_faible' => 0,
    'rupture' => 0,
];
$statsResult = mysqli_query($conn, "
    SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN actif = 1 THEN 1 ELSE 0 END) AS actifs,
        SUM(CASE WHEN actif = 0 THEN 1 ELSE 0 END) AS inactifs,
        SUM(CASE WHEN stock BETWEEN 1 AND 3 THEN 1 ELSE 0 END) AS stock_faible,
        SUM(CASE WHEN stock = 0 THEN 1 ELSE 0 END) AS rupture
    FROM produits
");
if ($statsResult) {
    $stats = array_merge($stats, array_map('intval', mysqli_fetch_assoc($statsResult) ?: []));
}

$search = trim($_GET['q'] ?? '');
$statut = $_GET['statut'] ?? 'tous';
$stock = $_GET['stock'] ?? 'tous';
$categorieId = isset($_GET['categorie']) ? (int) $_GET['categorie'] : 0;

$allowedStatuts = ['tous', 'actif', 'inactif'];
if (!in_array($statut, $allowedStatuts, true)) {
    $statut = 'tous';
}

$allowedStocks = ['tous', 'disponible', 'faible', 'rupture'];
if (!in_array($stock, $allowedStocks, true)) {
    $stock = 'tous';
}

$where  = ["1=1"];
$types  = '';
$params = [];
if ($search !== '') {
    $like    = '%' . $search . '%';
    $where[] = "(p.nom LIKE ? OR p.marque LIKE ? OR IFNULL(p.description, '') LIKE ?)";
    $types  .= 'sss';
    $params  = [$like, $like, $like];
}
if ($statut === 'actif') {
    $where[] = "p.actif = 1";
} elseif ($statut === 'inactif') {
    $where[] = "p.actif = 0";
}
if ($stock === 'disponible') {
    $where[] = "p.stock > 3";
} elseif ($stock === 'faible') {
    $where[] = "p.stock BETWEEN 1 AND 3";
} elseif ($stock === 'rupture') {
    $where[] = "p.stock = 0";
}
if ($categorieId > 0) {
    $where[]  = "p.categorie_id = ?";
    $types   .= 'i';
    $params[] = $categorieId;
}

$produits = [];
$rows = db_select_all($conn, "
    SELECT p.*, c.nom AS categorie_nom
    FROM produits p
    LEFT JOIN categories c ON c.id = p.categorie_id
    WHERE " . implode(' AND ', $where) . "
    ORDER BY p.created_at DESC, p.id DESC
", $types, $params);
foreach ($rows as $row) {
    $row['img_url'] = resolve_public_asset_url($row['img'] ?? '');
    $produits[] = $row;
}

$noticeMap = [
    'created' => "Produit ajoute avec succes.",
    'updated' => "Produit mis a jour avec succes.",
    'deleted' => "Produit supprime definitivement.",
    'archived' => "Produit retire du catalogue. Il a ete desactive pour conserver l'historique des commandes.",
    'activated' => "Produit reactive dans la boutique.",
    'disabled' => "Produit masque dans la boutique.",
    'not_found' => "Produit introuvable.",
];
$noticeKey = $_GET['notice'] ?? '';
$notice = $noticeMap[$noticeKey] ?? '';

function is_selected(string $value, string $current): string
{
    return $value === $current ? 'selected' : '';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<title>Produits - Admin ElectroShop</title>
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Poppins',sans-serif;background:#f6f7fb;color:#222;display:flex;min-height:100vh}
a{text-decoration:none}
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
.main{margin-left:240px;flex:1;display:flex;flex-direction:column}
.topbar{height:74px;background:#fff;border-bottom:1px solid #eee;display:flex;align-items:center;justify-content:space-between;padding:0 30px;position:sticky;top:0;z-index:5;box-shadow:0 2px 10px rgba(0,0,0,.04)}
.topbar h1{font-size:20px;font-weight:800}
.topbar h1 span{color:#ff4242}
.topbar p{font-size:12px;color:#999;margin-top:4px}
.btn{display:inline-flex;align-items:center;gap:8px;padding:10px 18px;border-radius:999px;border:none;font-family:'Poppins',sans-serif;font-size:13px;font-weight:600;cursor:pointer;transition:all .2s}
.btn-primary{background:#ff4242;color:#fff}
.btn-primary:hover{background:#d93131;transform:translateY(-1px)}
.content{padding:28px 30px;display:flex;flex-direction:column;gap:20px}
.stats-grid{display:grid;grid-template-columns:repeat(5,1fr);gap:14px}
.stat-card{background:#fff;border-radius:16px;border:1px solid #efefef;padding:20px;box-shadow:0 8px 24px rgba(17,17,17,.04)}
.stat-card strong{display:block;font-size:28px;line-height:1;font-weight:800}
.stat-card span{display:block;font-size:12px;color:#888;margin-top:10px}
.filters-card,.table-card{background:#fff;border:1px solid #efefef;border-radius:18px;box-shadow:0 10px 30px rgba(17,17,17,.05)}
.filters-card{padding:22px}
.filters-form{display:grid;grid-template-columns:1.3fr 1fr 1fr 1fr auto;gap:14px;align-items:end}
.field{display:flex;flex-direction:column;gap:7px}
.label{font-size:11px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:#777}
.input,.select{width:100%;border:1.5px solid #ececec;border-radius:12px;padding:13px 14px;font:inherit;color:#222;background:#fff;outline:none;transition:border-color .2s,box-shadow .2s}
.input:focus,.select:focus{border-color:#ff4242;box-shadow:0 0 0 4px rgba(255,66,66,.08)}
.table-head{padding:20px 22px;border-bottom:1px solid #f3f3f3;display:flex;justify-content:space-between;align-items:center;gap:16px}
.table-head h2{font-size:16px;font-weight:800}
.table-head p{font-size:12px;color:#888;margin-top:5px}
.notice{margin:0 0 4px;border-radius:14px;padding:14px 16px;background:#eefcf2;color:#177344;border:1px solid rgba(23,115,68,.14);font-size:13px;font-weight:500}
.table-wrap{overflow-x:auto}
table{width:100%;border-collapse:collapse}
th{text-align:left;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:1px;color:#999;padding:15px 18px;background:#fafafa;border-bottom:1px solid #f0f0f0}
td{padding:16px 18px;border-bottom:1px solid #f5f5f5;font-size:13px;vertical-align:middle}
tr:last-child td{border-bottom:none}
tr:hover td{background:#fcfcfc}
.product-cell{display:flex;align-items:center;gap:12px;min-width:250px}
.product-thumb{width:58px;height:58px;border-radius:12px;object-fit:cover;background:#f0f0f0;flex-shrink:0}
.product-placeholder{width:58px;height:58px;border-radius:12px;background:#f1f1f1;display:flex;align-items:center;justify-content:center;color:#bbb;font-size:18px;flex-shrink:0}
.product-name{font-weight:700;color:#222}
.product-brand{font-size:12px;color:#888;margin-top:4px}
.badge{display:inline-flex;align-items:center;gap:6px;padding:6px 10px;border-radius:999px;font-size:11px;font-weight:700}
.badge-active{background:#eaf8ef;color:#178246}
.badge-inactive{background:#f3f3f3;color:#777}
.stock-badge-ok{background:#eef6ff;color:#1b63c9}
.stock-badge-low{background:#fff6e8;color:#b97800}
.stock-badge-out{background:#fff0f0;color:#c23131}
.actions{display:flex;gap:8px;flex-wrap:wrap}
button.action-link{border:0;font-family:inherit;cursor:pointer}
.action-link{display:inline-flex;align-items:center;gap:7px;padding:8px 12px;border-radius:10px;font-size:12px;font-weight:600;transition:all .2s}
.action-edit{background:#f2f6ff;color:#1b63c9}
.action-edit:hover{background:#1b63c9;color:#fff}
.action-toggle{background:#fff6e8;color:#b97800}
.action-toggle:hover{background:#b97800;color:#fff}
.action-delete{background:#fff0f0;color:#c23131}
.action-delete:hover{background:#c23131;color:#fff}
.empty{padding:60px 20px;text-align:center;color:#bbb}
.empty i{font-size:44px;display:block;margin-bottom:14px}
@media(max-width:1180px){.stats-grid{grid-template-columns:repeat(3,1fr)}.filters-form{grid-template-columns:1fr 1fr}}
@media(max-width:768px){.sidebar{display:none}.main{margin-left:0}.topbar{padding:0 18px;height:auto;min-height:74px}.content{padding:20px 18px}.stats-grid,.filters-form{grid-template-columns:1fr}}
</style>
</head>
<body>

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
            <a href="../php/logout.php" style="margin-left:auto;color:#555;font-size:14px;text-decoration:none" title="Déconnexion"><i class="fa-solid fa-right-from-bracket"></i></a>
        </div>
    </div>
</aside>

<main class="main">
    <div class="topbar">
        <div>
            <h1>Gestion des <span>produits</span></h1>
            <p>Recherche, filtrage, activation, modification et suppression du catalogue.</p>
        </div>
        <a href="ajouter_produit.php" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Nouveau produit</a>
    </div>

    <div class="content">
        <?php if ($notice !== ''): ?>
            <div class="notice"><?= htmlspecialchars($notice) ?></div>
        <?php endif; ?>

        <section class="stats-grid">
            <article class="stat-card"><strong><?= $stats['total'] ?></strong><span>Produits au total</span></article>
            <article class="stat-card"><strong><?= $stats['actifs'] ?></strong><span>Produits actifs</span></article>
            <article class="stat-card"><strong><?= $stats['inactifs'] ?></strong><span>Produits inactifs</span></article>
            <article class="stat-card"><strong><?= $stats['stock_faible'] ?></strong><span>Stock faible</span></article>
            <article class="stat-card"><strong><?= $stats['rupture'] ?></strong><span>Ruptures</span></article>
        </section>

        <section class="filters-card">
            <form class="filters-form" method="get" action="">
                <div class="field">
                    <label class="label" for="q">Recherche</label>
                    <input class="input" id="q" name="q" type="text" placeholder="Nom, marque ou description" value="<?= htmlspecialchars($search) ?>">
                </div>

                <div class="field">
                    <label class="label" for="statut">Statut</label>
                    <select class="select" id="statut" name="statut">
                        <option value="tous" <?= is_selected('tous', $statut) ?>>Tous</option>
                        <option value="actif" <?= is_selected('actif', $statut) ?>>Actifs</option>
                        <option value="inactif" <?= is_selected('inactif', $statut) ?>>Inactifs</option>
                    </select>
                </div>

                <div class="field">
                    <label class="label" for="stock">Stock</label>
                    <select class="select" id="stock" name="stock">
                        <option value="tous" <?= is_selected('tous', $stock) ?>>Tous</option>
                        <option value="disponible" <?= is_selected('disponible', $stock) ?>>Disponible</option>
                        <option value="faible" <?= is_selected('faible', $stock) ?>>Faible</option>
                        <option value="rupture" <?= is_selected('rupture', $stock) ?>>Rupture</option>
                    </select>
                </div>

                <div class="field">
                    <label class="label" for="categorie">Categorie</label>
                    <select class="select" id="categorie" name="categorie">
                        <option value="0">Toutes</option>
                        <?php foreach ($categories as $categorie): ?>
                            <option value="<?= (int) $categorie['id'] ?>" <?= (int) $categorie['id'] === $categorieId ? 'selected' : '' ?>>
                                <?= htmlspecialchars($categorie['nom']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field">
                    <button class="btn btn-primary" type="submit"><i class="fa-solid fa-filter"></i> Filtrer</button>
                </div>
            </form>
        </section>

        <section class="table-card">
            <div class="table-head">
                <div>
                    <h2>Catalogue</h2>
                    <p><?= count($produits) ?> produit(s) correspondent aux filtres actuels.</p>
                </div>
            </div>

            <div class="table-wrap">
                <?php if (empty($produits)): ?>
                    <div class="empty">
                        <i class="fa-solid fa-box-open"></i>
                        <p>Aucun produit ne correspond a ces filtres.</p>
                    </div>
                <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Produit</th>
                                <th>Categorie</th>
                                <th>Prix</th>
                                <th>Stock</th>
                                <th>Statut</th>
                                <th>Ajoute le</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($produits as $produit): ?>
                                <?php
                                $toggleValueNext = (int) $produit['actif'] === 1 ? '0' : '1';
                                $toggleUrl = 'produits.php' . (!empty($_GET) ? '?' . http_build_query($_GET) : '');

                                if ((int) $produit['stock'] === 0) {
                                    $stockClass = 'stock-badge-out';
                                    $stockLabel = 'Rupture';
                                } elseif ((int) $produit['stock'] <= 3) {
                                    $stockClass = 'stock-badge-low';
                                    $stockLabel = (int) $produit['stock'] . ' restant(s)';
                                } else {
                                    $stockClass = 'stock-badge-ok';
                                    $stockLabel = (int) $produit['stock'] . ' en stock';
                                }
                                ?>
                                <tr>
                                    <td>
                                        <div class="product-cell">
                                            <?php if (!empty($produit['img'])): ?>
                                                <img class="product-thumb" src="<?= htmlspecialchars($produit['img_url']) ?>" alt="<?= htmlspecialchars($produit['nom']) ?>">
                                            <?php else: ?>
                                                <div class="product-placeholder"><i class="fa-solid fa-image"></i></div>
                                            <?php endif; ?>
                                            <div>
                                                <div class="product-name"><?= htmlspecialchars($produit['nom']) ?></div>
                                                <div class="product-brand"><?= htmlspecialchars($produit['marque']) ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?= htmlspecialchars($produit['categorie_nom'] ?? 'Sans categorie') ?></td>
                                    <td style="font-weight:700"><?= number_format((float) $produit['prix'], 0, ',', ' ') ?> F</td>
                                    <td><span class="badge <?= $stockClass ?>"><?= htmlspecialchars($stockLabel) ?></span></td>
                                    <td>
                                        <span class="badge <?= (int) $produit['actif'] === 1 ? 'badge-active' : 'badge-inactive' ?>">
                                            <?= (int) $produit['actif'] === 1 ? 'Visible' : 'Masque' ?>
                                        </span>
                                    </td>
                                    <td><?= date('d/m/Y H:i', strtotime($produit['created_at'])) ?></td>
                                    <td>
                                        <div class="actions">
                                            <a class="action-link action-edit" href="modifier_produit.php?id=<?= (int) $produit['id'] ?>">
                                                <i class="fa-solid fa-pen"></i> Modifier
                                            </a>
                                            <form method="post" action="<?= e($toggleUrl) ?>" style="display:inline">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="id" value="<?= (int) $produit['id'] ?>">
                                                <input type="hidden" name="toggle" value="<?= $toggleValueNext ?>">
                                                <button type="submit" class="action-link action-toggle">
                                                    <i class="fa-solid fa-power-off"></i>
                                                    <?= (int) $produit['actif'] === 1 ? 'Masquer' : 'Activer' ?>
                                                </button>
                                            </form>
                                            <a class="action-link action-delete" href="supprimer_produit.php?id=<?= (int) $produit['id'] ?>">
                                                <i class="fa-solid fa-trash"></i> Supprimer
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </section>
    </div>
</main>

</body>
</html>
