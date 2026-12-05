<?php
require_once __DIR__ . '/../includes/session.php';
require_once '../includes/db.php';

// Protection admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../pages/connection.php');
    exit();
}

$statuts_valides = ['en_attente', 'en_cours', 'livree', 'annulee'];

csrf_require();

// ── Changer le statut d'une commande (POST + CSRF) ─
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['statut'], $_POST['id'])) {
    $id     = (int)$_POST['id'];
    $statut = (string)$_POST['statut'];
    $retour = (string)($_POST['filtre'] ?? 'tous');
    if ($id > 0 && in_array($statut, $statuts_valides, true)) {
        db_execute($conn, "UPDATE orders SET status = ? WHERE id = ?", 'si', [$statut, $id]);
    }
    $retourFiltre = in_array($retour, $statuts_valides, true) ? $retour : 'tous';
    header('Location: commandes.php?filtre=' . $retourFiltre);
    exit();
}

// ── Filtre par statut (liste blanche) ─────────────
$filtre = (string)($_GET['filtre'] ?? 'tous');
if (!in_array($filtre, $statuts_valides, true)) $filtre = 'tous';
$where  = ($filtre !== 'tous') ? "WHERE o.status = '$filtre'" : '';

// ── Récupérer les commandes ───────────────────────
$commandes = [];
$result = mysqli_query($conn, "
    SELECT o.id, o.total, o.status, o.methode_paiement, o.created_at,
           u.user_name, u.email,
           a.ville, a.quartier,
           COUNT(oi.id) as nb_articles
    FROM orders o
    JOIN utilisateurs u ON o.user_id = u.id
    LEFT JOIN adresses a ON o.adresse_id = a.id
    LEFT JOIN order_items oi ON o.id = oi.order_id
    $where
    GROUP BY o.id
    ORDER BY o.created_at DESC
");
while ($row = mysqli_fetch_assoc($result)) $commandes[] = $row;

// ── Stats rapides ─────────────────────────────────
$stats = ['tous'=>0,'en_attente'=>0,'en_cours'=>0,'livree'=>0,'annulee'=>0];
$r = mysqli_query($conn, "SELECT status, COUNT(*) as t FROM orders GROUP BY status");
while ($row = mysqli_fetch_assoc($r)) {
    $stats[$row['status']] = $row['t'];
    $stats['tous'] += $row['t'];
}

// ── Messages non lus pour badge ───────────────────
$r = mysqli_query($conn, "SELECT COUNT(*) as t FROM messages WHERE lu=0");
$messages_non_lus = mysqli_fetch_assoc($r)['t'];

$statusLabels = ['en_attente'=>'En attente','en_cours'=>'En cours','livree'=>'Livrée','annulee'=>'Annulée'];
$statusBg     = ['en_attente'=>'#fff2d8','en_cours'=>'#e8f2ff','livree'=>'#e7f8ed','annulee'=>'#ffe6e6'];
$statusColor  = ['en_attente'=>'#b97800','en_cours'=>'#1b63c9','livree'=>'#14833b','annulee'=>'#bb2d2d'];
$methodeLabel = ['mobile_money'=>'📱 Mobile Money','carte'=>'💳 Carte','espece'=>'💵 Espèce'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<title>Commandes — Admin ElectroShop</title>
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Poppins',sans-serif;background:#f8f9fa;color:#222;display:flex;min-height:100vh;font-size:14px}

/* ── SIDEBAR ── */
.sidebar{width:240px;background:#111;color:#fff;position:fixed;top:0;left:0;height:100vh;display:flex;flex-direction:column;padding:0 0 24px;z-index:100;overflow-y:auto}
.sidebar-logo{padding:24px 20px;border-bottom:1px solid rgba(255,255,255,.08);font-size:20px;font-weight:800;text-transform:uppercase;letter-spacing:2px}
.sidebar-logo span{color:#ff4242}
.nav-section{padding:20px 12px 8px}
.nav-label{font-size:10px;font-weight:600;text-transform:uppercase;letter-spacing:1.5px;color:#555;padding:0 10px 8px}
.nav-item{display:flex;align-items:center;gap:10px;padding:10px 12px;border-radius:8px;color:#888;text-decoration:none;font-size:13px;font-weight:500;transition:all .2s;margin-bottom:2px}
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
.content{padding:28px 32px}

/* ── STATS FILTRES ── */
.filtre-stats{display:flex;gap:12px;margin-bottom:24px;flex-wrap:wrap}
.filtre-btn{display:flex;align-items:center;gap:8px;padding:10px 18px;border-radius:50px;font-family:'Poppins',sans-serif;font-size:13px;font-weight:600;cursor:pointer;text-decoration:none;border:2px solid #eee;background:#fff;color:#777;transition:all .2s}
.filtre-btn:hover{border-color:#ff4242;color:#ff4242}
.filtre-btn.active{background:#ff4242;color:#fff;border-color:#ff4242}
.filtre-btn .count{background:rgba(255,255,255,.3);padding:1px 7px;border-radius:20px;font-size:11px}
.filtre-btn:not(.active) .count{background:#f0f0f0;color:#aaa}

/* ── TABLE CARD ── */
.table-card{background:#fff;border-radius:16px;border:1px solid #f0f0f0;box-shadow:0 2px 12px rgba(0,0,0,.05);overflow:visible}
.table-card table{width:100%;border-collapse:collapse;overflow:visible}
.table-card th{text-align:left;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:1px;color:#aaa;padding:14px 18px;background:#fafafa;border-bottom:1px solid #f0f0f0}
.table-card td{padding:14px 18px;border-bottom:1px solid #f5f5f5;font-size:13px;vertical-align:middle}
.table-card tr:last-child td{border-bottom:none}
.table-card tr:hover td{background:#fafafa}

.cmd-ref{font-family:monospace;font-weight:700;color:#ff4242;font-size:13px}
.client-name{font-weight:600;color:#222}
.client-email{font-size:11px;color:#aaa;margin-top:2px}
.status-badge{display:inline-flex;align-items:center;gap:5px;padding:5px 12px;border-radius:20px;font-size:11px;font-weight:700}
.status-badge::before{content:'';width:6px;height:6px;border-radius:50%;background:currentColor}

/* ── MENU CHANGEMENT STATUT ── */
.statut-menu{position:relative;display:inline-block}
.statut-trigger{display:inline-flex;align-items:center;gap:6px;padding:6px 12px;border-radius:8px;border:1px solid #eee;background:#fff;font-size:12px;font-weight:600;cursor:pointer;font-family:'Poppins',sans-serif;transition:all .2s}
.statut-trigger:hover{border-color:#ff4242;color:#ff4242}
.statut-dropdown{display:none;position:absolute;right:0;top:110%;background:#fff;border:1px solid #eee;border-radius:10px;box-shadow:0 8px 24px rgba(0,0,0,.12);z-index:10;min-width:160px;overflow:hidden}
.statut-menu:hover .statut-dropdown{display:block}
tbody tr:nth-last-child(-n+4) .statut-dropdown{top:auto;bottom:110%}
.statut-option{display:block;padding:10px 16px;font-size:12px;font-weight:600;text-decoration:none;transition:background .15s}
.statut-option:hover{background:#f8f9fa}
button.statut-option{width:100%;text-align:left;background:none;border:0;font-family:inherit;cursor:pointer}

/* ── ACTIONS ── */
.action-btn{display:inline-flex;align-items:center;gap:5px;padding:6px 12px;border-radius:8px;font-size:11px;font-weight:600;text-decoration:none;transition:all .2s}
.btn-voir{background:#f0f0f0;color:#555}
.btn-voir:hover{background:#ff4242;color:#fff}
.btn-facture{background:#fff0f0;color:#ff4242;border:1px solid rgba(255,66,66,.2)}
.btn-facture:hover{background:#ff4242;color:#fff}

/* ── EMPTY ── */
.empty{text-align:center;padding:70px 20px;color:#ccc}
.empty i{font-size:3rem;margin-bottom:14px;display:block}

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
        <a href="commandes.php" class="nav-item active">
            <span class="nav-icon"><i class="fa-solid fa-box"></i></span> Commandes
            <?php if ($stats['en_attente'] > 0): ?><span class="nav-badge"><?= $stats['en_attente'] ?></span><?php endif; ?>
        </a>
        <a href="messages.php" class="nav-item">
            <span class="nav-icon"><i class="fa-solid fa-envelope"></i></span> Messages
            <?php if ($messages_non_lus > 0): ?><span class="nav-badge"><?= $messages_non_lus ?></span><?php endif; ?>
        </a>
        <a href="paiements.php" class="nav-item"><span class="nav-icon"><i class="fa-solid fa-credit-card"></i></span> Paiements</a>
    </div>
    <div class="nav-section">
        <div class="nav-label">Catalogue</div>
        <a href="produits.php" class="nav-item"><span class="nav-icon"><i class="fa-solid fa-tv"></i></span> Produits</a>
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
            <div class="admin-avatar"><?= strtoupper(substr($_SESSION['user_name'],0,1)) ?></div>
            <div>
                <div style="font-size:13px;font-weight:600;color:#fff"><?= htmlspecialchars($_SESSION['user_name']) ?></div>
                <div style="font-size:11px;color:#555">Administrateur</div>
            </div>
            <a href="../php/logout.php" style="margin-left:auto;color:#555;font-size:14px;text-decoration:none" title="Déconnexion"><i class="fa-solid fa-right-from-bracket"></i></a>
        </div>
    </div>
</aside>

<!-- ══ MAIN ══ -->
<main class="main">
    <div class="topbar">
        <h1>Gestion des <span>commandes</span></h1>
        <span style="font-size:13px;color:#aaa"><?= $stats['tous'] ?> commande<?= $stats['tous'] > 1 ? 's' : '' ?> au total</span>
    </div>

    <div class="content">

        <!-- ── FILTRES ── -->
        <div class="filtre-stats">
            <a href="?filtre=tous" class="filtre-btn <?= $filtre==='tous'?'active':'' ?>">
                <i class="fa-solid fa-list"></i> Toutes
                <span class="count"><?= $stats['tous'] ?></span>
            </a>
            <a href="?filtre=en_attente" class="filtre-btn <?= $filtre==='en_attente'?'active':'' ?>" style="<?= $filtre==='en_attente'?'':'border-color:#fff2d8;color:#b97800' ?>">
                <i class="fa-solid fa-clock"></i> En attente
                <span class="count" style="<?= $filtre!=='en_attente'?'background:#fff2d8;color:#b97800':'' ?>"><?= $stats['en_attente'] ?></span>
            </a>
            <a href="?filtre=en_cours" class="filtre-btn <?= $filtre==='en_cours'?'active':'' ?>" style="<?= $filtre==='en_cours'?'':'border-color:#e8f2ff;color:#1b63c9' ?>">
                <i class="fa-solid fa-truck"></i> En cours
                <span class="count" style="<?= $filtre!=='en_cours'?'background:#e8f2ff;color:#1b63c9':'' ?>"><?= $stats['en_cours'] ?></span>
            </a>
            <a href="?filtre=livree" class="filtre-btn <?= $filtre==='livree'?'active':'' ?>" style="<?= $filtre==='livree'?'':'border-color:#e7f8ed;color:#14833b' ?>">
                <i class="fa-solid fa-check"></i> Livrées
                <span class="count" style="<?= $filtre!=='livree'?'background:#e7f8ed;color:#14833b':'' ?>"><?= $stats['livree'] ?></span>
            </a>
            <a href="?filtre=annulee" class="filtre-btn <?= $filtre==='annulee'?'active':'' ?>" style="<?= $filtre==='annulee'?'':'border-color:#ffe6e6;color:#bb2d2d' ?>">
                <i class="fa-solid fa-xmark"></i> Annulées
                <span class="count" style="<?= $filtre!=='annulee'?'background:#ffe6e6;color:#bb2d2d':'' ?>"><?= $stats['annulee'] ?></span>
            </a>
        </div>

        <!-- ── TABLEAU ── -->
        <div class="table-card">
            <?php if (empty($commandes)): ?>
                <div class="empty">
                    <i class="fa-solid fa-box-open"></i>
                    <p>Aucune commande <?= $filtre !== 'tous' ? 'avec ce statut' : '' ?></p>
                </div>
            <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Référence</th>
                        <th>Client</th>
                        <th>Articles</th>
                        <th>Total</th>
                        <th>Paiement</th>
                        <th>Livraison</th>
                        <th>Date</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($commandes as $cmd): ?>
                    <tr>
                        <td><span class="cmd-ref">#<?= str_pad($cmd['id'],4,'0',STR_PAD_LEFT) ?></span></td>
                        <td>
                            <div class="client-name"><?= htmlspecialchars($cmd['user_name']) ?></div>
                            <div class="client-email"><?= htmlspecialchars($cmd['email']) ?></div>
                        </td>
                        <td style="text-align:center">
                            <span style="background:#f0f0f0;padding:3px 10px;border-radius:20px;font-size:12px;font-weight:700">
                                <?= $cmd['nb_articles'] ?>
                            </span>
                        </td>
                        <td style="font-weight:700"><?= number_format($cmd['total'],0,',',' ') ?> F</td>
                        <td style="font-size:12px"><?= $methodeLabel[$cmd['methode_paiement']] ?? '—' ?></td>
                        <td style="font-size:12px;color:#aaa">
                            <?php if ($cmd['ville']): ?>
                                <i class="fa-solid fa-location-dot" style="color:#ff4242"></i>
                                <?= htmlspecialchars($cmd['quartier']) ?>, <?= htmlspecialchars($cmd['ville']) ?>
                            <?php else: ?>—<?php endif; ?>
                        </td>
                        <td style="font-size:12px;color:#aaa;white-space:nowrap">
                            <?= date('d/m/Y', strtotime($cmd['created_at'])) ?><br>
                            <span style="font-size:11px"><?= date('H:i', strtotime($cmd['created_at'])) ?></span>
                        </td>
                        <td>
                            <!-- Menu changement de statut -->
                            <div class="statut-menu">
                                <button class="statut-trigger">
                                    <span class="status-badge" style="background:<?= $statusBg[$cmd['status']] ?>;color:<?= $statusColor[$cmd['status']] ?>">
                                        <?= $statusLabels[$cmd['status']] ?>
                                    </span>
                                    <i class="fa-solid fa-chevron-down" style="font-size:10px;color:#aaa"></i>
                                </button>
                                <div class="statut-dropdown">
                                    <form method="post" action="commandes.php">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= (int)$cmd['id'] ?>">
                                        <input type="hidden" name="filtre" value="<?= e($filtre) ?>">
                                        <button type="submit" name="statut" value="en_attente" class="statut-option" style="color:#b97800">
                                            ⏳ En attente
                                        </button>
                                        <button type="submit" name="statut" value="en_cours" class="statut-option" style="color:#1b63c9">
                                            🚚 En cours
                                        </button>
                                        <button type="submit" name="statut" value="livree" class="statut-option" style="color:#14833b">
                                            ✅ Livrée
                                        </button>
                                        <button type="submit" name="statut" value="annulee" class="statut-option" style="color:#bb2d2d"
                                                onclick="return confirm('Annuler cette commande ?')">
                                            ❌ Annulée
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div style="display:flex;gap:6px">
                                <a href="../pages/facture.php?id=<?= $cmd['id'] ?>" class="action-btn btn-facture" target="_blank" title="Voir la facture">
                                    <i class="fa-solid fa-file-invoice"></i> Facture
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>

    </div>
</main>

</body>
</html>
