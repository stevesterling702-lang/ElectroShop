<?php
require_once __DIR__ . '/../includes/session.php';
require_once '../includes/db.php';

// Protection - doit être connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: ./connection.php');
    exit();
}

$isLoggedIn = true;
$userName = $_SESSION['user_name'];
$userId = (int) $_SESSION['user_id'];

// ── Nombre d'articles dans le panier 
$result = mysqli_query($conn, "SELECT COALESCE(SUM(quantite), 0) as total FROM panier WHERE user_id = $userId");
$row = mysqli_fetch_assoc($result);
$nbPanier = (int) $row['total'];

// ── Récupérer les commandes de l'utilisateur 
$commandes = [];
$result = mysqli_query($conn, "
    SELECT o.id, o.total, o.status, o.methode_paiement, o.created_at,
           GROUP_CONCAT(p.nom SEPARATOR ', ') as produits
    FROM orders o
    LEFT JOIN order_items oi ON o.id = oi.order_id
    LEFT JOIN produits p ON oi.produit_id = p.id
    WHERE o.user_id = $userId
    GROUP BY o.id
    ORDER BY o.created_at DESC
");
while ($row = mysqli_fetch_assoc($result)) {
    $commandes[] = $row;
}

// ── Statistiques des commandes 
$stats = ['total' => 0, 'en_attente' => 0, 'en_cours' => 0, 'livree' => 0, 'annulee' => 0];
$stats['total'] = count($commandes);
foreach ($commandes as $cmd) {
    if (isset($stats[$cmd['status']])) {
        $stats[$cmd['status']]++;
    }
}

// ── Labels des statuts 
$statusLabels = [
    'en_attente' => 'En attente',
    'en_cours' => 'En cours',
    'livree' => 'Livrée',
    'annulee' => 'Annulée',
];
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ElectroShop — Mes Commandes</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800;900&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.0/css/all.min.css"
        integrity="sha512-DxV+EoADOkOygM4IR9yXP8Sb2qwgidEmeqAEmDKIOfPRQZOWbXCzLC6vjbZyy0vPisbH2SyW27+ddLVCN+OMzQ=="
        crossorigin="anonymous" referrerpolicy="no-referrer">
    <link rel="stylesheet" href="../css/orders.css">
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
                <li><a href="./products.php">Boutique</a></li>
                <li><a href="./orders.php" class="actif">Commande</a></li>
                <li><a href="./contact.php">Contact</a></li>
            </ul>
        </nav>
        <div class="header-icons">
            <a class="icon-btn" href="./products.php" aria-label="Recherche">
                <i class="fa-solid fa-magnifying-glass"></i>
            </a>
            <a class="icon-btn" href="./panier.php" aria-label="Panier">
                <i class="fa-solid fa-cart-shopping"></i>
                <?php if ($nbPanier > 0): ?>
                    <span class="cart-badge"><?= $nbPanier ?></span>
                <?php endif; ?>
            </a>
            <div class="auth-chip user-chip">
                <i class="fa-solid fa-user"></i>
                <span><?= htmlspecialchars($userName) ?></span>
            </div>
            <a class="auth-chip logout-chip" href="../php/logout.php">
                <i class="fa-solid fa-right-from-bracket"></i>
                <span>Logout</span>
            </a>
        </div>
    </header>

    <!--  CONTENU  -->
    <main class="page-shell">
        <section class="page-heading">
            <span class="page-kicker"><i class="fa-solid fa-box-open"></i> Suivi</span>
            <h1>Mes Commandes</h1>
            <p>Consultez l'état de vos achats, les montants payés et les prochaines livraisons.</p>
        </section>

        <section class="orders-wrap">

            <!--  Statistiques  -->
            <div class="orders-summary">
                <article class="summary-card">
                    <span>Commandes totales</span>
                    <strong><?= $stats['total'] ?></strong>
                </article>
                <article class="summary-card">
                    <span>En attente</span>
                    <strong style="color:#b97800"><?= $stats['en_attente'] ?></strong>
                </article>
                <article class="summary-card">
                    <span>En cours</span>
                    <strong style="color:#1b63c9"><?= $stats['en_cours'] ?></strong>
                </article>
                <article class="summary-card">
                    <span>Livrées</span>
                    <strong style="color:#14833b"><?= $stats['livree'] ?></strong>
                </article>
                <article class="summary-card">
                    <span>Annulées</span>
                    <strong style="color:#bb2d2d"><?= $stats['annulee'] ?></strong>
                </article>
            </div>

            <!--  Tableau des commandes  -->
            <div class="orders-table-wrap">

                <?php if (empty($commandes)): ?>
                    <!-- Aucune commande -->
                    <div style="text-align:center;padding:70px 20px;color:#aaa">
                        <i class="fa-solid fa-box-open"
                            style="font-size:3rem;margin-bottom:16px;display:block;opacity:.3"></i>
                        <p style="font-size:16px;margin-bottom:20px">Vous n'avez pas encore de commande.</p>
                        <a href="./products.php" style="
                        display:inline-flex;align-items:center;gap:8px;
                        background:#ff4242;color:#fff;
                        padding:12px 28px;border-radius:50px;
                        font-weight:600;font-size:14px;text-decoration:none;
                        transition:all .2s;
                    ">
                            <i class="fa-solid fa-bag-shopping"></i> Découvrir nos produits
                        </a>
                    </div>

                <?php else: ?>
                    <table class="orders-table">
                        <thead>
                            <tr>
                                <th>Référence</th>
                                <th>Produit(s)</th>
                                <th>Date</th>
                                <th>Montant</th>
                                <th>Paiement</th>
                                <th>Statut</th>
                                <th>Facture</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($commandes as $cmd): ?>
                                <tr>
                                    <td data-label="Référence">
                                        <strong style="color:#ff4242;font-family:monospace">
                                            CMD-<?= str_pad($cmd['id'], 4, '0', STR_PAD_LEFT) ?>
                                        </strong>
                                    </td>

                                    <td data-label="Produit(s)">
                                        <?php
                                        // Afficher max 2 produits + "..."
                                        $prods = explode(', ', $cmd['produits'] ?? '');
                                        $affiche = array_slice($prods, 0, 2);
                                        echo htmlspecialchars(implode(', ', $affiche));
                                        if (count($prods) > 2)
                                            echo ' <span style="color:#aaa;font-size:11px">+' . (count($prods) - 2) . ' autre(s)</span>';
                                        ?>
                                    </td>

                                    <td data-label="Date">
                                        <?= date('d/m/Y', strtotime($cmd['created_at'])) ?>
                                    </td>

                                    <td data-label="Montant">
                                        <strong><?= number_format((float) $cmd['total'], 0, ',', ' ') ?> F</strong>
                                    </td>

                                    <td data-label="Paiement">
                                        <?php
                                        $methodes = [
                                            'mobile_money' => '📱 Mobile Money',
                                            'carte' => '💳 Carte',
                                            'espece' => '💵 Espèce',
                                        ];
                                        echo $methodes[$cmd['methode_paiement']] ?? '—';
                                        ?>
                                    </td>

                                    <td data-label="Statut">
                                        <span class="status-badge status-<?= $cmd['status'] ?>">
                                            <?= $statusLabels[$cmd['status']] ?? $cmd['status'] ?>
                                        </span>
                                    </td>
                                    <td data-label="Facture">
                                        <a href="./facture.php?id=<?= $cmd['id'] ?>" style="display:inline-flex;align-items:center;gap:6px;
                                          padding:7px 14px;border-radius:50px;
                                          background:#fff0f0;color:#ff4242;
                                          border:1px solid rgba(255,66,66,.2);
                                          font-size:12px;font-weight:600;
                                          text-decoration:none;transition:all .2s;"
                                            onmouseover="this.style.background='#ff4242';this.style.color='#fff'"
                                            onmouseout="this.style.background='#fff0f0';this.style.color='#ff4242'">
                                            <i class="fa-solid fa-file-invoice"></i> Voir
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>

            </div>
        </section>
    </main>

    <!--  FOOTER  -->
    <footer>
        <div class="footer-top">
            <div class="footer-brand">
                <span class="footer-logo">Electro<span>Shop</span></span>
                <p>Votre boutique électronique de confiance. Les meilleures marques au meilleur prix, livrées chez vous.
                </p>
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

</body>

</html>