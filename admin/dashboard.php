<?php
require_once __DIR__ . '/../includes/session.php';
require_once '../includes/db.php';

// Protection admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../pages/connection.php');
    exit();
}

$adminName = $_SESSION['user_name'];

// ── STATISTIQUES ──────────────────────────────────
$r = mysqli_query($conn, "SELECT COUNT(*) as t FROM orders");
$total_commandes = mysqli_fetch_assoc($r)['t'];

$r = mysqli_query($conn, "SELECT COUNT(*) as t FROM orders WHERE status='en_attente'");
$commandes_attente = mysqli_fetch_assoc($r)['t'];

// Revenus du mois : seules les commandes livrées sont comptées (argent réellement encaissé)
$r = mysqli_query($conn, "SELECT COALESCE(SUM(total),0) as t FROM orders WHERE status='livree' AND MONTH(created_at)=MONTH(NOW()) AND YEAR(created_at)=YEAR(NOW())");
$revenus_mois = mysqli_fetch_assoc($r)['t'];

$r = mysqli_query($conn, "SELECT COUNT(*) as t FROM utilisateurs WHERE role_id=2");
$total_clients = mysqli_fetch_assoc($r)['t'];

$r = mysqli_query($conn, "SELECT COUNT(*) as t FROM produits WHERE actif=1");
$total_produits = mysqli_fetch_assoc($r)['t'];

$r = mysqli_query($conn, "SELECT COUNT(*) as t FROM produits WHERE stock<=3 AND actif=1");
$stock_faible = mysqli_fetch_assoc($r)['t'];

$r = mysqli_query($conn, "SELECT COUNT(*) as t FROM messages WHERE lu=0");
$messages_non_lus = mysqli_fetch_assoc($r)['t'];

$r = mysqli_query($conn, "SELECT COUNT(*) as t FROM messages");
$messages_total = mysqli_fetch_assoc($r)['t'];

// ── COMMANDES RÉCENTES ────────────────────────────
$commandes_recentes = [];
$r = mysqli_query($conn, "
    SELECT o.id, o.total, o.status, o.methode_paiement, o.created_at, u.user_name
    FROM orders o
    JOIN utilisateurs u ON o.user_id = u.id
    ORDER BY o.created_at DESC LIMIT 5
");
while ($row = mysqli_fetch_assoc($r)) $commandes_recentes[] = $row;

// ── PRODUITS STOCK FAIBLE ─────────────────────────
$produits_stock = [];
$r = mysqli_query($conn, "SELECT id, nom, marque, stock, prix FROM produits WHERE stock<=5 AND actif=1 ORDER BY stock ASC LIMIT 5");
while ($row = mysqli_fetch_assoc($r)) $produits_stock[] = $row;

// ── MESSAGES RÉCENTS ──────────────────────────────
$messages_recents = [];
$r = mysqli_query($conn, "SELECT * FROM messages ORDER BY created_at DESC LIMIT 5");
while ($row = mysqli_fetch_assoc($r)) $messages_recents[] = $row;

// ── DATES EN FRANÇAIS ─────────────────────────────
$joursFr   = ['Dimanche','Lundi','Mardi','Mercredi','Jeudi','Vendredi','Samedi'];
$moisFr    = [1=>'janvier','février','mars','avril','mai','juin','juillet','août','septembre','octobre','novembre','décembre'];
$moisCourts= [1=>'Jan','Fév','Mar','Avr','Mai','Juin','Juil','Août','Sep','Oct','Nov','Déc'];
$dateFr    = $joursFr[(int)date('w')] . ' ' . date('d') . ' ' . $moisFr[(int)date('n')] . ' ' . date('Y');

// ── REVENUS 6 MOIS ────────────────────────────────
$revenus_chart = [];
for ($i = 5; $i >= 0; $i--) {
    $r = mysqli_query($conn, "
        SELECT COALESCE(SUM(total),0) as total,
               MONTH(DATE_SUB(NOW(), INTERVAL $i MONTH)) as mois_num
        FROM orders
        WHERE MONTH(created_at)=MONTH(DATE_SUB(NOW(), INTERVAL $i MONTH))
          AND YEAR(created_at)=YEAR(DATE_SUB(NOW(), INTERVAL $i MONTH))
          AND status='livree'
    ");
    $row = mysqli_fetch_assoc($r);
    $row['mois'] = $moisCourts[(int)$row['mois_num']];
    $revenus_chart[] = $row;
}

$statusLabels = ['en_attente'=>'En attente','en_cours'=>'En cours','livree'=>'Livrée','annulee'=>'Annulée'];
$statusBg     = ['en_attente'=>'#fff2d8','en_cours'=>'#e8f2ff','livree'=>'#e7f8ed','annulee'=>'#ffe6e6'];
$statusColor  = ['en_attente'=>'#b97800','en_cours'=>'#1b63c9','livree'=>'#14833b','annulee'=>'#bb2d2d'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<title>Dashboard — Admin ElectroShop</title>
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
.admin-name{font-size:13px;font-weight:600;color:#fff}
.admin-role{font-size:11px;color:#555}

/* ── MAIN ── */
.main{margin-left:240px;flex:1;display:flex;flex-direction:column}
.topbar{height:70px;background:#fff;border-bottom:1px solid #eee;display:flex;align-items:center;padding:0 32px;justify-content:space-between;position:sticky;top:0;z-index:50;box-shadow:0 2px 8px rgba(0,0,0,.05)}
.topbar-left h1{font-size:18px;font-weight:800}
.topbar-left h1 span{color:#ff4242}
.topbar-left p{font-size:12px;color:#aaa;margin-top:2px}
.topbar-right{display:flex;align-items:center;gap:12px}
.btn{display:inline-flex;align-items:center;gap:8px;padding:9px 20px;border-radius:50px;font-family:'Poppins',sans-serif;font-size:13px;font-weight:600;cursor:pointer;border:none;text-decoration:none;transition:all .2s}
.btn-primary{background:#ff4242;color:#fff}
.btn-primary:hover{background:#cc2222;transform:translateY(-1px)}
.btn-ghost{background:#f0f0f0;color:#555}
.btn-ghost:hover{background:#e0e0e0}

/* ── CONTENT ── */
.content{padding:28px 32px;display:flex;flex-direction:column;gap:24px}

/* ── STATS GRID ── */
.stats-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:16px}
.stat-card{background:#fff;border-radius:14px;padding:22px;border:1px solid #f0f0f0;box-shadow:0 2px 10px rgba(0,0,0,.04);transition:all .2s;position:relative;overflow:hidden}
.stat-card:hover{transform:translateY(-3px);box-shadow:0 8px 24px rgba(0,0,0,.08)}
.stat-card::before{content:'';position:absolute;top:0;left:0;right:0;height:3px}
.stat-red::before{background:#ff4242}
.stat-blue::before{background:#1b63c9}
.stat-green::before{background:#14833b}
.stat-orange::before{background:#f39c12}
.stat-top{display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:14px}
.stat-icon{width:44px;height:44px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:20px}
.stat-red .stat-icon{background:#fff0f0;color:#ff4242}
.stat-blue .stat-icon{background:#e8f2ff;color:#1b63c9}
.stat-green .stat-icon{background:#e7f8ed;color:#14833b}
.stat-orange .stat-icon{background:#fff8e6;color:#f39c12}
.stat-value{font-size:28px;font-weight:800;line-height:1;margin-bottom:4px}
.stat-label{font-size:12px;color:#aaa;font-weight:500}
.stat-sub{font-size:11px;margin-top:12px;padding-top:10px;border-top:1px solid #f5f5f5;color:#aaa}
.stat-sub .highlight{font-weight:700}
.stat-red .highlight{color:#ff4242}
.stat-blue .highlight{color:#1b63c9}
.stat-green .highlight{color:#14833b}
.stat-orange .highlight{color:#f39c12}

/* ── LAYOUT 2 COLS ── */
.two-col{display:grid;grid-template-columns:1fr 1fr;gap:20px}
.three-col{display:grid;grid-template-columns:1fr 1fr 1fr;gap:20px}

/* ── CARD ── */
.card{background:#fff;border-radius:14px;border:1px solid #f0f0f0;box-shadow:0 2px 10px rgba(0,0,0,.04);overflow:hidden}
.card-head{padding:18px 22px;border-bottom:1px solid #f5f5f5;display:flex;align-items:center;justify-content:space-between}
.card-head h2{font-size:14px;font-weight:700;display:flex;align-items:center;gap:8px}
.card-head h2 i{color:#ff4242}
.card-link{font-size:12px;color:#ff4242;text-decoration:none;font-weight:600}
.card-link:hover{text-decoration:underline}
.card-body{padding:18px 22px}

/* ── TABLE ── */
table{width:100%;border-collapse:collapse}
th{text-align:left;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:1px;color:#aaa;padding:0 14px 12px}
td{padding:12px 14px;border-top:1px solid #f5f5f5;font-size:13px;vertical-align:middle}
tr:hover td{background:#fafafa}
.cmd-ref{font-family:monospace;font-weight:700;color:#ff4242;font-size:12px}
.status-badge{display:inline-flex;align-items:center;padding:4px 10px;border-radius:20px;font-size:11px;font-weight:700}
.order-actions{display:flex;justify-content:center}
.icon-btn{width:34px;height:34px;display:inline-flex;align-items:center;justify-content:center;border-radius:10px;text-decoration:none;border:1px solid #eee;background:#fff;color:#666;transition:all .2s}
.icon-btn:hover{transform:translateY(-1px)}
.icon-btn-invoice{background:#fff0f0;color:#ff4242;border-color:rgba(255,66,66,.2)}
.icon-btn-invoice:hover{background:#ff4242;color:#fff;border-color:#ff4242}

/* ── CHART BARRES ── */
.chart-bars{display:flex;align-items:flex-end;gap:8px;height:120px;padding:0 4px}
.bar-col{flex:1;display:flex;flex-direction:column;align-items:center;gap:5px}
.bar{width:100%;background:#ff4242;border-radius:5px 5px 0 0;transition:opacity .2s;cursor:pointer;min-height:4px}
.bar:hover{opacity:.75}
.bar-label{font-size:10px;color:#aaa}
.bar-val{font-size:9px;color:#aaa;font-weight:600}

/* ── STOCK ITEMS ── */
.stock-item{display:flex;align-items:center;gap:12px;padding:10px 0;border-bottom:1px solid #f5f5f5}
.stock-item:last-child{border-bottom:none;padding-bottom:0}
.stock-info{flex:1;min-width:0}
.stock-name{font-weight:600;font-size:13px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.stock-marque{font-size:11px;color:#aaa;margin-top:2px}
.stock-qty{font-size:20px;font-weight:800;flex-shrink:0}
.stock-qty.critical{color:#ff4242}
.stock-qty.warn{color:#f39c12}

/* ── MESSAGES ── */
.msg-item{display:flex;gap:12px;padding:12px 0;border-bottom:1px solid #f5f5f5;cursor:pointer;transition:background .15s}
.msg-item:last-child{border-bottom:none;padding-bottom:0}
.msg-item:hover{background:#fafafa;margin:0 -22px;padding:12px 22px}
.msg-avatar{width:38px;height:38px;border-radius:50%;background:#f0f0f0;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:14px;color:#555;flex-shrink:0}
.msg-item.non-lu .msg-avatar{background:#fff0f0;color:#ff4242}
.msg-info{flex:1;min-width:0}
.msg-nom{font-size:13px;font-weight:600;display:flex;align-items:center;gap:6px}
.msg-dot{width:7px;height:7px;border-radius:50%;background:#ff4242;flex-shrink:0}
.msg-sujet{font-size:12px;color:#555;margin-top:2px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.msg-apercu{font-size:11px;color:#aaa;margin-top:2px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.msg-date{font-size:10px;color:#ccc;flex-shrink:0;margin-top:3px}

/* ── RESPONSIVE ── */
@media(max-width:1200px){.stats-grid{grid-template-columns:repeat(2,1fr)}}
@media(max-width:900px){.two-col{grid-template-columns:1fr}.three-col{grid-template-columns:1fr}}
@media(max-width:768px){.sidebar{display:none}.main{margin-left:0}.stats-grid{grid-template-columns:1fr 1fr}}
</style>
</head>
<body>

<!-- ══ SIDEBAR ══ -->
<aside class="sidebar">
    <div class="sidebar-logo">Electro<span>Shop</span></div>

    <div class="nav-section">
        <div class="nav-label">Principal</div>
        <a href="dashboard.php" class="nav-item active"><span class="nav-icon"><i class="fa-solid fa-chart-line"></i></span> Dashboard</a>
        <a href="commandes.php" class="nav-item">
            <span class="nav-icon"><i class="fa-solid fa-box"></i></span> Commandes
            <?php if ($commandes_attente > 0): ?><span class="nav-badge"><?= $commandes_attente ?></span><?php endif; ?>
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
            <div class="admin-avatar"><?= strtoupper(substr($adminName, 0, 1)) ?></div>
            <div>
                <div class="admin-name"><?= htmlspecialchars($adminName) ?></div>
                <div class="admin-role">Administrateur</div>
            </div>
            <a href="../php/logout.php" style="margin-left:auto;color:#555;font-size:14px;text-decoration:none" title="Déconnexion">
                <i class="fa-solid fa-right-from-bracket"></i>
            </a>
        </div>
    </div>
</aside>

<!-- ══ MAIN ══ -->
<main class="main">

    <!-- TOPBAR -->
    <div class="topbar">
        <div class="topbar-left">
            <h1>Dashboard <span>Admin</span></h1>
            <p><?= $dateFr ?></p>
        </div>
        <div class="topbar-right">
            <a href="messages.php" class="btn btn-ghost">
                <i class="fa-solid fa-envelope"></i>
                Messages
                <?php if ($messages_non_lus > 0): ?>
                    <span style="background:#ff4242;color:#fff;border-radius:50%;width:18px;height:18px;display:flex;align-items:center;justify-content:center;font-size:10px"><?= $messages_non_lus ?></span>
                <?php endif; ?>
            </a>
            <a href="ajouter_produit.php" class="btn btn-primary">
                <i class="fa-solid fa-plus"></i> Nouveau produit
            </a>
        </div>
    </div>

    <!-- CONTENT -->
    <div class="content">

        <!-- ── STATS ── -->
        <div class="stats-grid">
            <div class="stat-card stat-red">
                <div class="stat-top">
                    <div>
                        <div class="stat-value"><?= $total_commandes ?></div>
                        <div class="stat-label">Commandes totales</div>
                    </div>
                    <div class="stat-icon"><i class="fa-solid fa-box"></i></div>
                </div>
                <div class="stat-sub">
                    <span class="highlight"><?= $commandes_attente ?></span> en attente de traitement
                </div>
            </div>

            <div class="stat-card stat-blue">
                <div class="stat-top">
                    <div>
                        <div class="stat-value"><?= number_format($revenus_mois/1000, 0, ',', ' ') ?>K</div>
                        <div class="stat-label">Revenus ce mois (FCFA)</div>
                    </div>
                    <div class="stat-icon"><i class="fa-solid fa-coins"></i></div>
                </div>
                <div class="stat-sub">Commandes livrées uniquement</div>
            </div>

            <div class="stat-card stat-green">
                <div class="stat-top">
                    <div>
                        <div class="stat-value"><?= $total_clients ?></div>
                        <div class="stat-label">Clients inscrits</div>
                    </div>
                    <div class="stat-icon"><i class="fa-solid fa-users"></i></div>
                </div>
                <div class="stat-sub">Total des comptes clients</div>
            </div>

            <div class="stat-card stat-orange">
                <div class="stat-top">
                    <div>
                        <div class="stat-value"><?= $total_produits ?></div>
                        <div class="stat-label">Produits actifs</div>
                    </div>
                    <div class="stat-icon"><i class="fa-solid fa-tv"></i></div>
                </div>
                <div class="stat-sub">
                    <span class="highlight"><?= $stock_faible ?></span> produit(s) stock faible
                </div>
            </div>
        </div>

        <!-- ── LIGNE 2 : COMMANDES + MESSAGES ── -->
        <div class="two-col">

            <!-- Commandes récentes -->
            <div class="card">
                <div class="card-head">
                    <h2><i class="fa-solid fa-box"></i> Commandes récentes</h2>
                    <a href="commandes.php" class="card-link">Voir toutes →</a>
                </div>
                <div style="overflow-x:auto">
                    <?php if (empty($commandes_recentes)): ?>
                        <div style="text-align:center;padding:40px;color:#ccc">
                            <i class="fa-solid fa-box-open" style="font-size:2rem;margin-bottom:10px;display:block"></i>
                            Aucune commande
                        </div>
                    <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Réf.</th>
                                <th>Client</th>
                                <th>Total</th>
                                <th>Statut</th>
                                <th>Facture</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($commandes_recentes as $cmd): ?>
                            <tr>
                                <td><span class="cmd-ref">#<?= str_pad($cmd['id'],4,'0',STR_PAD_LEFT) ?></span></td>
                                <td><?= htmlspecialchars($cmd['user_name']) ?></td>
                                <td style="font-weight:700"><?= number_format($cmd['total'],0,',',' ') ?> F</td>
                                <td>
                                    <span class="status-badge" style="background:<?= $statusBg[$cmd['status']] ?? '#eee' ?>;color:<?= $statusColor[$cmd['status']] ?? '#aaa' ?>">
                                        <?= $statusLabels[$cmd['status']] ?? $cmd['status'] ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="order-actions">
                                        <a href="../pages/facture.php?id=<?= $cmd['id'] ?>" class="icon-btn icon-btn-invoice" target="_blank" title="Voir la facture du client">
                                            <i class="fa-solid fa-file-invoice"></i>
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

            <!-- Messages récents -->
            <div class="card">
                <div class="card-head">
                    <h2>
                        <i class="fa-solid fa-envelope"></i> Messages clients
                        <?php if ($messages_non_lus > 0): ?>
                            <span style="background:#ff4242;color:#fff;border-radius:20px;font-size:10px;padding:2px 8px;font-weight:700"><?= $messages_non_lus ?> nouveau<?= $messages_non_lus > 1 ? 'x' : '' ?></span>
                        <?php endif; ?>
                    </h2>
                    <a href="messages.php" class="card-link">Voir tous →</a>
                </div>
                <div class="card-body">
                    <?php if (empty($messages_recents)): ?>
                        <div style="text-align:center;padding:30px;color:#ccc">
                            <i class="fa-regular fa-envelope" style="font-size:2rem;margin-bottom:10px;display:block"></i>
                            Aucun message
                        </div>
                    <?php else: ?>
                        <?php foreach ($messages_recents as $msg): ?>
                        <a href="messages.php" style="text-decoration:none;color:inherit">
                        <div class="msg-item <?= !$msg['lu'] ? 'non-lu' : '' ?>">
                            <div class="msg-avatar">
                                <?= strtoupper(substr($msg['nom'], 0, 1)) ?>
                            </div>
                            <div class="msg-info">
                                <div class="msg-nom">
                                    <?= htmlspecialchars($msg['nom']) ?>
                                    <?php if (!$msg['lu']): ?><span class="msg-dot"></span><?php endif; ?>
                                </div>
                                <div class="msg-sujet"><?= htmlspecialchars($msg['sujet']) ?></div>
                                <div class="msg-apercu"><?= htmlspecialchars(substr($msg['message'], 0, 60)) ?>...</div>
                            </div>
                            <div class="msg-date"><?= date('d/m', strtotime($msg['created_at'])) ?></div>
                        </div>
                        </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- ── LIGNE 3 : GRAPHIQUE + STOCK ── -->
        <div class="two-col">

            <!-- Graphique revenus -->
            <div class="card">
                <div class="card-head">
                    <h2><i class="fa-solid fa-chart-bar"></i> Revenus — 6 derniers mois</h2>
                </div>
                <div class="card-body">
                    <?php
                    $maxRev = max(array_column($revenus_chart, 'total'));
                    $maxRev = $maxRev > 0 ? $maxRev : 1;
                    ?>
                    <div class="chart-bars">
                        <?php foreach ($revenus_chart as $item): ?>
                        <?php $pct = round(($item['total'] / $maxRev) * 100); ?>
                        <div class="bar-col">
                            <div class="bar-val"><?= $item['total'] > 0 ? number_format($item['total']/1000,0).'K' : '0' ?></div>
                            <div class="bar" style="height:<?= $pct ?>%;opacity:<?= $pct < 30 ? '.4' : '1' ?>"></div>
                            <div class="bar-label"><?= $item['mois'] ?></div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Stock faible -->
            <div class="card">
                <div class="card-head">
                    <h2><i class="fa-solid fa-triangle-exclamation"></i> Stock faible</h2>
                    <a href="produits.php" class="card-link">Gérer →</a>
                </div>
                <div class="card-body">
                    <?php if (empty($produits_stock)): ?>
                        <div style="text-align:center;padding:30px;color:#ccc">
                            <i class="fa-solid fa-check-circle" style="font-size:2rem;color:#2ecc71;margin-bottom:10px;display:block"></i>
                            Tous les stocks sont OK !
                        </div>
                    <?php else: ?>
                        <?php foreach ($produits_stock as $p): ?>
                        <div class="stock-item">
                            <div class="stock-info">
                                <div class="stock-name"><?= htmlspecialchars($p['nom']) ?></div>
                                <div class="stock-marque"><?= htmlspecialchars($p['marque']) ?> · <?= number_format($p['prix'],0,',',' ') ?> F</div>
                            </div>
                            <div class="stock-qty <?= $p['stock'] <= 1 ? 'critical' : 'warn' ?>">
                                <?= $p['stock'] ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </div><!-- /content -->
</main>

</body>
</html>
