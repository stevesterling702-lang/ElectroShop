<?php
require_once __DIR__ . '/../includes/session.php';
require_once '../includes/db.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: ../pages/connection.php');
    exit();
}

$adminName = $_SESSION['user_name'] ?? 'Admin';
$error     = '';
$success   = '';

// ── Messages non lus ──────────────────────────────
$r = mysqli_query($conn, "SELECT COUNT(*) AS t FROM messages WHERE lu = 0");
$messagesNonLus = (int)mysqli_fetch_assoc($r)['t'];

// ── Commandes en attente ──────────────────────────
$r = mysqli_query($conn, "SELECT COUNT(*) AS t FROM orders WHERE status = 'en_attente'");
$commandesAttente = (int)mysqli_fetch_assoc($r)['t'];

csrf_require();

// ── AJOUTER une catégorie ─────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_ajouter'])) {
    $nom = trim($_POST['nom'] ?? '');

    if (mb_strlen($nom) < 2) {
        $error = "Le nom de la catégorie est obligatoire (min 2 caractères).";
    } else {
        $exists = db_select_one($conn, "SELECT id FROM categories WHERE nom = ?", 's', [$nom]);

        if ($exists) {
            $error = "Cette catégorie existe déjà.";
        } else {
            try {
                db_execute($conn, "INSERT INTO categories (nom) VALUES (?)", 's', [$nom]);
                $success = "Catégorie « $nom » ajoutée avec succès !";
            } catch (RuntimeException $ex) {
                error_log($ex->getMessage());
                $error = "Erreur lors de l'ajout de la catégorie.";
            }
        }
    }
}

// ── RENOMMER une catégorie 
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_renommer'])) {
    $id      = (int)($_POST['cat_id'] ?? 0);
    $nouveau = trim($_POST['nouveau_nom'] ?? '');

    if (mb_strlen($nouveau) < 2) {
        $error = "Le nouveau nom est trop court.";
    } else {
        $exists = db_select_one($conn, "SELECT id FROM categories WHERE nom = ? AND id != ?", 'si', [$nouveau, $id]);
        if ($exists) {
            $error = "Ce nom est déjà utilisé par une autre catégorie.";
        } else {
            db_execute($conn, "UPDATE categories SET nom = ? WHERE id = ?", 'si', [$nouveau, $id]);
            $success = "Catégorie renommée en « $nouveau » avec succès !";
        }
    }
}

// ── SUPPRIMER une catégorie (POST + CSRF) ─────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['supprimer'])) {
    $id = (int)$_POST['supprimer'];
    // Vérifier si des produits y sont liés
    $check      = db_select_one($conn, "SELECT COUNT(*) AS t FROM produits WHERE categorie_id = ?", 'i', [$id]);
    $nbProduits = (int)($check['t'] ?? 0);

    if ($nbProduits > 0) {
        $error = "Impossible de supprimer cette catégorie car elle contient $nbProduits produit(s).";
    } else {
        db_execute($conn, "DELETE FROM categories WHERE id = ?", 'i', [$id]);
        $success = "Catégorie supprimée avec succès.";
    }
}

// ── STATS ─────────────────────────────────────────
$r = mysqli_query($conn, "
    SELECT
        (SELECT COUNT(*) FROM categories) AS categories,
        (SELECT COUNT(*) FROM produits) AS produits,
        (SELECT COUNT(*) FROM produits WHERE actif = 1) AS actifs,
        (SELECT COUNT(*) FROM produits WHERE categorie_id IS NULL) AS sans_categorie
");
$stats = mysqli_fetch_assoc($r);

// ── LISTE catégories ──────────────────────────────
$categories = [];
$r = mysqli_query($conn, "
    SELECT c.id, c.nom,
           COUNT(p.id) AS total_produits,
           SUM(CASE WHEN p.actif = 1 THEN 1 ELSE 0 END) AS produits_actifs
    FROM categories c
    LEFT JOIN produits p ON p.categorie_id = c.id
    GROUP BY c.id, c.nom
    ORDER BY c.nom ASC
");
while ($row = mysqli_fetch_assoc($r)) $categories[] = $row;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<title>Catégories — Admin ElectroShop</title>
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Poppins',sans-serif;background:#f8f9fa;color:#222;display:flex;min-height:100vh;font-size:14px}
a{text-decoration:none}

/* ── SIDEBAR ── */
.sidebar{width:240px;background:#111;color:#fff;position:fixed;top:0;left:0;height:100vh;display:flex;flex-direction:column;padding:0 0 24px;z-index:100;overflow-y:auto}
.sidebar-logo{padding:24px 20px;border-bottom:1px solid rgba(255,255,255,.08);font-size:20px;font-weight:800;text-transform:uppercase;letter-spacing:2px}
.sidebar-logo span{color:#ff4242}
.nav-section{padding:20px 12px 8px}
.nav-label{font-size:10px;font-weight:600;text-transform:uppercase;letter-spacing:1.5px;color:#555;padding:0 10px 8px}
.nav-item{display:flex;align-items:center;gap:10px;padding:10px 12px;border-radius:8px;color:#888;font-size:13px;font-weight:500;transition:all .2s;margin-bottom:2px}
.nav-item:hover{background:#1a1a1a;color:#fff}
.nav-item.active{background:rgba(255,66,66,.15);color:#ff4242}
.nav-icon{width:18px;text-align:center;font-size:14px}
.nav-badge{margin-left:auto;background:#ff4242;color:#fff;font-size:10px;font-weight:700;padding:2px 7px;border-radius:20px}
.sidebar-footer{margin-top:auto;padding:16px 12px 0;border-top:1px solid rgba(255,255,255,.06)}
.admin-chip{background:#1a1a1a;border-radius:10px;padding:12px;display:flex;align-items:center;gap:10px}
.admin-avatar{width:34px;height:34px;border-radius:50%;background:#ff4242;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:13px;color:#fff;flex-shrink:0}

/* ── MAIN ── */
.main{margin-left:240px;flex:1}
.topbar{height:70px;background:#fff;border-bottom:1px solid #eee;display:flex;align-items:center;padding:0 32px;justify-content:space-between;position:sticky;top:0;z-index:50;box-shadow:0 2px 8px rgba(0,0,0,.05)}
.topbar h1{font-size:18px;font-weight:800}
.topbar h1 span{color:#ff4242}
.content{padding:28px 32px;display:flex;flex-direction:column;gap:22px}

/* ── ALERTES ── */
.alert{padding:12px 16px;border-radius:10px;font-size:13px;font-weight:500;display:flex;align-items:center;gap:10px}
.alert-error{background:#fff0f0;color:#e74c3c;border:1px solid rgba(231,76,60,.2)}
.alert-success{background:#f0fff4;color:#27ae60;border:1px solid rgba(39,174,96,.2)}

/* ── BOUTONS ── */
.btn{display:inline-flex;align-items:center;gap:8px;padding:9px 20px;border-radius:50px;font-family:'Poppins',sans-serif;font-size:13px;font-weight:600;cursor:pointer;border:none;transition:all .2s}
.btn-primary{background:#ff4242;color:#fff}
.btn-primary:hover{background:#cc2222;transform:translateY(-1px)}
.btn-ghost{background:#f0f0f0;color:#555}
.btn-ghost:hover{background:#e0e0e0}
.btn-sm{padding:6px 13px;font-size:12px;border-radius:8px}
.btn-edit{background:#e8f2ff;color:#1b63c9}
.btn-edit:hover{background:#1b63c9;color:#fff}
.btn-delete{background:#fff0f0;color:#e74c3c}
.btn-delete:hover{background:#e74c3c;color:#fff}

/* ── STATS ── */
.stats-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:16px}
.stat-card{background:#fff;border-radius:14px;padding:20px 22px;border:1px solid #f0f0f0;box-shadow:0 2px 10px rgba(0,0,0,.04);display:flex;align-items:center;gap:14px}
.stat-icon{width:44px;height:44px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:20px;flex-shrink:0}
.si-red{background:#fff0f0;color:#ff4242}
.si-blue{background:#e8f2ff;color:#1b63c9}
.si-green{background:#e7f8ed;color:#14833b}
.si-orange{background:#fff8e6;color:#f39c12}
.stat-num{font-size:24px;font-weight:800;line-height:1}
.stat-lbl{font-size:11px;color:#aaa;margin-top:3px}

/* ── LAYOUT ── */
.layout-two{display:grid;grid-template-columns:1fr 340px;gap:22px;align-items:start}

/* ── CARD ── */
.card{background:#fff;border-radius:14px;border:1px solid #f0f0f0;box-shadow:0 2px 10px rgba(0,0,0,.04);overflow:hidden}
.card-head{padding:18px 22px;border-bottom:1px solid #f5f5f5;display:flex;align-items:center;justify-content:space-between}
.card-head h2{font-size:15px;font-weight:700}
.card-head p{font-size:12px;color:#aaa;margin-top:3px}
.card-body{padding:20px 22px}

/* ── TABLE ── */
table{width:100%;border-collapse:collapse}
th{text-align:left;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:1px;color:#aaa;padding:10px 14px;background:#fafafa;border-bottom:1px solid #f0f0f0}
td{padding:13px 14px;border-bottom:1px solid #f5f5f5;font-size:13px;vertical-align:middle}
tr:last-child td{border-bottom:none}
tr:hover td{background:#fafafa}

/* ── BADGE ── */
.badge{display:inline-flex;align-items:center;padding:4px 10px;border-radius:20px;font-size:11px;font-weight:700}
.badge-blue{background:#e8f2ff;color:#1b63c9}
.badge-green{background:#e7f8ed;color:#14833b}
.badge-gray{background:#f0f0f0;color:#888}

/* ── FORM ── */
.field{display:flex;flex-direction:column;gap:6px;margin-bottom:14px}
.label{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:#777}
.input{padding:11px 14px;border-radius:10px;border:1.5px solid #eee;font-family:'Poppins',sans-serif;font-size:13px;color:#222;transition:border-color .2s;outline:none;width:100%}
.input:focus{border-color:#ff4242;box-shadow:0 0 0 4px rgba(255,66,66,.08)}

/* ── MODAL ── */
.modal-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:1000;align-items:center;justify-content:center}
.modal-overlay.open{display:flex}
.modal{background:#fff;border-radius:18px;width:100%;max-width:420px;box-shadow:0 20px 60px rgba(0,0,0,.2);overflow:hidden;animation:slideUp .3s ease}
@keyframes slideUp{from{opacity:0;transform:translateY(20px)}to{opacity:1;transform:translateY(0)}}
.modal-head{padding:20px 24px;border-bottom:1px solid #f0f0f0;display:flex;align-items:center;justify-content:space-between}
.modal-head h3{font-size:16px;font-weight:800}
.modal-head h3 span{color:#ff4242}
.modal-close{background:none;border:none;font-size:20px;cursor:pointer;color:#aaa}
.modal-close:hover{color:#222}
.modal-body{padding:22px 24px}
.modal-foot{padding:16px 24px;background:#fafafa;border-top:1px solid #f0f0f0;display:flex;gap:10px;justify-content:flex-end}

/* ── EMPTY ── */
.empty{text-align:center;padding:50px 20px;color:#ccc}
.empty i{font-size:2.5rem;margin-bottom:12px;display:block}

@media(max-width:1100px){.layout-two{grid-template-columns:1fr}.stats-grid{grid-template-columns:repeat(2,1fr)}}
@media(max-width:768px){.sidebar{display:none}.main{margin-left:0}}
</style>
</head>
<body>

<!-- ══ SIDEBAR ══ -->
<aside class="sidebar">
    <div class="sidebar-logo">Electro<span>Shop</span></div>
    <div class="nav-section">
        <div class="nav-label">Principal</div>
        <a href="dashboard.php" class="nav-item"><span class="nav-icon"><i class="fa-solid fa-chart-line"></i></span> Dashboard</a>
        <a href="commandes.php" class="nav-item">
            <span class="nav-icon"><i class="fa-solid fa-box"></i></span> Commandes
            <?php if ($commandesAttente > 0): ?><span class="nav-badge"><?= $commandesAttente ?></span><?php endif; ?>
        </a>
        <a href="messages.php" class="nav-item">
            <span class="nav-icon"><i class="fa-solid fa-envelope"></i></span> Messages
            <?php if ($messagesNonLus > 0): ?><span class="nav-badge"><?= $messagesNonLus ?></span><?php endif; ?>
        </a>
        <a href="paiements.php" class="nav-item"><span class="nav-icon"><i class="fa-solid fa-credit-card"></i></span> Paiements</a>
    </div>
    <div class="nav-section">
        <div class="nav-label">Catalogue</div>
        <a href="produits.php" class="nav-item"><span class="nav-icon"><i class="fa-solid fa-tv"></i></span> Produits</a>
        <a href="ajouter_produit.php" class="nav-item"><span class="nav-icon"><i class="fa-solid fa-plus"></i></span> Ajouter produit</a>
        <a href="categories.php" class="nav-item active"><span class="nav-icon"><i class="fa-solid fa-list"></i></span> Catégories</a>
    </div>
    <div class="nav-section">
        <div class="nav-label">Gestion</div>
        <a href="utilisateurs.php" class="nav-item"><span class="nav-icon"><i class="fa-solid fa-users"></i></span> Clients</a>
        <a href="../Acceuil.php" class="nav-item"><span class="nav-icon"><i class="fa-solid fa-globe"></i></span> Voir le site</a>
    </div>
    <div class="sidebar-footer">
        <div class="admin-chip">
            <div class="admin-avatar"><?= strtoupper(substr($adminName,0,1)) ?></div>
            <div>
                <div style="font-size:13px;font-weight:600;color:#fff"><?= htmlspecialchars($adminName) ?></div>
                <div style="font-size:11px;color:#555">Administrateur</div>
            </div>
            <a href="../php/logout.php" style="margin-left:auto;color:#555;text-decoration:none" title="Déconnexion">
                <i class="fa-solid fa-right-from-bracket"></i>
            </a>
        </div>
    </div>
</aside>

<!-- ══ MAIN ══ -->
<main class="main">
    <div class="topbar">
        <h1>Gestion des <span>catégories</span></h1>
        <a href="produits.php" class="btn btn-ghost">
            <i class="fa-solid fa-tv"></i> Voir les produits
        </a>
    </div>

    <div class="content">

        <!-- Alertes -->
        <?php if ($error): ?>
            <div class="alert alert-error"><i class="fa-solid fa-circle-exclamation"></i> <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success"><i class="fa-solid fa-circle-check"></i> <?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <!-- Stats -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon si-red"><i class="fa-solid fa-layer-group"></i></div>
                <div><div class="stat-num"><?= $stats['categories'] ?></div><div class="stat-lbl">Catégories</div></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon si-blue"><i class="fa-solid fa-tv"></i></div>
                <div><div class="stat-num"><?= $stats['produits'] ?></div><div class="stat-lbl">Produits total</div></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon si-green"><i class="fa-solid fa-circle-check"></i></div>
                <div><div class="stat-num"><?= $stats['actifs'] ?></div><div class="stat-lbl">Produits actifs</div></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon si-orange"><i class="fa-solid fa-triangle-exclamation"></i></div>
                <div><div class="stat-num"><?= $stats['sans_categorie'] ?></div><div class="stat-lbl">Sans catégorie</div></div>
            </div>
        </div>

        <div class="layout-two">

            <!-- Liste catégories -->
            <div class="card">
                <div class="card-head">
                    <div>
                        <h2>Liste des catégories</h2>
                        <p><?= count($categories) ?> catégorie(s) enregistrée(s)</p>
                    </div>
                </div>
                <div style="overflow-x:auto">
                    <?php if (empty($categories)): ?>
                        <div class="empty">
                            <i class="fa-solid fa-layer-group"></i>
                            <p>Aucune catégorie pour le moment.</p>
                        </div>
                    <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Catégorie</th>
                                <th>Produits</th>
                                <th>Actifs</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($categories as $cat): ?>
                            <tr>
                                <td style="color:#ccc;font-size:12px"><?= $cat['id'] ?></td>
                                <td style="font-weight:700"><?= htmlspecialchars($cat['nom']) ?></td>
                                <td>
                                    <span class="badge <?= $cat['total_produits'] > 0 ? 'badge-blue' : 'badge-gray' ?>">
                                        <?= (int)$cat['total_produits'] ?> produit(s)
                                    </span>
                                </td>
                                <td>
                                    <span class="badge <?= $cat['produits_actifs'] > 0 ? 'badge-green' : 'badge-gray' ?>">
                                        <?= (int)($cat['produits_actifs'] ?? 0) ?> actif(s)
                                    </span>
                                </td>
                                <td>
                                    <div style="display:flex;gap:6px">
                                        <!-- Renommer -->
                                        <button class="btn btn-sm btn-edit"
                                            onclick="ouvrirRenommer(<?= $cat['id'] ?>, '<?= htmlspecialchars($cat['nom'], ENT_QUOTES) ?>')">
                                            <i class="fa-solid fa-pen"></i>
                                        </button>
                                        <!-- Supprimer -->
                                        <?php if ((int)$cat['total_produits'] === 0): ?>
                                        <form method="post" action="" style="display:inline">
                                            <?= csrf_field() ?>
                                            <button type="submit" name="supprimer" value="<?= (int)$cat['id'] ?>"
                                                    class="btn btn-sm btn-delete"
                                                    onclick="return confirm('Supprimer la catégorie « <?= e($cat['nom']) ?> » ?')">
                                                <i class="fa-solid fa-trash"></i>
                                            </button>
                                        </form>
                                        <?php else: ?>
                                        <span class="btn btn-sm" style="opacity:.3;cursor:not-allowed;background:#f0f0f0;color:#aaa"
                                              title="Impossible — contient des produits">
                                            <i class="fa-solid fa-trash"></i>
                                        </span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Ajouter catégorie -->
            <div class="card">
                <div class="card-head">
                    <h2>Ajouter une catégorie</h2>
                </div>
                <div class="card-body">
                    <form method="post" action="">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action_ajouter" value="1">
                        <div class="field">
                            <label class="label" for="nom">Nom de la catégorie *</label>
                            <input class="input" id="nom" name="nom" type="text"
                                   placeholder="Ex: Smartphones, Laptops..." required>
                        </div>
                        <button class="btn btn-primary" type="submit">
                            <i class="fa-solid fa-plus"></i> Ajouter la catégorie
                        </button>
                    </form>

                    <!-- Catégories par défaut suggérées -->
                    <div style="margin-top:24px;padding-top:20px;border-top:1px solid #f0f0f0">
                        <p style="font-size:12px;color:#aaa;margin-bottom:12px;font-weight:600;text-transform:uppercase;letter-spacing:.5px">
                            Suggestions rapides
                        </p>
                        <div style="display:flex;flex-wrap:wrap;gap:8px">
                            <?php
                            $suggestions = ['Smartphones','Ordinateurs','Télévisions','Audio','Accessoires','Gaming','Caméras','Imprimantes'];
                            $existingNames = array_column($categories, 'nom');
                            foreach ($suggestions as $s):
                                if (!in_array($s, $existingNames)):
                            ?>
                            <form method="post" action="" style="margin:0">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action_ajouter" value="1">
                                <input type="hidden" name="nom" value="<?= $s ?>">
                                <button type="submit" style="
                                    background:#f8f9fa;border:1px solid #eee;
                                    border-radius:50px;padding:6px 14px;
                                    font-size:12px;font-weight:600;color:#555;
                                    cursor:pointer;transition:all .2s;font-family:'Poppins',sans-serif;
                                " onmouseover="this.style.background='#ff4242';this.style.color='#fff';this.style.borderColor='#ff4242'"
                                   onmouseout="this.style.background='#f8f9fa';this.style.color='#555';this.style.borderColor='#eee'">
                                    + <?= $s ?>
                                </button>
                            </form>
                            <?php endif; endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</main>

<!-- ══ MODAL RENOMMER ══ -->
<div class="modal-overlay" id="modal-renommer">
    <div class="modal">
        <div class="modal-head">
            <h3>Renommer la <span>catégorie</span></h3>
            <button class="modal-close" onclick="fermerModal()">✕</button>
        </div>
        <form method="POST" action="">
        <?= csrf_field() ?>
        <input type="hidden" name="action_renommer" value="1">
        <input type="hidden" name="cat_id" id="renommer-id">
        <div class="modal-body">
            <div class="field">
                <label class="label">Nouveau nom</label>
                <input type="text" name="nouveau_nom" id="renommer-nom"
                       class="input" placeholder="Nouveau nom..." required>
            </div>
        </div>
        <div class="modal-foot">
            <button type="button" class="btn btn-ghost" onclick="fermerModal()">Annuler</button>
            <button type="submit" class="btn btn-primary">
                <i class="fa-solid fa-check"></i> Enregistrer
            </button>
        </div>
        </form>
    </div>
</div>

<script>
function ouvrirRenommer(id, nom) {
    document.getElementById('renommer-id').value  = id;
    document.getElementById('renommer-nom').value = nom;
    document.getElementById('modal-renommer').classList.add('open');
    document.body.style.overflow = 'hidden';
}
function fermerModal() {
    document.getElementById('modal-renommer').classList.remove('open');
    document.body.style.overflow = '';
}
document.getElementById('modal-renommer').addEventListener('click', e => {
    if (e.target === e.currentTarget) fermerModal();
});
</script>

</body>
</html>