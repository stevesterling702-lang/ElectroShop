<?php
require_once __DIR__ . '/../includes/session.php';
require_once '../includes/db.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: ../pages/connection.php');
    exit();
}

$adminName = $_SESSION['user_name'] ?? 'Admin';

// ── Messages non lus ──────────────────────────────
$r = mysqli_query($conn, "SELECT COUNT(*) AS t FROM messages WHERE lu = 0");
$messagesNonLus = (int)mysqli_fetch_assoc($r)['t'];

// ── Commandes en attente ──────────────────────────
$r = mysqli_query($conn, "SELECT COUNT(*) AS t FROM orders WHERE status = 'en_attente'");
$commandesAttente = (int)mysqli_fetch_assoc($r)['t'];

// ── Action : mettre à jour référence paiement ─────
csrf_require();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $orderId   = (int)($_POST['order_id'] ?? 0);
    $idPaie    = trim($_POST['id_paiement'] ?? '');
    $newStatus = (string)($_POST['status'] ?? '');
    $statuts   = ['en_attente', 'en_cours', 'livree', 'annulee'];

    if ($orderId > 0 && in_array($newStatus, $statuts, true)) {
        db_execute($conn,
            "UPDATE orders SET status = ?, id_paiement = ? WHERE id = ?",
            'ssi', [$newStatus, $idPaie, $orderId]
        );
    }
    header('Location: paiements.php');
    exit();
}

// ── Stats ─────────────────────────────────────────
$r = mysqli_query($conn, "
    SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN methode_paiement = 'mobile_money' THEN 1 ELSE 0 END) AS mobile_money,
        SUM(CASE WHEN methode_paiement = 'carte'        THEN 1 ELSE 0 END) AS carte,
        SUM(CASE WHEN methode_paiement = 'espece'       THEN 1 ELSE 0 END) AS espece,
        COALESCE(SUM(CASE WHEN status != 'annulee' THEN total ELSE 0 END), 0) AS revenus
    FROM orders
");
$stats = mysqli_fetch_assoc($r);

// ── Liste paiements ───────────────────────────────
$paiements = [];
$r = mysqli_query($conn, "
    SELECT o.id, o.total, o.methode_paiement, o.id_paiement, o.status, o.created_at,
           u.user_name, u.email
    FROM orders o
    JOIN utilisateurs u ON u.id = o.user_id
    ORDER BY o.created_at DESC
");
while ($row = mysqli_fetch_assoc($r)) $paiements[] = $row;

$methodLabels = [
    'mobile_money' => ['📱 Mobile Money', '#fff8e6', '#b97800'],
    'carte'        => ['💳 Carte',         '#e8f2ff', '#1b63c9'],
    'espece'       => ['💵 Espèces',       '#e7f8ed', '#14833b'],
];
$statusLabels = [
    'en_attente' => ['En attente', '#fff2d8', '#b97800'],
    'en_cours'   => ['En cours',   '#e8f2ff', '#1b63c9'],
    'livree'     => ['Livrée',     '#e7f8ed', '#14833b'],
    'annulee'    => ['Annulée',    '#ffe6e6', '#bb2d2d'],
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<title>Paiements — Admin ElectroShop</title>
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

/* ── BOUTONS ── */
.btn{display:inline-flex;align-items:center;gap:8px;padding:9px 20px;border-radius:50px;font-family:'Poppins',sans-serif;font-size:13px;font-weight:600;cursor:pointer;border:none;transition:all .2s}
.btn-ghost{background:#f0f0f0;color:#555}
.btn-ghost:hover{background:#e0e0e0}
.btn-sm{padding:6px 14px;font-size:12px;border-radius:8px}
.btn-primary{background:#ff4242;color:#fff}
.btn-primary:hover{background:#cc2222}

/* ── STATS ── */
.stats-grid{display:grid;grid-template-columns:repeat(5,1fr);gap:16px}
.stat-card{background:#fff;border-radius:14px;padding:20px 22px;border:1px solid #f0f0f0;box-shadow:0 2px 10px rgba(0,0,0,.04);display:flex;align-items:center;gap:14px}
.stat-icon{width:44px;height:44px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:20px;flex-shrink:0}
.si-red{background:#fff0f0;color:#ff4242}
.si-orange{background:#fff8e6;color:#b97800}
.si-blue{background:#e8f2ff;color:#1b63c9}
.si-green{background:#e7f8ed;color:#14833b}
.si-purple{background:#f3eeff;color:#7c3aed}
.stat-num{font-size:22px;font-weight:800;line-height:1}
.stat-lbl{font-size:11px;color:#aaa;margin-top:3px}

/* ── TABLE CARD ── */
.table-card{background:#fff;border-radius:16px;border:1px solid #f0f0f0;box-shadow:0 2px 12px rgba(0,0,0,.05);overflow:hidden}
.table-head{padding:18px 22px;border-bottom:1px solid #f5f5f5;display:flex;align-items:center;justify-content:space-between}
.table-head h2{font-size:15px;font-weight:700}
.table-head p{font-size:12px;color:#aaa;margin-top:3px}
table{width:100%;border-collapse:collapse}
th{text-align:left;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:1px;color:#aaa;padding:12px 16px;background:#fafafa;border-bottom:1px solid #f0f0f0}
td{padding:13px 16px;border-bottom:1px solid #f5f5f5;font-size:13px;vertical-align:middle}
tr:last-child td{border-bottom:none}
tr:hover td{background:#fafafa}
.cmd-ref{font-family:monospace;font-weight:700;color:#ff4242;font-size:13px}
.badge{display:inline-flex;align-items:center;padding:4px 10px;border-radius:20px;font-size:11px;font-weight:700}

/* ── MODAL ── */
.modal-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:1000;align-items:center;justify-content:center}
.modal-overlay.open{display:flex}
.modal{background:#fff;border-radius:18px;width:100%;max-width:460px;box-shadow:0 20px 60px rgba(0,0,0,.2);overflow:hidden;animation:slideUp .3s ease}
@keyframes slideUp{from{opacity:0;transform:translateY(20px)}to{opacity:1;transform:translateY(0)}}
.modal-head{padding:20px 24px;border-bottom:1px solid #f0f0f0;display:flex;align-items:center;justify-content:space-between}
.modal-head h3{font-size:16px;font-weight:800}
.modal-head h3 span{color:#ff4242}
.modal-close{background:none;border:none;font-size:20px;cursor:pointer;color:#aaa}
.modal-close:hover{color:#222}
.modal-body{padding:22px 24px;display:flex;flex-direction:column;gap:14px}
.modal-foot{padding:16px 24px;background:#fafafa;border-top:1px solid #f0f0f0;display:flex;gap:10px;justify-content:flex-end}
.form-group{display:flex;flex-direction:column;gap:5px}
.form-label{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:#777}
.form-control{padding:11px 14px;border-radius:10px;border:1.5px solid #eee;font-family:'Poppins',sans-serif;font-size:13px;color:#222;transition:border-color .2s;outline:none}
.form-control:focus{border-color:#ff4242;box-shadow:0 0 0 4px rgba(255,66,66,.08)}

/* ── EMPTY ── */
.empty{text-align:center;padding:70px 20px;color:#ccc}
.empty i{font-size:3rem;margin-bottom:14px;display:block}

@media(max-width:1200px){.stats-grid{grid-template-columns:repeat(3,1fr)}}
@media(max-width:768px){.sidebar{display:none}.main{margin-left:0}.stats-grid{grid-template-columns:1fr 1fr}}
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
        <a href="paiements.php" class="nav-item active">
            <span class="nav-icon"><i class="fa-solid fa-credit-card"></i></span> Paiements
        </a>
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
        <h1>Suivi des <span>paiements</span></h1>
        <a href="commandes.php" class="btn btn-ghost">
            <i class="fa-solid fa-box"></i> Voir les commandes
        </a>
    </div>

    <div class="content">

        <!-- ── STATS ── -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon si-red"><i class="fa-solid fa-receipt"></i></div>
                <div>
                    <div class="stat-num"><?= $stats['total'] ?></div>
                    <div class="stat-lbl">Total commandes</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon si-purple"><i class="fa-solid fa-coins"></i></div>
                <div>
                    <div class="stat-num"><?= number_format($stats['revenus']/1000, 0, ',', ' ') ?>K</div>
                    <div class="stat-lbl">Revenus (FCFA)</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon si-orange"><i class="fa-solid fa-mobile-screen"></i></div>
                <div>
                    <div class="stat-num"><?= $stats['mobile_money'] ?></div>
                    <div class="stat-lbl">Mobile Money</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon si-blue"><i class="fa-solid fa-credit-card"></i></div>
                <div>
                    <div class="stat-num"><?= $stats['carte'] ?></div>
                    <div class="stat-lbl">Carte bancaire</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon si-green"><i class="fa-solid fa-money-bill-wave"></i></div>
                <div>
                    <div class="stat-num"><?= $stats['espece'] ?></div>
                    <div class="stat-lbl">Espèces</div>
                </div>
            </div>
        </div>

        <!-- ── TABLE ── -->
        <div class="table-card">
            <div class="table-head">
                <div>
                    <h2>Historique des paiements</h2>
                    <p><?= count($paiements) ?> enregistrement(s) trouvé(s)</p>
                </div>
            </div>

            <?php if (empty($paiements)): ?>
                <div class="empty">
                    <i class="fa-solid fa-credit-card"></i>
                    <p>Aucun paiement enregistré pour le moment.</p>
                </div>
            <?php else: ?>
            <div style="overflow-x:auto">
            <table>
                <thead>
                    <tr>
                        <th>Réf.</th>
                        <th>Client</th>
                        <th>Méthode</th>
                        <th>Réf. paiement</th>
                        <th>Montant</th>
                        <th>Statut</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($paiements as $p):
                        [$mLabel, $mBg, $mColor] = $methodLabels[$p['methode_paiement']] ?? ['Inconnu','#f0f0f0','#aaa'];
                        [$sLabel, $sBg, $sColor] = $statusLabels[$p['status']] ?? ['Inconnu','#f0f0f0','#aaa'];
                    ?>
                    <tr>
                        <td><span class="cmd-ref">#<?= str_pad($p['id'], 4, '0', STR_PAD_LEFT) ?></span></td>
                        <td>
                            <div style="font-weight:600"><?= htmlspecialchars($p['user_name']) ?></div>
                            <div style="font-size:11px;color:#aaa"><?= htmlspecialchars($p['email']) ?></div>
                        </td>
                        <td>
                            <span class="badge" style="background:<?= $mBg ?>;color:<?= $mColor ?>">
                                <?= $mLabel ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($p['id_paiement']): ?>
                                <span style="font-family:monospace;font-size:12px;color:#555"><?= htmlspecialchars($p['id_paiement']) ?></span>
                            <?php else: ?>
                                <span style="color:#ccc;font-size:12px;font-style:italic">Non renseignée</span>
                            <?php endif; ?>
                        </td>
                        <td style="font-weight:700"><?= number_format((float)$p['total'], 0, ',', ' ') ?> F</td>
                        <td>
                            <span class="badge" style="background:<?= $sBg ?>;color:<?= $sColor ?>">
                                <?= $sLabel ?>
                            </span>
                        </td>
                        <td style="font-size:12px;color:#aaa;white-space:nowrap">
                            <?= date('d/m/Y', strtotime($p['created_at'])) ?><br>
                            <span style="font-size:11px"><?= date('H:i', strtotime($p['created_at'])) ?></span>
                        </td>
                        <td>
                            <button class="btn btn-sm btn-primary"
                                onclick="ouvrirModal(<?= $p['id'] ?>, '<?= htmlspecialchars($p['id_paiement'] ?? '', ENT_QUOTES) ?>', '<?= $p['status'] ?>')">
                                <i class="fa-solid fa-pen"></i> Modifier
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            </div>
            <?php endif; ?>
        </div>

    </div>
</main>

<!-- ══ MODAL MODIFIER PAIEMENT ══ -->
<div class="modal-overlay" id="modal-paiement">
    <div class="modal">
        <div class="modal-head">
            <h3>Modifier le <span>paiement</span></h3>
            <button class="modal-close" onclick="fermerModal()">✕</button>
        </div>
        <form method="POST" action="">
        <?= csrf_field() ?>
        <input type="hidden" name="action"   value="update">
        <input type="hidden" name="order_id" id="modal-order-id">
        <div class="modal-body">

            <div class="form-group">
                <label class="form-label">Référence de paiement</label>
                <input type="text" name="id_paiement" id="modal-id-paiement"
                       class="form-control"
                       placeholder="Ex: TXN-MTN-20260328-001">
                <span style="font-size:11px;color:#aaa;margin-top:3px">
                    Numéro de transaction Mobile Money ou référence carte
                </span>
            </div>

            <div class="form-group">
                <label class="form-label">Statut de la commande</label>
                <select name="status" id="modal-status" class="form-control">
                    <option value="en_attente">⏳ En attente</option>
                    <option value="en_cours">🚚 En cours</option>
                    <option value="livree">✅ Livrée</option>
                    <option value="annulee">❌ Annulée</option>
                </select>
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
function ouvrirModal(orderId, idPaiement, status) {
    document.getElementById('modal-order-id').value    = orderId;
    document.getElementById('modal-id-paiement').value = idPaiement;
    document.getElementById('modal-status').value      = status;
    document.getElementById('modal-paiement').classList.add('open');
    document.body.style.overflow = 'hidden';
}
function fermerModal() {
    document.getElementById('modal-paiement').classList.remove('open');
    document.body.style.overflow = '';
}
document.getElementById('modal-paiement').addEventListener('click', e => {
    if (e.target === e.currentTarget) fermerModal();
});
</script>

</body>
</html>