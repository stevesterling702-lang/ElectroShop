<?php
require_once __DIR__ . '/../includes/session.php';
require_once '../includes/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../pages/connection.php');
    exit();
}

csrf_require();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['lire'])) {
    $id = (int) $_POST['lire'];
    db_execute($conn, "UPDATE messages SET lu = 1 WHERE id = ?", 'i', [$id]);
    header('Location: message.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['supprimer'])) {
    $id = (int) $_POST['supprimer'];
    db_execute($conn, "DELETE FROM messages WHERE id = ?", 'i', [$id]);
    header('Location: message.php');
    exit();
}

$messages = [];
$result = mysqli_query($conn, "SELECT * FROM messages ORDER BY created_at DESC");
while ($row = mysqli_fetch_assoc($result)) {
    $messages[] = $row;
}

$total = count($messages);
$non_lus = count(array_filter($messages, fn($m) => !$m['lu']));
$lus = $total - $non_lus;
$adminName = $_SESSION['user_name'] ?? 'Admin';
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap"
        rel="stylesheet">
    <title>Messages - Admin ElectroShop</title>
    <link rel="stylesheet" href="../assets/css/message.css">
</head>

<body>

    <aside class="sidebar">
        <div class="sidebar-logo">Electro<span>Shop</span></div>

        <div class="nav-section">
            <div class="nav-label">Principal</div>
            <a href="dashboard.php" class="nav-item"><span class="nav-icon"><i
                        class="fa-solid fa-chart-line"></i></span> Dashboard</a>
            <a href="commandes.php" class="nav-item"><span class="nav-icon"><i class="fa-solid fa-box"></i></span>
                Commandes</a>
            <a href="messages.php" class="nav-item active">
                <span class="nav-icon"><i class="fa-solid fa-envelope"></i></span> Messages
                <?php if ($non_lus > 0): ?>
                    <span class="nav-badge"><?= $non_lus ?></span>
                <?php endif; ?>
            </a>
            <a href="paiements.php" class="nav-item"><span class="nav-icon"><i
                        class="fa-solid fa-credit-card"></i></span> Paiements</a>
        </div>

        <div class="nav-section">
            <div class="nav-label">Catalogue</div>
            <a href="produits.php" class="nav-item"><span class="nav-icon"><i class="fa-solid fa-tv"></i></span>
                Produits</a>
            <a href="ajouter_produit.php" class="nav-item"><span class="nav-icon"><i
                        class="fa-solid fa-plus"></i></span> Ajouter produit</a>
            <a href="categories.php" class="nav-item"><span class="nav-icon"><i class="fa-solid fa-list"></i></span>
                Catégories</a>
        </div>

        <div class="nav-section">
            <div class="nav-label">Gestion</div>
            <a href="utilisateurs.php" class="nav-item"><span class="nav-icon"><i class="fa-solid fa-users"></i></span>
                Clients</a>
            <a href="../Acceuil.php" class="nav-item"><span class="nav-icon"><i class="fa-solid fa-globe"></i></span>
                Voir le site</a>
        </div>

        <div class="sidebar-footer">
            <div class="admin-chip">
                <div class="admin-avatar"><?= strtoupper(substr($adminName, 0, 1)) ?></div>
                <div>
                    <div style="font-size:13px;font-weight:600;color:#fff"><?= htmlspecialchars($adminName) ?></div>
                    <div style="font-size:11px;color:#555">Administrateur</div>
                </div>
                <a href="../php/logout.php" style="margin-left:auto;color:#555;font-size:14px;text-decoration:none"
                    title="Déconnexion">
                    <i class="fa-solid fa-right-from-bracket"></i>
                </a>
            </div>
        </div>
    </aside>

    <main class="main">
        <div class="topbar">
            <div class="topbar-title">Messages <span>clients</span></div>
            <span style="font-size:13px;color:#aaa">
                <?= $non_lus ?> non lu<?= $non_lus > 1 ? 's' : '' ?>
            </span>
        </div>

        <div class="content">
            <div class="stats-row">
                <div class="stat-card">
                    <div class="lbl">Total messages</div>
                    <div class="num"><?= $total ?></div>
                </div>
                <div class="stat-card unread">
                    <div class="lbl">Non lus</div>
                    <div class="num"><?= $non_lus ?></div>
                </div>
                <div class="stat-card read">
                    <div class="lbl">Lus</div>
                    <div class="num"><?= $lus ?></div>
                </div>
            </div>

            <div class="table-card">
                <?php if (empty($messages)): ?>
                    <div class="empty">
                        <i class="fa-regular fa-envelope"></i>
                        <p>Aucun message pour le moment.</p>
                    </div>
                <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Expediteur</th>
                                <th>Sujet</th>
                                <th>Message</th>
                                <th>Date</th>
                                <th>Statut</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($messages as $msg): ?>
                                <tr class="<?= !$msg['lu'] ? 'non-lu' : '' ?>">
                                    <td>
                                        <div class="nom-cell"><?= htmlspecialchars($msg['nom']) ?></div>
                                        <div class="email-cell"><?= htmlspecialchars($msg['email']) ?></div>
                                    </td>
                                    <td class="sujet-cell"><?= htmlspecialchars($msg['sujet']) ?></td>
                                    <td class="message-cell">
                                        <?= nl2br(htmlspecialchars(substr($msg['message'], 0, 120))) ?>
                                        <?= strlen($msg['message']) > 120 ? '...' : '' ?>
                                    </td>
                                    <td class="date-cell">
                                        <?= date('d/m/Y', strtotime($msg['created_at'])) ?><br>
                                        <span><?= date('H:i', strtotime($msg['created_at'])) ?></span>
                                    </td>
                                    <td>
                                        <?php if ($msg['lu']): ?>
                                            <span class="badge-lu"><i class="fa-solid fa-check"></i> Lu</span>
                                        <?php else: ?>
                                            <span class="badge-nonlu"><i class="fa-solid fa-circle"></i> Non lu</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="actions">
                                            <?php if (!$msg['lu']): ?>
                                                <form method="post" action="" style="display:inline">
                                                    <?= csrf_field() ?>
                                                    <button type="submit" name="lire" value="<?= (int)$msg['id'] ?>" class="btn-sm btn-read" title="Marquer comme lu">
                                                        <i class="fa-solid fa-check"></i> Lu
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                            <form method="post" action="" style="display:inline">
                                                <?= csrf_field() ?>
                                                <button type="submit" name="supprimer" value="<?= (int)$msg['id'] ?>" class="btn-sm btn-delete"
                                                        onclick="return confirm('Supprimer ce message ?')" title="Supprimer">
                                                    <i class="fa-solid fa-trash"></i> Suppr.
                                                </button>
                                            </form>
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