<?php
session_start();
require_once '../includes/db.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: ../pages/connection.php');
    exit();
}

$adminName = $_SESSION['user_name'] ?? 'Admin';
$errors    = [];
$success   = '';

// ── Messages non lus ──────────────────────────────
$r = mysqli_query($conn, "SELECT COUNT(*) AS total FROM messages WHERE lu = 0");
$messagesNonLus = $r ? (int)(mysqli_fetch_assoc($r)['total'] ?? 0) : 0;

// ── Catégories ────────────────────────────────────
$categories = [];
$r = mysqli_query($conn, "SELECT id, nom FROM categories ORDER BY nom ASC");
if ($r) while ($row = mysqli_fetch_assoc($r)) $categories[] = $row;

// ── Valeurs du formulaire ─────────────────────────
$form = [
    'categorie_id' => '',
    'nom'          => '',
    'marque'       => '',
    'prix'         => '',
    'stock'        => '0',
    'description'  => '',
    'img'          => '',
    'actif'        => '1',
];

// ── Traitement POST ───────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $form['categorie_id'] = trim($_POST['categorie_id'] ?? '');
    $form['nom']          = trim($_POST['nom']          ?? '');
    $form['marque']       = trim($_POST['marque']       ?? '');
    $form['prix']         = trim($_POST['prix']         ?? '');
    $form['stock']        = trim($_POST['stock']        ?? '0');
    $form['description']  = trim($_POST['description']  ?? '');
    $form['img']          = trim($_POST['img']          ?? '');
    $form['actif']        = isset($_POST['actif']) ? '1' : '0';

    // ── Validations ───────────────────────────────
    if (empty($categories)) {
        $errors[] = "Ajoutez d'abord une catégorie avant de créer un produit.";
    }
    if (empty($form['categorie_id']) || (int)$form['categorie_id'] < 1) {
        $errors[] = "Sélectionnez une catégorie valide.";
    }
    if (strlen($form['nom']) < 2) {
        $errors[] = "Le nom du produit est obligatoire (min 2 caractères).";
    }
    if (strlen($form['marque']) < 2) {
        $errors[] = "La marque est obligatoire (min 2 caractères).";
    }
    if (!is_numeric($form['prix']) || (float)$form['prix'] <= 0) {
        $errors[] = "Le prix doit être supérieur à 0.";
    }
    if (!is_numeric($form['stock']) || (int)$form['stock'] < 0) {
        $errors[] = "Le stock doit être un nombre positif ou nul.";
    }
    if (strlen($form['description']) < 10) {
        $errors[] = "La description doit contenir au moins 10 caractères.";
    }

    // ── Upload image 
    if (empty($errors) && !empty($_FILES['image_upload']['name'])) {
        $file    = $_FILES['image_upload'];
        $allowed = ['jpg','jpeg','png','webp','gif'];
        $ext     = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $maxSize = 4 * 1024 * 1024;

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = "Erreur lors de l'upload de l'image (code : {$file['error']}).";
        } elseif (!in_array($ext, $allowed)) {
            $errors[] = "Format image non autorisé. Utilisez JPG, PNG, WEBP ou GIF.";
        } elseif ($file['size'] > $maxSize) {
            $errors[] = "Image trop lourde. Maximum 4 Mo.";
        } else {
            $uploadDir = dirname(__DIR__) . '/assets/pictures/produits/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
            $filename = uniqid('prod_', true) . '.' . $ext;
            if (move_uploaded_file($file['tmp_name'], $uploadDir . $filename)) {
                $form['img'] = 'assets/pictures/produits/' . $filename;
            } else {
                $errors[] = "Impossible de déplacer l'image. Vérifiez les permissions du dossier.";
            }
        }
    }

    // ── Insertion BDD 
    if (empty($errors)) {
        $categorie_id = (int)$form['categorie_id'];
        $nom          = mysqli_real_escape_string($conn, $form['nom']);
        $marque       = mysqli_real_escape_string($conn, $form['marque']);
        $prix         = (float)$form['prix'];
        $stock        = (int)$form['stock'];
        $description  = mysqli_real_escape_string($conn, $form['description']);
        $img          = mysqli_real_escape_string($conn, $form['img']);
        $actif        = (int)($form['actif'] === '1');

        $ok = mysqli_query($conn, "
            INSERT INTO produits (categorie_id, nom, marque, prix, stock, description, img, actif)
            VALUES ($categorie_id, '$nom', '$marque', $prix, $stock, '$description', '$img', $actif)
        ");

        if ($ok) {
            $newId   = mysqli_insert_id($conn);
            $success = "Produit « {$form['nom']} » ajouté avec succès ! ID : $newId";
            // Réinitialiser le formulaire
            $form = ['categorie_id'=>'','nom'=>'','marque'=>'','prix'=>'','stock'=>'0','description'=>'','img'=>'','actif'=>'1'];
        } else {
            $errors[] = "Erreur SQL : " . mysqli_error($conn);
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
<title>Ajouter un produit — Admin ElectroShop</title>
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Poppins',sans-serif;background:#f6f7fb;color:#222;display:flex;min-height:100vh}
a{text-decoration:none}
.sidebar{width:240px;background:#111;color:#fff;position:fixed;top:0;left:0;height:100vh;display:flex;flex-direction:column;padding:0 0 24px;z-index:10;overflow-y:auto}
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
.btn{display:inline-flex;align-items:center;gap:8px;padding:10px 18px;border-radius:999px;border:none;font-family:'Poppins',sans-serif;font-size:13px;font-weight:600;cursor:pointer;transition:all .2s}
.btn-primary{background:#ff4242;color:#fff}
.btn-primary:hover{background:#d93131;transform:translateY(-1px)}
.btn-ghost{background:#f0f0f0;color:#555}
.btn-ghost:hover{background:#e4e4e4}
.content{padding:28px 30px}
.layout{display:grid;grid-template-columns:minmax(0,1.2fr) 300px;gap:22px;align-items:start}
.card{background:#fff;border:1px solid #efefef;border-radius:18px;box-shadow:0 10px 30px rgba(17,17,17,.05);overflow:hidden}
.card-head{padding:22px 24px;border-bottom:1px solid #f3f3f3}
.card-head h2{font-size:16px;font-weight:800}
.card-head p{font-size:12px;color:#888;margin-top:6px}
.card-body{padding:24px}
.alert{border-radius:14px;padding:14px 16px;font-size:13px;font-weight:500;margin-bottom:18px;display:flex;gap:10px;align-items:flex-start}
.alert-error{background:#fff1f1;color:#c23131;border:1px solid rgba(194,49,49,.14)}
.alert-success{background:#eefcf2;color:#177344;border:1px solid rgba(23,115,68,.14)}
.alert ul{padding-left:18px}
.alert li+li{margin-top:6px}
.form-grid{display:grid;grid-template-columns:1fr 1fr;gap:16px}
.field{display:flex;flex-direction:column;gap:7px}
.field.full{grid-column:1/-1}
.label{font-size:11px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:#777}
.input,.textarea,.select{width:100%;border:1.5px solid #ececec;border-radius:12px;padding:13px 14px;font:inherit;color:#222;background:#fff;outline:none;transition:border-color .2s,box-shadow .2s}
.input:focus,.textarea:focus,.select:focus{border-color:#ff4242;box-shadow:0 0 0 4px rgba(255,66,66,.08)}
.textarea{min-height:120px;resize:vertical}
.upload-trigger{display:flex;align-items:center;justify-content:center;gap:10px;padding:14px;border:2px dashed #ddd;border-radius:12px;cursor:pointer;transition:all .2s;font-size:13px;color:#888}
.upload-trigger:hover{border-color:#ff4242;color:#ff4242;background:#fff8f8}
.checkbox-line{display:flex;align-items:center;gap:10px;padding:12px 14px;border:1.5px solid #ececec;border-radius:12px;background:#fbfbfb;font-size:13px}
.checkbox-line input{accent-color:#ff4242}
.form-actions{display:flex;gap:12px;flex-wrap:wrap;margin-top:20px}
.side-stack{display:flex;flex-direction:column;gap:20px}
.preview-box{padding:18px;border-radius:16px;background:#121212;color:#fff;display:flex;flex-direction:column;gap:12px;min-height:180px}
.preview-tag{display:inline-flex;align-self:flex-start;padding:5px 10px;border-radius:999px;background:rgba(255,255,255,.09);font-size:11px;font-weight:700;text-transform:uppercase}
.preview-name{font-size:18px;font-weight:800;line-height:1.2}
.preview-meta{color:rgba(255,255,255,.6);font-size:12px}
.preview-price{font-size:20px;font-weight:800;color:#ff6a6a}
.helper{font-size:12px;color:#888;line-height:1.7}
@media(max-width:980px){.layout{grid-template-columns:1fr}}
@media(max-width:768px){.sidebar{display:none}.main{margin-left:0}.topbar{padding:0 18px}.content{padding:20px 18px}.form-grid{grid-template-columns:1fr}}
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
        <a href="produits.php" class="nav-item"><span class="nav-icon"><i class="fa-solid fa-tv"></i></span> Produits</a>
        <a href="ajouter_produit.php" class="nav-item active"><span class="nav-icon"><i class="fa-solid fa-plus"></i></span> Ajouter produit</a>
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

<main class="main">
    <div class="topbar">
        <div>
            <h1>Ajouter un <span>produit</span></h1>
            <p>Remplissez le formulaire pour ajouter un produit au catalogue.</p>
        </div>
        <a href="produits.php" class="btn btn-ghost"><i class="fa-solid fa-arrow-left"></i> Retour</a>
    </div>

    <div class="content">
        <div class="layout">
            <section class="card">
                <div class="card-head">
                    <h2>Formulaire produit</h2>
                    <p>Les champs marqués * sont obligatoires.</p>
                </div>
                <div class="card-body">

                    <?php if (!empty($errors)): ?>
                    <div class="alert alert-error">
                        <i class="fa-solid fa-circle-exclamation"></i>
                        <div>
                            <strong>Le produit n'a pas été ajouté :</strong>
                            <ul>
                                <?php foreach ($errors as $e): ?>
                                    <li><?= htmlspecialchars($e) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    </div>
                    <?php endif; ?>

                    <?php if ($success): ?>
                    <div class="alert alert-success">
                        <i class="fa-solid fa-circle-check"></i>
                        <div><?= htmlspecialchars($success) ?></div>
                    </div>
                    <?php endif; ?>

                    <form method="post" action="" enctype="multipart/form-data">
                        <div class="form-grid">

                            <div class="field">
                                <label class="label" for="categorie_id">Catégorie *</label>
                                <select class="select" id="categorie_id" name="categorie_id" required
                                        <?= empty($categories) ? 'disabled' : '' ?>>
                                    <option value="">-- Choisir une catégorie --</option>
                                    <?php foreach ($categories as $cat): ?>
                                    <option value="<?= $cat['id'] ?>" <?= $form['categorie_id'] == $cat['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($cat['nom']) ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="field">
                                <label class="label" for="marque">Marque *</label>
                                <input class="input" id="marque" name="marque" type="text"
                                       placeholder="Samsung, Apple, Sony..."
                                       value="<?= htmlspecialchars($form['marque']) ?>" required>
                            </div>

                            <div class="field full">
                                <label class="label" for="nom">Nom du produit *</label>
                                <input class="input" id="nom" name="nom" type="text"
                                       placeholder="Ex: Samsung Galaxy S24 Ultra"
                                       value="<?= htmlspecialchars($form['nom']) ?>" required>
                            </div>

                            <div class="field">
                                <label class="label" for="prix">Prix (FCFA) *</label>
                                <input class="input" id="prix" name="prix" type="number"
                                       min="1" step="0.01" placeholder="550000"
                                       value="<?= htmlspecialchars($form['prix']) ?>" required>
                            </div>

                            <div class="field">
                                <label class="label" for="stock">Stock initial *</label>
                                <input class="input" id="stock" name="stock" type="number"
                                       min="0" step="1" placeholder="10"
                                       value="<?= htmlspecialchars($form['stock']) ?>" required>
                            </div>

                            <div class="field full">
                                <label class="label" for="img">Image URL</label>
                                <input class="input" id="img" name="img" type="text"
                                       placeholder="https://images.unsplash.com/..."
                                       value="<?= htmlspecialchars($form['img']) ?>">
                            </div>

                            <div class="field full">
                                <label class="label">Ou uploader une image locale</label>
                                <label class="upload-trigger" for="image_upload">
                                    <i class="fa-solid fa-cloud-arrow-up"></i>
                                    <span id="uploadLabel">Choisir un fichier (JPG, PNG, WEBP — max 4 Mo)</span>
                                </label>
                                <input type="file" id="image_upload" name="image_upload"
                                       accept=".jpg,.jpeg,.png,.webp,.gif"
                                       style="display:none"
                                       onchange="document.getElementById('uploadLabel').textContent = this.files[0]?.name || 'Choisir un fichier'">
                                <small style="color:#aaa;font-size:11px;margin-top:4px">
                                    ⚠️ Si vous renseignez une URL ET un fichier, le fichier uploadé est prioritaire.
                                </small>
                            </div>

                            <div class="field full">
                                <label class="label" for="description">Description *</label>
                                <textarea class="textarea" id="description" name="description"
                                          placeholder="Décrivez les caractéristiques du produit..." required><?= htmlspecialchars($form['description']) ?></textarea>
                            </div>

                            <div class="field full">
                                <label class="checkbox-line" for="actif">
                                    <input id="actif" name="actif" type="checkbox" value="1"
                                           <?= $form['actif'] === '1' ? 'checked' : '' ?>>
                                    <span>Produit visible immédiatement dans la boutique</span>
                                </label>
                            </div>
                        </div>

                        <div class="form-actions">
                            <button class="btn btn-primary" type="submit"
                                    <?= empty($categories) ? 'disabled style="opacity:.5;cursor:not-allowed"' : '' ?>>
                                <i class="fa-solid fa-floppy-disk"></i> Enregistrer le produit
                            </button>
                            <button class="btn btn-ghost" type="reset"
                                    onclick="document.getElementById('uploadLabel').textContent='Choisir un fichier'">
                                <i class="fa-solid fa-rotate-left"></i> Réinitialiser
                            </button>
                        </div>
                    </form>
                </div>
            </section>

            <aside class="side-stack">
                <section class="card">
                    <div class="card-head"><h2>Aperçu carte produit</h2></div>
                    <div class="card-body">
                        <div class="preview-box">
                            <span class="preview-tag">Nouveau produit</span>
                            <div>
                                <div class="preview-name" id="prev-nom"><?= htmlspecialchars($form['nom'] ?: 'Nom du produit') ?></div>
                                <div class="preview-meta" id="prev-marque"><?= htmlspecialchars($form['marque'] ?: 'Marque') ?></div>
                            </div>
                            <div>
                                <div class="preview-price" id="prev-prix">
                                    <?= $form['prix'] ? number_format((float)$form['prix'], 0, ',', ' ') . ' F' : '0 F' ?>
                                </div>
                                <div class="preview-meta" id="prev-stock">Stock : <?= $form['stock'] ?: '0' ?> unité(s)</div>
                            </div>
                        </div>
                    </div>
                </section>

                <section class="card">
                    <div class="card-head"><h2>Conseils</h2></div>
                    <div class="card-body">
                        <p class="helper">
                            • Utilisez une <strong>URL Unsplash</strong> pour les images en ligne.<br>
                            • Ou uploadez une image locale (JPG/PNG/WEBP, max 4 Mo).<br>
                            • La description doit faire au moins 10 caractères.<br>
                            • Le prix est en <strong>FCFA</strong> sans espaces (ex: 550000).
                        </p>
                    </div>
                </section>
            </aside>
        </div>
    </div>
</main>

<script>
// Aperçu en temps réel
document.getElementById('nom').addEventListener('input', function() {
    document.getElementById('prev-nom').textContent = this.value || 'Nom du produit';
});
document.getElementById('marque').addEventListener('input', function() {
    document.getElementById('prev-marque').textContent = this.value || 'Marque';
});
document.getElementById('prix').addEventListener('input', function() {
    const v = parseFloat(this.value);
    document.getElementById('prev-prix').textContent = isNaN(v) ? '0 F' : v.toLocaleString('fr-FR') + ' F';
});
document.getElementById('stock').addEventListener('input', function() {
    document.getElementById('prev-stock').textContent = 'Stock : ' + (this.value || '0') + ' unité(s)';
});
</script>

</body>
</html>