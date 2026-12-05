<?php
require_once __DIR__ . '/../includes/session.php';
require_once '../includes/db.php';
require_once '../includes/asset_helpers.php';

// Protection - doit être connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: ./connection.php');
    exit();
}

$userId = (int)$_SESSION['user_id'];
$isAdmin = isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
$redirectPage = $isAdmin ? '../admin/commandes.php' : './orders.php';
$retourHref = $redirectPage;
$retourLabel = $isAdmin ? 'Retour aux commandes' : 'Mes commandes';
$homeHref = $isAdmin ? '../admin/dashboard.php' : '../Acceuil.php';
$homeLabel = $isAdmin ? 'Dashboard' : 'Accueil';

// Récupérer l'ID de la commande
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: ' . $redirectPage);
    exit();
}

$orderId = (int)$_GET['id'];
$orderAccessCondition = $isAdmin ? '' : " AND o.user_id = $userId";

// ── Récupérer la commande 
$result = mysqli_query($conn, "
    SELECT o.*, 
           u.user_name, u.email,
           a.nom_complet, a.telephone, a.ville, a.quartier, a.details
    FROM orders o
    JOIN utilisateurs u ON o.user_id = u.id
    LEFT JOIN adresses a ON o.adresse_id = a.id
    WHERE o.id = $orderId$orderAccessCondition
");
$order = mysqli_fetch_assoc($result);

// Si commande introuvable ou pas au bon utilisateur
if (!$order) {
    header('Location: ' . $redirectPage);
    exit();
}

// ── Récupérer les articles de la commande 
$items = [];
$result = mysqli_query($conn, "
    SELECT oi.quantite, oi.prix,
           p.nom, p.marque, p.img,
           (oi.quantite * oi.prix) AS sous_total
    FROM order_items oi
    JOIN produits p ON oi.produit_id = p.id
    WHERE oi.order_id = $orderId
");
while ($row = mysqli_fetch_assoc($result)) {
    $row['img_url'] = resolve_public_asset_url($row['img'] ?? '');
    $items[] = $row;
}

// ── Données facture 
$numFacture  = 'FAC-' . str_pad($orderId, 5, '0', STR_PAD_LEFT);
$dateCommande = date('d/m/Y', strtotime($order['created_at']));
$heureCommande = date('H:i', strtotime($order['created_at']));

$methodesLabel = [
    'mobile_money' => 'Mobile Money (MTN MoMo / Orange Money)',
    'carte'        => 'Carte bancaire',
    'espece'       => 'Espèces à la livraison',
];

$statusLabel = [
    'en_attente' => 'En attente de paiement',
    'en_cours'   => 'En cours de livraison',
    'livree'     => 'Livrée',
    'annulee'    => 'Annulée',
];

$statusColors = [
    'en_attente' => '#b97800',
    'en_cours'   => '#1b63c9',
    'livree'     => '#14833b',
    'annulee'    => '#bb2d2d',
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Facture <?= $numFacture ?> — ElectroShop</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.0/css/all.min.css"
          integrity="sha512-DxV+EoADOkOygM4IR9yXP8Sb2qwgidEmeqAEmDKIOfPRQZOWbXCzLC6vjbZyy0vPisbH2SyW27+ddLVCN+OMzQ=="
          crossorigin="anonymous" referrerpolicy="no-referrer">
<style>
/* ── GLOBAL ── */
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

body {
    font-family: 'Poppins', sans-serif;
    background: #f0f2f5;
    color: #222;
    min-height: 100vh;
    padding: 30px 20px 60px;
}

/* ── BARRE ACTIONS (masquée à l'impression) ── */
.actions-bar {
    max-width: 800px; margin: 0 auto 24px;
    display: flex; gap: 12px; flex-wrap: wrap;
    align-items: center; justify-content: space-between;
}
.actions-bar-left { display: flex; gap: 10px; }

.btn {
    display: inline-flex; align-items: center; gap: 8px;
    padding: 10px 22px; border-radius: 50px;
    font-family: 'Poppins', sans-serif;
    font-size: 13px; font-weight: 600;
    cursor: pointer; border: none;
    text-decoration: none; transition: all .2s;
}
.btn-primary { background: #ff4242; color: #fff; }
.btn-primary:hover { background: #cc2222; transform: translateY(-2px); }
.btn-ghost { background: #fff; color: #555; border: 1px solid #ddd; }
.btn-ghost:hover { border-color: #ff4242; color: #ff4242; }

/* ── FACTURE ── */
.facture {
    max-width: 800px; margin: 0 auto;
    background: #fff;
    border-radius: 20px;
    overflow: hidden;
    box-shadow: 0 8px 40px rgba(0,0,0,.1);
}

/* ── EN-TÊTE ── */
.facture-header {
    background: #111;
    padding: 40px 48px;
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 20px;
}

.facture-logo {
    font-size: 26px; font-weight: 800;
    text-transform: uppercase;
    color: #fff; letter-spacing: 2px;
}
.facture-logo span { color: #ff4242; }
.facture-logo-sub {
    font-size: 11px; color: rgba(255,255,255,.4);
    margin-top: 4px; letter-spacing: 1px;
}

.facture-num-block { text-align: right; }
.facture-num {
    font-size: 22px; font-weight: 800;
    color: #ff4242; letter-spacing: 1px;
}
.facture-date { font-size: 12px; color: rgba(255,255,255,.5); margin-top: 4px; }

/* ── BANDE STATUT ── */
.facture-status-bar {
    padding: 12px 48px;
    background: #f8f9fa;
    border-bottom: 1px solid #eee;
    display: flex; align-items: center; gap: 10px;
    font-size: 13px;
}
.status-dot {
    width: 10px; height: 10px; border-radius: 50%;
    background: <?= $statusColors[$order['status']] ?? '#aaa' ?>;
    flex-shrink: 0;
}
.status-text { font-weight: 600; color: <?= $statusColors[$order['status']] ?? '#aaa' ?>; }

/* ── INFOS CLIENT & LIVRAISON ── */
.facture-infos {
    display: grid; grid-template-columns: 1fr 1fr;
    gap: 0;
    border-bottom: 1px solid #f0f0f0;
}
.info-block { padding: 28px 48px; }
.info-block:first-child { border-right: 1px solid #f0f0f0; }
.info-block h3 {
    font-size: 10px; font-weight: 700;
    text-transform: uppercase; letter-spacing: 2px;
    color: #aaa; margin-bottom: 14px;
}
.info-line {
    font-size: 13px; color: #555;
    margin-bottom: 6px;
    display: flex; gap: 8px;
    align-items: flex-start;
}
.info-line i { color: #ff4242; width: 14px; flex-shrink: 0; margin-top: 2px; }
.info-line strong { color: #222; }

/* ── TABLEAU PRODUITS ── */
.facture-table-wrap { padding: 0 48px; }
.facture-table-title {
    font-size: 10px; font-weight: 700;
    text-transform: uppercase; letter-spacing: 2px;
    color: #aaa; padding: 24px 0 14px;
}

.facture-table { width: 100%; border-collapse: collapse; }
.facture-table thead tr {
    background: #f8f9fa;
    border-radius: 8px;
}
.facture-table th {
    padding: 12px 16px;
    font-size: 11px; font-weight: 700;
    text-transform: uppercase; letter-spacing: 1px;
    color: #aaa; text-align: left;
}
.facture-table th:last-child { text-align: right; }
.facture-table td {
    padding: 16px 16px;
    border-bottom: 1px solid #f5f5f5;
    font-size: 13px; vertical-align: middle;
}
.facture-table td:last-child { text-align: right; font-weight: 700; }
.facture-table tbody tr:last-child td { border-bottom: none; }

.prod-cell { display: flex; align-items: center; gap: 12px; }
.prod-img-mini {
    width: 46px; height: 46px; border-radius: 8px;
    object-fit: cover; background: #f5f5f5;
    flex-shrink: 0;
}
.prod-img-placeholder {
    width: 46px; height: 46px; border-radius: 8px;
    background: #f5f5f5; display: flex;
    align-items: center; justify-content: center;
    font-size: 20px; flex-shrink: 0;
}
.prod-name { font-weight: 600; font-size: 13px; }
.prod-marque { font-size: 11px; color: #aaa; margin-top: 2px; }
.prix-unit { color: #aaa; font-size: 12px; }

/* ── TOTAUX ── */
.facture-totaux {
    padding: 20px 48px 32px;
    display: flex; justify-content: flex-end;
}
.totaux-block { width: 280px; }
.totaux-line {
    display: flex; justify-content: space-between;
    font-size: 13px; color: #888;
    padding: 7px 0; border-bottom: 1px solid #f5f5f5;
}
.totaux-line:last-of-type { border-bottom: none; }
.totaux-total {
    display: flex; justify-content: space-between;
    align-items: center;
    margin-top: 14px; padding: 16px 20px;
    background: #111; border-radius: 12px;
    color: #fff;
}
.totaux-total .label { font-size: 13px; font-weight: 500; }
.totaux-total .amount { font-size: 20px; font-weight: 800; color: #ff4242; }

/* ── PIED DE FACTURE ── */
.facture-footer {
    background: #f8f9fa;
    border-top: 1px solid #eee;
    padding: 24px 48px;
    display: flex; justify-content: space-between;
    align-items: center; gap: 20px;
    flex-wrap: wrap;
}
.footer-merci { font-size: 15px; font-weight: 700; color: #222; }
.footer-merci span { color: #ff4242; }
.footer-contact { font-size: 11px; color: #aaa; text-align: right; line-height: 1.8; }

/* ── IMPRESSION ── */
@media print {
    body { background: #fff; padding: 0; }
    .actions-bar { display: none !important; }
    .facture {
        box-shadow: none;
        border-radius: 0;
        max-width: 100%;
    }
    .facture-header { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .facture-status-bar { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .totaux-total { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
}

@media (max-width: 600px) {
    .facture-header { padding: 28px 24px; flex-direction: column; }
    .facture-num-block { text-align: left; }
    .facture-infos { grid-template-columns: 1fr; }
    .info-block { padding: 20px 24px; }
    .info-block:first-child { border-right: none; border-bottom: 1px solid #f0f0f0; }
    .facture-table-wrap { padding: 0 24px; }
    .facture-totaux { padding: 20px 24px; }
    .facture-footer { padding: 20px 24px; flex-direction: column; text-align: center; }
    .footer-contact { text-align: center; }
    .facture-status-bar { padding: 12px 24px; }
}
</style>
</head>
<body>

<!-- ── BARRE D'ACTIONS ── -->
<div class="actions-bar">
    <div class="actions-bar-left">
        <a href="<?= htmlspecialchars($retourHref) ?>" class="btn btn-ghost">
            <i class="fa-solid fa-arrow-left"></i> <?= htmlspecialchars($retourLabel) ?>
        </a>
        <a href="<?= htmlspecialchars($homeHref) ?>" class="btn btn-ghost">
            <i class="fa-solid fa-house"></i> <?= htmlspecialchars($homeLabel) ?>
        </a>
    </div>
    <button class="btn btn-primary" onclick="window.print()">
        <i class="fa-solid fa-print"></i> Imprimer / Télécharger PDF
    </button>
</div>

<!-- 
     FACTURE
 -->
<div class="facture">

    <!-- En-tête -->
    <div class="facture-header">
        <div>
            <div class="facture-logo">Electro<span>Shop</span></div>
            <div class="facture-logo-sub">
                Douala, Cameroun &nbsp;·&nbsp;
                support@electroshop.cm &nbsp;·&nbsp;
                +237 6 75 34 11 22
            </div>
        </div>
        <div class="facture-num-block">
            <div style="font-size:11px;color:rgba(255,255,255,.4);letter-spacing:2px;text-transform:uppercase;margin-bottom:6px">Facture</div>
            <div class="facture-num"><?= $numFacture ?></div>
            <div class="facture-date">
                <i class="fa-regular fa-calendar"></i>
                <?= $dateCommande ?> à <?= $heureCommande ?>
            </div>
        </div>
    </div>

    <!-- Statut -->
    <div class="facture-status-bar">
        <div class="status-dot"></div>
        <span class="status-text"><?= $statusLabel[$order['status']] ?? $order['status'] ?></span>
        <span style="color:#aaa;font-size:12px;margin-left:auto">
            Paiement : <?= $methodesLabel[$order['methode_paiement']] ?? '—' ?>
        </span>
    </div>

    <!-- Infos client & livraison -->
    <div class="facture-infos">
        <div class="info-block">
            <h3>Client</h3>
            <div class="info-line">
                <i class="fa-solid fa-user"></i>
                <strong><?= htmlspecialchars($order['user_name']) ?></strong>
            </div>
            <div class="info-line">
                <i class="fa-solid fa-envelope"></i>
                <?= htmlspecialchars($order['email']) ?>
            </div>
        </div>
        <div class="info-block">
            <h3>Adresse de livraison</h3>
            <?php if ($order['nom_complet']): ?>
                <div class="info-line">
                    <i class="fa-solid fa-user"></i>
                    <strong><?= htmlspecialchars($order['nom_complet']) ?></strong>
                </div>
                <div class="info-line">
                    <i class="fa-solid fa-location-dot"></i>
                    <?= htmlspecialchars($order['quartier']) ?>, <?= htmlspecialchars($order['ville']) ?>
                </div>
                <?php if ($order['details']): ?>
                <div class="info-line">
                    <i class="fa-solid fa-info-circle"></i>
                    <?= htmlspecialchars($order['details']) ?>
                </div>
                <?php endif; ?>
                <div class="info-line">
                    <i class="fa-solid fa-phone"></i>
                    <?= htmlspecialchars($order['telephone']) ?>
                </div>
            <?php else: ?>
                <div class="info-line" style="color:#aaa">
                    <i class="fa-solid fa-location-dot"></i>
                    Adresse non renseignée
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Tableau produits -->
    <div class="facture-table-wrap">
        <div class="facture-table-title">Détail de la commande</div>
        <table class="facture-table">
            <thead>
                <tr>
                    <th>Produit</th>
                    <th>Prix unitaire</th>
                    <th>Quantité</th>
                    <th>Sous-total</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                <tr>
                    <td>
                        <div class="prod-cell">
                            <?php if ($item['img']): ?>
                                <img class="prod-img-mini" src="<?= htmlspecialchars($item['img_url']) ?>" alt="<?= htmlspecialchars($item['nom']) ?>">
                            <?php else: ?>
                                <div class="prod-img-placeholder">📦</div>
                            <?php endif; ?>
                            <div>
                                <div class="prod-name"><?= htmlspecialchars($item['nom']) ?></div>
                                <div class="prod-marque"><?= htmlspecialchars($item['marque']) ?></div>
                            </div>
                        </div>
                    </td>
                    <td class="prix-unit"><?= number_format((float)$item['prix'], 0, ',', ' ') ?> F</td>
                    <td><?= (int)$item['quantite'] ?></td>
                    <td><?= number_format((float)$item['sous_total'], 0, ',', ' ') ?> F</td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Totaux -->
    <div class="facture-totaux">
        <div class="totaux-block">
            <div class="totaux-line">
                <span>Sous-total</span>
                <span><?= number_format((float)$order['total'], 0, ',', ' ') ?> F</span>
            </div>
            <div class="totaux-line">
                <span>Livraison</span>
                <span>À calculer</span>
            </div>
            <div class="totaux-line">
                <span>Remise</span>
                <span>—</span>
            </div>
            <div class="totaux-total">
                <span class="label">TOTAL À PAYER</span>
                <span class="amount"><?= number_format((float)$order['total'], 0, ',', ' ') ?> F</span>
            </div>
        </div>
    </div>

    <!-- Pied de facture -->
    <div class="facture-footer">
        <div>
            <div class="footer-merci">Merci pour votre confiance <span>!</span></div>
            <div style="font-size:12px;color:#aaa;margin-top:4px">
                Conservez ce document comme preuve d'achat.
            </div>
        </div>
        <div class="footer-contact">
            <strong style="color:#222">ElectroShop</strong><br>
            support@electroshop.cm<br>
            +237 6 75 34 11 22<br>
            Douala, Cameroun
        </div>
    </div>

</div>

</body>
</html>
