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

csrf_require();

// ── SUPPRIMER (POST + CSRF) 
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['supprimer'])) {
    $id = (int)$_POST['supprimer'];
    // Empêcher de supprimer son propre compte
    if ($id === (int)$_SESSION['user_id']) {
        $error = "Vous ne pouvez pas supprimer votre propre compte !";
    } else {
        // Vérifier si l'utilisateur a des commandes
        $check = db_select_one($conn, "SELECT COUNT(*) AS t FROM orders WHERE user_id = ?", 'i', [$id]);
        $nb    = (int)($check['t'] ?? 0);
        if ($nb > 0) {
            $error = "Impossible de supprimer cet utilisateur car il a $nb commande(s).";
        } else {
            db_execute($conn, "DELETE FROM panier WHERE user_id = ?", 'i', [$id]);
            db_execute($conn, "DELETE FROM adresses WHERE user_id = ?", 'i', [$id]);
            db_execute($conn, "DELETE FROM utilisateurs WHERE id = ?", 'i', [$id]);
            $success = "Utilisateur supprimé avec succès.";
        }
    }
}

// ── AJOUTER 
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'ajouter') {
    $username = trim($_POST['user_name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $role_id  = (int)($_POST['role_id'] ?? 2);

    if (empty($username) || empty($email) || empty($password)) {
        $error = "Tous les champs sont obligatoires !";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Email invalide !";
    } elseif (strlen($password) < 6) {
        $error = "Mot de passe trop court (6 caractères minimum) !";
    } else {
        // Vérifier si email existe déjà
        if (db_select_one($conn, "SELECT id FROM utilisateurs WHERE email = ?", 's', [$email])) {
            $error = "Cet email est déjà utilisé !";
        } elseif (!db_select_one($conn, "SELECT id FROM roles WHERE id = ?", 'i', [$role_id])) {
            $error = "Rôle invalide !";
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            db_execute($conn,
                "INSERT INTO utilisateurs (role_id, user_name, email, user_password) VALUES (?, ?, ?, ?)",
                'isss', [$role_id, $username, $email, $hashed]
            );
            $success = "Utilisateur « $username » ajouté avec succès !";
        }
    }
}

// ── MODIFIER 
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'modifier') {
    $id       = (int)($_POST['user_id'] ?? 0);
    $username = trim($_POST['user_name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $role_id  = (int)($_POST['role_id'] ?? 2);
    $is_active= (int)!empty($_POST['is_active']);
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($email)) {
        $error = "Le nom et l'email sont obligatoires !";
    } else {
        // Vérifier si email pris par un autre
        if (db_select_one($conn, "SELECT id FROM utilisateurs WHERE email = ? AND id != ?", 'si', [$email, $id])) {
            $error = "Cet email est déjà utilisé par un autre utilisateur !";
        } elseif (!db_select_one($conn, "SELECT id FROM roles WHERE id = ?", 'i', [$role_id])) {
            $error = "Rôle invalide !";
        } elseif ($id === (int)$_SESSION['user_id'] && ($role_id !== 1 || $is_active !== 1)) {
            $error = "Vous ne pouvez pas retirer vos propres droits admin ni désactiver votre compte.";
        } elseif ($password !== '' && strlen($password) < 6) {
            $error = "Mot de passe trop court (6 caractères minimum) !";
        } else {
            if ($password !== '') {
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                db_execute($conn,
                    "UPDATE utilisateurs SET user_name = ?, email = ?, role_id = ?, is_active = ?, user_password = ? WHERE id = ?",
                    'ssiisi', [$username, $email, $role_id, $is_active, $hashed, $id]
                );
            } else {
                db_execute($conn,
                    "UPDATE utilisateurs SET user_name = ?, email = ?, role_id = ?, is_active = ? WHERE id = ?",
                    'ssiii', [$username, $email, $role_id, $is_active, $id]
                );
            }
            $success = "Utilisateur « $username » modifié avec succès !";
        }
    }
}

// ── STATS 
$r = mysqli_query($conn, "SELECT COUNT(*) as t FROM utilisateurs");
$total = mysqli_fetch_assoc($r)['t'];

$r = mysqli_query($conn, "SELECT COUNT(*) as t FROM utilisateurs WHERE role_id=2");
$total_clients = mysqli_fetch_assoc($r)['t'];

$r = mysqli_query($conn, "SELECT COUNT(*) as t FROM utilisateurs WHERE role_id=1");
$total_admins = mysqli_fetch_assoc($r)['t'];

$r = mysqli_query($conn, "SELECT COUNT(*) as t FROM utilisateurs WHERE is_active=1");
$total_actifs = mysqli_fetch_assoc($r)['t'];

// ── MESSAGES NON LUS 
$r = mysqli_query($conn, "SELECT COUNT(*) as t FROM messages WHERE lu=0");
$messages_non_lus = mysqli_fetch_assoc($r)['t'];

// ── COMMANDES EN ATTENTE 
$r = mysqli_query($conn, "SELECT COUNT(*) as t FROM orders WHERE status='en_attente'");
$commandes_attente = mysqli_fetch_assoc($r)['t'];

// ── LISTE UTILISATEURS 
$utilisateurs = [];
$result = mysqli_query($conn, "
    SELECT u.id, u.user_name, u.email, u.is_active, u.created_at, r.nom AS role_nom, u.role_id,
           COUNT(o.id) AS nb_commandes
    FROM utilisateurs u
    JOIN roles r ON r.id = u.role_id
    LEFT JOIN orders o ON o.user_id = u.id
    GROUP BY u.id
    ORDER BY u.created_at DESC
");
while ($row = mysqli_fetch_assoc($result)) $utilisateurs[] = $row;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<title>Utilisateurs — Admin ElectroShop</title>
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
.content{padding:28px 32px;display:flex;flex-direction:column;gap:22px}

/* ── BOUTONS ── */
.btn{display:inline-flex;align-items:center;gap:8px;padding:9px 20px;border-radius:50px;font-family:'Poppins',sans-serif;font-size:13px;font-weight:600;cursor:pointer;border:none;text-decoration:none;transition:all .2s}
.btn-primary{background:#ff4242;color:#fff}
.btn-primary:hover{background:#cc2222;transform:translateY(-1px)}
.btn-ghost{background:#f0f0f0;color:#555}
.btn-ghost:hover{background:#e0e0e0}
.btn-sm{padding:6px 14px;font-size:12px;border-radius:8px}
.btn-edit{background:#e8f2ff;color:#1b63c9}
.btn-edit:hover{background:#1b63c9;color:#fff}
.btn-delete{background:#ffe6e6;color:#bb2d2d}
.btn-delete:hover{background:#bb2d2d;color:#fff}

/* ── ALERT ── */
.alert{padding:12px 16px;border-radius:10px;font-size:13px;font-weight:500;display:flex;align-items:center;gap:10px}
.alert-error{background:#fff0f0;color:#e74c3c;border:1px solid rgba(231,76,60,.2)}
.alert-success{background:#f0fff4;color:#27ae60;border:1px solid rgba(39,174,96,.2)}

/* ── STATS ── */
.stats-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:16px}
.stat-card{background:#fff;border-radius:14px;padding:20px 22px;border:1px solid #f0f0f0;box-shadow:0 2px 8px rgba(0,0,0,.04);display:flex;align-items:center;gap:14px}
.stat-icon{width:44px;height:44px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:20px;flex-shrink:0}
.si-red{background:#fff0f0;color:#ff4242}
.si-blue{background:#e8f2ff;color:#1b63c9}
.si-green{background:#e7f8ed;color:#14833b}
.si-orange{background:#fff8e6;color:#f39c12}
.stat-num{font-size:24px;font-weight:800;line-height:1}
.stat-lbl{font-size:12px;color:#aaa;margin-top:2px}

/* ── TABLE CARD ── */
.table-card{background:#fff;border-radius:16px;border:1px solid #f0f0f0;box-shadow:0 2px 12px rgba(0,0,0,.05);overflow:hidden}
.table-head{padding:18px 22px;border-bottom:1px solid #f5f5f5;display:flex;align-items:center;justify-content:space-between}
.table-head h2{font-size:15px;font-weight:700}
table{width:100%;border-collapse:collapse}
th{text-align:left;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:1px;color:#aaa;padding:12px 16px;background:#fafafa;border-bottom:1px solid #f0f0f0}
td{padding:13px 16px;border-bottom:1px solid #f5f5f5;font-size:13px;vertical-align:middle}
tr:last-child td{border-bottom:none}
tr:hover td{background:#fafafa}

/* ── BADGES ── */
.badge{display:inline-flex;align-items:center;padding:4px 10px;border-radius:20px;font-size:11px;font-weight:700}
.badge-red{background:#ffe6e6;color:#bb2d2d}
.badge-blue{background:#e8f2ff;color:#1b63c9}
.badge-green{background:#e7f8ed;color:#14833b}
.badge-gray{background:#f0f0f0;color:#888}

/* ── MODAL ── */
.modal-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:1000;align-items:center;justify-content:center}
.modal-overlay.open{display:flex}
.modal{background:#fff;border-radius:20px;padding:0;width:100%;max-width:500px;box-shadow:0 20px 60px rgba(0,0,0,.2);overflow:hidden;animation:slideUp .3s ease}
@keyframes slideUp{from{opacity:0;transform:translateY(20px)}to{opacity:1;transform:translateY(0)}}
.modal-head{padding:22px 26px;border-bottom:1px solid #f0f0f0;display:flex;align-items:center;justify-content:space-between}
.modal-head h3{font-size:16px;font-weight:800}
.modal-head h3 span{color:#ff4242}
.modal-close{background:none;border:none;font-size:20px;cursor:pointer;color:#aaa;transition:color .2s}
.modal-close:hover{color:#222}
.modal-body{padding:24px 26px;display:flex;flex-direction:column;gap:16px}
.modal-foot{padding:16px 26px;background:#fafafa;border-top:1px solid #f0f0f0;display:flex;gap:10px;justify-content:flex-end}

/* ── FORM ── */
.form-group{display:flex;flex-direction:column;gap:5px}
.form-label{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:#777}
.form-control{padding:11px 14px;border-radius:10px;border:1.5px solid #eee;font-family:'Poppins',sans-serif;font-size:13px;color:#222;transition:border-color .2s;outline:none}
.form-control:focus{border-color:#ff4242;box-shadow:0 0 0 4px rgba(255,66,66,.08)}
.form-grid{display:grid;grid-template-columns:1fr 1fr;gap:14px}
.form-hint{font-size:11px;color:#aaa;margin-top:3px}

@media(max-width:1100px){.stats-grid{grid-template-columns:repeat(2,1fr)}}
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
    </div>
    <div class="nav-section">
        <div class="nav-label">Gestion</div>
        <a href="utilisateurs.php" class="nav-item active"><span class="nav-icon"><i class="fa-solid fa-users"></i></span> Clients</a>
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
        <h1>Gestion des <span>utilisateurs</span></h1>
        <button class="btn btn-primary" onclick="ouvrirModal('modal-ajouter')">
            <i class="fa-solid fa-plus"></i> Nouvel utilisateur
        </button>
    </div>

    <div class="content">

        <!-- Alertes -->
        <?php if ($error): ?>
            <div class="alert alert-error"><i class="fa-solid fa-circle-exclamation"></i> <?= e($error) ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success"><i class="fa-solid fa-circle-check"></i> <?= e($success) ?></div>
        <?php endif; ?>

        <!-- Stats -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon si-red"><i class="fa-solid fa-users"></i></div>
                <div><div class="stat-num"><?= $total ?></div><div class="stat-lbl">Total comptes</div></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon si-blue"><i class="fa-solid fa-user"></i></div>
                <div><div class="stat-num"><?= $total_clients ?></div><div class="stat-lbl">Clients</div></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon si-orange"><i class="fa-solid fa-user-shield"></i></div>
                <div><div class="stat-num"><?= $total_admins ?></div><div class="stat-lbl">Administrateurs</div></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon si-green"><i class="fa-solid fa-circle-check"></i></div>
                <div><div class="stat-num"><?= $total_actifs ?></div><div class="stat-lbl">Comptes actifs</div></div>
            </div>
        </div>

        <!-- Tableau -->
        <div class="table-card">
            <div class="table-head">
                <h2>Liste des utilisateurs <span style="color:#aaa;font-weight:400;font-size:13px">(<?= count($utilisateurs) ?>)</span></h2>
            </div>
            <?php if (empty($utilisateurs)): ?>
                <div style="text-align:center;padding:60px;color:#ccc">
                    <i class="fa-solid fa-users" style="font-size:2.5rem;margin-bottom:12px;display:block"></i>
                    <p>Aucun utilisateur trouvé.</p>
                </div>
            <?php else: ?>
            <div style="overflow-x:auto">
            <table>
                <thead>
                    <tr>
                        <th>Utilisateur</th>
                        <th>Email</th>
                        <th>Rôle</th>
                        <th>Commandes</th>
                        <th>Statut</th>
                        <th>Inscription</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($utilisateurs as $u): ?>
                    <tr>
                        <td>
                            <div style="display:flex;align-items:center;gap:10px">
                                <div style="width:34px;height:34px;border-radius:50%;background:<?= $u['role_nom']==='admin'?'#ff4242':'#e8f2ff' ?>;color:<?= $u['role_nom']==='admin'?'#fff':'#1b63c9' ?>;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:13px;flex-shrink:0">
                                    <?= strtoupper(substr($u['user_name'],0,1)) ?>
                                </div>
                                <strong><?= htmlspecialchars($u['user_name']) ?></strong>
                            </div>
                        </td>
                        <td style="color:#555"><?= htmlspecialchars($u['email']) ?></td>
                        <td>
                            <span class="badge <?= $u['role_nom']==='admin'?'badge-red':'badge-blue' ?>">
                                <i class="fa-solid <?= $u['role_nom']==='admin'?'fa-user-shield':'fa-user' ?>" style="font-size:10px"></i>
                                &nbsp;<?= ucfirst($u['role_nom']) ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge <?= $u['nb_commandes']>0?'badge-green':'badge-gray' ?>">
                                <?= $u['nb_commandes'] ?> commande<?= $u['nb_commandes']>1?'s':'' ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge <?= $u['is_active']?'badge-green':'badge-red' ?>">
                                <i class="fa-solid fa-circle" style="font-size:7px"></i>
                                &nbsp;<?= $u['is_active']?'Actif':'Inactif' ?>
                            </span>
                        </td>
                        <td style="color:#aaa;font-size:12px"><?= date('d/m/Y', strtotime($u['created_at'])) ?></td>
                        <td>
                            <div style="display:flex;gap:6px">
                                <!-- Bouton modifier -->
                                <button class="btn btn-sm btn-edit"
                                    onclick="ouvrirModifier(<?= $u['id'] ?>, '<?= htmlspecialchars($u['user_name'], ENT_QUOTES) ?>', '<?= htmlspecialchars($u['email'], ENT_QUOTES) ?>', <?= $u['role_id'] ?>, <?= $u['is_active'] ?>)"
                                    title="Modifier">
                                    <i class="fa-solid fa-pen"></i>
                                </button>
                                <!-- Bouton supprimer -->
                                <?php if ($u['id'] != $_SESSION['user_id']): ?>
                                <form method="post" action="" style="display:inline">
                                    <?= csrf_field() ?>
                                    <button type="submit" name="supprimer" value="<?= (int)$u['id'] ?>"
                                            class="btn btn-sm btn-delete"
                                            onclick="return confirm('Supprimer l\'utilisateur « <?= e($u['user_name']) ?> » ?')"
                                            title="Supprimer">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </form>
                                <?php else: ?>
                                <span class="btn btn-sm" style="opacity:.3;cursor:not-allowed;background:#f0f0f0;color:#aaa" title="Impossible de supprimer votre propre compte">
                                    <i class="fa-solid fa-trash"></i>
                                </span>
                                <?php endif; ?>
                            </div>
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

<!-- ══ MODAL AJOUTER ══ -->
<div class="modal-overlay" id="modal-ajouter">
    <div class="modal">
        <div class="modal-head">
            <h3>Ajouter un <span>utilisateur</span></h3>
            <button class="modal-close" onclick="fermerModal('modal-ajouter')">✕</button>
        </div>
        <form method="POST" action="">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="ajouter">
        <div class="modal-body">
            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label">Nom d'utilisateur <span style="color:#ff4242">*</span></label>
                    <input type="text" name="user_name" class="form-control" placeholder="Kouam Eric" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Rôle <span style="color:#ff4242">*</span></label>
                    <select name="role_id" class="form-control" required>
                        <option value="2">Client</option>
                        <option value="1">Admin</option>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">Email <span style="color:#ff4242">*</span></label>
                <input type="email" name="email" class="form-control" placeholder="exemple@email.com" required>
            </div>
            <div class="form-group">
                <label class="form-label">Mot de passe <span style="color:#ff4242">*</span></label>
                <input type="password" name="password" class="form-control" placeholder="Minimum 6 caractères" required>
                <span class="form-hint">Le mot de passe sera automatiquement sécurisé.</span>
            </div>
        </div>
        <div class="modal-foot">
            <button type="button" class="btn btn-ghost" onclick="fermerModal('modal-ajouter')">Annuler</button>
            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Ajouter</button>
        </div>
        </form>
    </div>
</div>

<!-- ══ MODAL MODIFIER ══ -->
<div class="modal-overlay" id="modal-modifier">
    <div class="modal">
        <div class="modal-head">
            <h3>Modifier l'<span>utilisateur</span></h3>
            <button class="modal-close" onclick="fermerModal('modal-modifier')">✕</button>
        </div>
        <form method="POST" action="">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="modifier">
        <input type="hidden" name="user_id" id="edit-id">
        <div class="modal-body">
            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label">Nom d'utilisateur <span style="color:#ff4242">*</span></label>
                    <input type="text" name="user_name" id="edit-name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Rôle</label>
                    <select name="role_id" id="edit-role" class="form-control">
                        <option value="2">Client</option>
                        <option value="1">Admin</option>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">Email <span style="color:#ff4242">*</span></label>
                <input type="email" name="email" id="edit-email" class="form-control" required>
            </div>
            <div class="form-group">
                <label class="form-label">Statut du compte</label>
                <select name="is_active" id="edit-active" class="form-control">
                    <option value="1">Actif</option>
                    <option value="0">Inactif</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Nouveau mot de passe</label>
                <input type="password" name="password" class="form-control" placeholder="Laisser vide pour ne pas changer">
                <span class="form-hint">Laissez vide pour conserver l'ancien mot de passe.</span>
            </div>
        </div>
        <div class="modal-foot">
            <button type="button" class="btn btn-ghost" onclick="fermerModal('modal-modifier')">Annuler</button>
            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-check"></i> Enregistrer</button>
        </div>
        </form>
    </div>
</div>

<script>
function ouvrirModal(id) {
    document.getElementById(id).classList.add('open');
    document.body.style.overflow = 'hidden';
}
function fermerModal(id) {
    document.getElementById(id).classList.remove('open');
    document.body.style.overflow = '';
}
// Fermer en cliquant sur l'overlay
document.querySelectorAll('.modal-overlay').forEach(overlay => {
    overlay.addEventListener('click', e => {
        if (e.target === overlay) fermerModal(overlay.id);
    });
});
// Pré-remplir le modal modifier
function ouvrirModifier(id, nom, email, roleId, isActive) {
    document.getElementById('edit-id').value     = id;
    document.getElementById('edit-name').value   = nom;
    document.getElementById('edit-email').value  = email;
    document.getElementById('edit-role').value   = roleId;
    document.getElementById('edit-active').value = isActive;
    ouvrirModal('modal-modifier');
}
// Ouvrir auto si erreur PHP après soumission
<?php if ($error): ?>
    // Rouvrir le modal concerné si erreur
    document.addEventListener('DOMContentLoaded', () => {
        ouvrirModal('modal-ajouter');
    });
<?php endif; ?>
</script>

</body>
</html>