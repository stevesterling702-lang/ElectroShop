<?php
require_once __DIR__ . '/../includes/session.php';
require_once '../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ./connection.php');
    exit();
}

$userId   = (int)$_SESSION['user_id'];
$userName = $_SESSION['user_name'] ?? 'Client';

function h(string $v): string { return htmlspecialchars($v, ENT_QUOTES, 'UTF-8'); }

csrf_require();

// ── SUPPRIMER ADRESSE (POST + CSRF) 
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['supprimer_adresse'])) {
    $adrId = (int)$_POST['supprimer_adresse'];
    // Une adresse déjà utilisée par une commande est conservée (clé étrangère)
    $used = db_select_one($conn, "SELECT id FROM orders WHERE adresse_id = ? LIMIT 1", 'i', [$adrId]);
    if (!$used) {
        db_execute($conn, "DELETE FROM adresses WHERE id = ? AND user_id = ?", 'ii', [$adrId, $userId]);
    }
    header('Location: ./checkout.php');
    exit();
}

// ── ARTICLES DU PANIER 
$items = [];
$r = mysqli_query($conn, "
    SELECT p.id AS panier_id, p.quantite,
           pr.id AS produit_id, pr.nom, pr.marque, pr.prix, pr.stock,
           (pr.prix * p.quantite) AS sous_total
    FROM panier p
    JOIN produits pr ON p.produit_id = pr.id
    WHERE p.user_id = $userId AND pr.actif = 1
    ORDER BY p.id DESC
");
while ($row = mysqli_fetch_assoc($r)) $items[] = $row;

if (empty($items)) { header('Location: ./panier.php'); exit(); }

$total = array_sum(array_column($items, 'sous_total'));

// ── ADRESSES 
$adresses = [];
$r = mysqli_query($conn, "SELECT * FROM adresses WHERE user_id=$userId ORDER BY est_principale DESC, id DESC");
while ($row = mysqli_fetch_assoc($r)) $adresses[] = $row;

$error       = '';
$methode     = $_POST['methode_paiement'] ?? '';
$adresseId   = !empty($_POST['adresse_id']) ? (int)$_POST['adresse_id'] : 0;
$useNewAddr  = empty($adresses);
$formValues  = [
    'nom_complet' => $_POST['nom_complet'] ?? $userName,
    'telephone'   => $_POST['telephone']   ?? '',
    'ville'       => $_POST['ville']       ?? '',
    'quartier'    => $_POST['quartier']    ?? '',
    'details'     => $_POST['details']     ?? '',
];

// ── TRAITEMENT FORMULAIRE 
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['supprimer_adresse'])) {
    $useNewAddr = ($_POST['nouvelle_adresse'] ?? '0') === '1';
    $methode    = trim($_POST['methode_paiement'] ?? '');
    $adresseId  = !empty($_POST['adresse_id']) ? (int)$_POST['adresse_id'] : 0;
    foreach ($formValues as $k => $v) $formValues[$k] = trim((string)($_POST[$k] ?? $v));

    if (!in_array($methode, ['mobile_money', 'carte', 'espece'], true)) {
        $error = "Veuillez choisir une méthode de paiement.";
    } elseif ($useNewAddr) {
        if (!$formValues['nom_complet'] || !$formValues['telephone'] || !$formValues['ville'] || !$formValues['quartier']) {
            $error = "Veuillez renseigner les informations de livraison.";
        } else {
            db_execute($conn,
                "INSERT INTO adresses (user_id, nom_complet, telephone, ville, quartier, details) VALUES (?, ?, ?, ?, ?, ?)",
                'isssss',
                [$userId, $formValues['nom_complet'], $formValues['telephone'], $formValues['ville'], $formValues['quartier'], $formValues['details']]
            );
            $adresseId = (int)mysqli_insert_id($conn);
        }
    } else {
        if ($adresseId <= 0) {
            $error = "Veuillez choisir une adresse de livraison.";
        } elseif (!db_select_one($conn, "SELECT id FROM adresses WHERE id = ? AND user_id = ?", 'ii', [$adresseId, $userId])) {
            $error = "Adresse de livraison invalide.";
        }
    }

    if ($error === '') {
        mysqli_begin_transaction($conn);
        try {
            foreach ($items as $item) {
                $pid = (int)$item['produit_id'];
                $qte = (int)$item['quantite'];
                // FOR UPDATE verrouille la ligne : deux commandes simultanées ne peuvent pas dépasser le stock
                $sd = db_select_one($conn, "SELECT nom, stock, actif FROM produits WHERE id = ? LIMIT 1 FOR UPDATE", 'i', [$pid]);
                if (!$sd || (int)$sd['actif'] !== 1) throw new RuntimeException("Produit indisponible.");
                if ($qte > (int)$sd['stock'])       throw new RuntimeException("Stock insuffisant pour {$sd['nom']}.");
            }
            db_execute($conn,
                "INSERT INTO orders (user_id, adresse_id, total, methode_paiement, status) VALUES (?, ?, ?, ?, 'en_attente')",
                'iids', [$userId, $adresseId, (float)$total, $methode]
            );
            $orderId = (int)mysqli_insert_id($conn);
            foreach ($items as $item) {
                $pid  = (int)$item['produit_id'];
                $qte  = (int)$item['quantite'];
                $prix = (float)$item['prix'];
                db_execute($conn, "INSERT INTO order_items (order_id, produit_id, quantite, prix) VALUES (?, ?, ?, ?)", 'iiid', [$orderId, $pid, $qte, $prix]);
                db_execute($conn, "UPDATE produits SET stock = stock - ? WHERE id = ?", 'ii', [$qte, $pid]);
            }
            db_execute($conn, "DELETE FROM panier WHERE user_id = ?", 'i', [$userId]);
            mysqli_commit($conn);
            header("Location: ./orders.php?success=$orderId");
            exit();
        } catch (Throwable $e) {
            mysqli_rollback($conn);
            $error = $e->getMessage();
        }
    }
}

$defaultAdresseId = $adresseId;
if ($defaultAdresseId <= 0 && !$useNewAddr && !empty($adresses)) {
    foreach ($adresses as $a) { if ((int)($a['est_principale']??0)===1) { $defaultAdresseId=(int)$a['id']; break; } }
    if ($defaultAdresseId <= 0) $defaultAdresseId = (int)$adresses[0]['id'];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>ElectroShop — Passer la commande</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.0/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Poppins',sans-serif;background:#f8f9fa;color:#222;min-height:100vh}

header{height:72px;background:#111;display:flex;align-items:center;justify-content:space-between;padding:0 24px;position:sticky;top:0;z-index:10;box-shadow:0 4px 20px rgba(0,0,0,.18)}
.logo a{color:#fff;text-decoration:none;font-size:20px;font-weight:800;letter-spacing:1px;text-transform:uppercase}
.logo span{color:#ff4242}
.back-link{color:rgba(255,255,255,.78);text-decoration:none;font-size:13px;display:inline-flex;align-items:center;gap:8px}
.back-link:hover{color:#fff}

.page-wrapper{max-width:1080px;margin:0 auto;padding:32px 20px 48px}
.page-title{font-size:1.9rem;font-weight:800;margin-bottom:8px}
.page-title span{color:#ff4242}
.page-sub{color:#777;font-size:14px;margin-bottom:28px}

.alert{margin-bottom:18px;padding:14px 16px;border-radius:12px;background:#fff0f0;border:1px solid rgba(231,76,60,.2);color:#c0392b;font-size:13px;display:flex;align-items:center;gap:10px}

.checkout-layout{display:grid;grid-template-columns:minmax(0,1fr) 340px;gap:24px;align-items:start}

.card{background:#fff;border:1px solid #f0f0f0;border-radius:18px;box-shadow:0 2px 12px rgba(0,0,0,.05);overflow:hidden}
.card+.card{margin-top:20px}
.card-header{padding:18px 20px;border-bottom:1px solid #f3f3f3;display:flex;align-items:center;gap:12px}
.card-header .icon{width:38px;height:38px;border-radius:10px;background:#fff0f0;color:#ff4242;display:flex;align-items:center;justify-content:center}
.card-header h2{font-size:15px;font-weight:700}
.card-body{padding:20px}

/* ── MÉTHODES PAIEMENT ── */
.payment-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:12px}
.payment-option{display:none}
.payment-label{border:2px solid #eee;border-radius:14px;padding:18px 12px;display:flex;flex-direction:column;align-items:center;gap:8px;text-align:center;cursor:pointer;transition:.2s ease}
.payment-label:hover{border-color:#ff4242;background:#fff8f8}
.payment-option:checked+.payment-label{border-color:#ff4242;background:#fff0f0;color:#ff4242}
.payment-icon{font-size:24px}
.payment-name{font-size:13px;font-weight:600}
.payment-desc{font-size:11px;color:#888}
.payment-option:checked+.payment-label .payment-desc{color:#ff8080}

/* ── FORMULAIRE CARTE ── */
.card-form{display:none;margin-top:20px;padding:20px;background:#f8f9fa;border-radius:14px;border:1px solid #eee;animation:fadeDown .3s ease}
.card-form.open{display:block}
@keyframes fadeDown{from{opacity:0;transform:translateY(-10px)}to{opacity:1;transform:translateY(0)}}
.card-form-title{font-size:13px;font-weight:700;color:#555;margin-bottom:14px;display:flex;align-items:center;gap:8px}
.card-form-title i{color:#ff4242}
.card-visual{background:linear-gradient(135deg,#222 0%,#444 100%);border-radius:14px;padding:20px 22px;color:#fff;margin-bottom:16px;position:relative;overflow:hidden}
.card-visual::before{content:'';position:absolute;top:-30px;right:-30px;width:120px;height:120px;border-radius:50%;background:rgba(255,255,255,.05)}
.card-visual::after{content:'';position:absolute;bottom:-40px;right:20px;width:150px;height:150px;border-radius:50%;background:rgba(255,255,255,.04)}
.card-chip{width:36px;height:28px;background:linear-gradient(135deg,#f5d020,#f0a500);border-radius:5px;margin-bottom:16px}
.card-number-display{font-family:monospace;font-size:18px;letter-spacing:3px;margin-bottom:12px;opacity:.9}
.card-info-row{display:flex;justify-content:space-between;font-size:11px;opacity:.7}
.card-info-val{font-size:14px;font-weight:600;margin-top:2px}
.card-logos{position:absolute;top:20px;right:20px;display:flex;gap:6px}
.card-logo{width:36px;height:24px;border-radius:4px;display:flex;align-items:center;justify-content:center;font-size:10px;font-weight:800}
.card-logo.visa{background:#fff;color:#1a1f71}
.card-logo.mc{background:transparent;position:relative;width:40px;height:24px}
.mc-left{position:absolute;left:0;width:24px;height:24px;border-radius:50%;background:#eb001b;opacity:.9}
.mc-right{position:absolute;right:0;width:24px;height:24px;border-radius:50%;background:#f79e1b;opacity:.9}

.form-row-card{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:12px}
.form-row-card:last-child{margin-bottom:0}
.input-card-wrap{position:relative}
.input-card-wrap i{position:absolute;right:12px;top:50%;transform:translateY(-50%);color:#ccc;font-size:14px}
.note-info{font-size:11px;color:#aaa;margin-top:10px;padding:8px 12px;background:#fff;border-radius:8px;border:1px solid #eee;display:flex;align-items:center;gap:6px}

/* ── ADRESSES ── */
.adresse-item{display:flex;align-items:flex-start;gap:12px;border:2px solid #eee;border-radius:14px;padding:14px 16px;cursor:pointer;transition:.2s ease;position:relative}
.adresse-item+.adresse-item{margin-top:10px}
.adresse-item:hover,.adresse-item.selected{border-color:#ff4242;background:#fff8f8}
.adresse-item input[type="radio"]{margin-top:4px;accent-color:#ff4242}
.adresse-info{flex:1;min-width:0}
.adresse-info strong{display:block;font-size:14px;margin-bottom:4px}
.adresse-info span{display:block;font-size:12px;color:#666;line-height:1.6}
.btn-delete-adr{position:absolute;top:10px;right:10px;width:28px;height:28px;border-radius:50%;background:#fff0f0;border:1px solid rgba(255,66,66,.2);color:#ff4242;display:flex;align-items:center;justify-content:center;font-size:12px;text-decoration:none;transition:all .2s;cursor:pointer;flex-shrink:0}
.btn-delete-adr:hover{background:#ff4242;color:#fff}
button.btn-delete-adr{padding:0;font-family:inherit}

.new-address-toggle{margin-top:16px;padding-top:14px;border-top:1px dashed #ececec;color:#ff4242;font-size:13px;font-weight:600;display:inline-flex;align-items:center;gap:8px;cursor:pointer}
.new-address-form{display:none;margin-top:16px}
.new-address-form.open{display:block}

/* ── FORM CONTROLS ── */
.form-grid{display:grid;grid-template-columns:1fr 1fr;gap:14px}
.form-group{display:flex;flex-direction:column;gap:6px}
.form-group.full{grid-column:1/-1}
.form-label{font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:.04em;color:#777}
.form-control{width:100%;border:1.5px solid #ececec;border-radius:12px;padding:12px 14px;font:inherit;outline:none;transition:.2s ease;background:#fff}
.form-control:focus{border-color:#ff4242;box-shadow:0 0 0 4px rgba(255,66,66,.08)}
select.form-control{cursor:pointer;appearance:none}

/* ── RÉCAPITULATIF ── */
.recap-item{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:10px 0;border-bottom:1px solid #f4f4f4;font-size:13px}
.recap-item:last-of-type{border-bottom:none}
.recap-item .name{flex:1;color:#555}
.recap-item .qty{color:#888;font-size:12px}
.recap-item .price{font-weight:600;white-space:nowrap}
.recap-total{margin-top:12px;padding-top:16px;border-top:2px solid #f0f0f0;display:flex;justify-content:space-between;font-size:18px;font-weight:800}
.recap-total span:last-child{color:#ff4242}

.btn-order{width:100%;margin-top:20px;border:none;border-radius:999px;padding:16px;background:#ff4242;color:#fff;font:inherit;font-size:15px;font-weight:700;display:inline-flex;align-items:center;justify-content:center;gap:10px;cursor:pointer;transition:.2s ease}
.btn-order:hover{background:#d83030;transform:translateY(-1px);box-shadow:0 10px 22px rgba(255,66,66,.25)}
.secure-note{margin-top:14px;font-size:11px;color:#999;display:flex;align-items:center;justify-content:center;gap:7px}

@media(max-width:900px){.checkout-layout{grid-template-columns:1fr}.summary-card{position:static!important}}
@media(max-width:640px){.payment-grid,.form-grid,.form-row-card{grid-template-columns:1fr}header{padding:0 16px}.page-wrapper{padding-inline:16px}}
</style>
</head>
<body>

<header>
    <div class="logo"><a href="../Acceuil.php">Electro<span>Shop</span></a></div>
    <a href="./panier.php" class="back-link"><i class="fa-solid fa-arrow-left"></i> Retour au panier</a>
</header>

<div class="page-wrapper">
    <div class="page-title">Passer la <span>commande</span></div>
    <p class="page-sub">Bonjour <?= h($userName) ?>, vérifiez votre commande avant de confirmer.</p>

    <?php if ($error !== ''): ?>
        <div class="alert"><i class="fa-solid fa-circle-exclamation"></i><span><?= h($error) ?></span></div>
    <?php endif; ?>

    <form method="post">
        <?= csrf_field() ?>
    <input type="hidden" name="nouvelle_adresse" id="nouvelleAdresseFlag" value="<?= $useNewAddr?'1':'0' ?>">

    <div class="checkout-layout">
        <div>

            <!-- ── MÉTHODE PAIEMENT ── -->
            <section class="card">
                <div class="card-header">
                    <div class="icon"><i class="fa-solid fa-credit-card"></i></div>
                    <h2>Méthode de paiement</h2>
                </div>
                <div class="card-body">
                    <div class="payment-grid">
                        <div>
                            <input type="radio" name="methode_paiement" id="momo" value="mobile_money" class="payment-option" <?= $methode==='mobile_money'?'checked':'' ?> required>
                            <label for="momo" class="payment-label">
                                <span class="payment-icon"><i class="fa-solid fa-mobile-screen-button"></i></span>
                                <span class="payment-name">Mobile Money</span>
                                <span class="payment-desc">MTN MoMo / Orange Money</span>
                            </label>
                        </div>
                        <div>
                            <input type="radio" name="methode_paiement" id="carte" value="carte" class="payment-option" <?= $methode==='carte'?'checked':'' ?>>
                            <label for="carte" class="payment-label">
                                <span class="payment-icon"><i class="fa-regular fa-credit-card"></i></span>
                                <span class="payment-name">Carte bancaire</span>
                                <span class="payment-desc">Visa / Mastercard</span>
                            </label>
                        </div>
                        <div>
                            <input type="radio" name="methode_paiement" id="espece" value="espece" class="payment-option" <?= $methode==='espece'?'checked':'' ?>>
                            <label for="espece" class="payment-label">
                                <span class="payment-icon"><i class="fa-solid fa-money-bill-wave"></i></span>
                                <span class="payment-name">Espèces</span>
                                <span class="payment-desc">Paiement à la livraison</span>
                            </label>
                        </div>
                    </div>

                    <!-- ── FORMULAIRE CARTE (affiché si carte sélectionnée) ── -->
                    <div class="card-form" id="carteForm">
                        <div class="card-form-title">
                            <i class="fa-solid fa-lock"></i>
                            Informations de votre carte
                        </div>

                        <!-- Visuel carte dynamique -->
                        <div class="card-visual">
                            <div class="card-chip"></div>
                            <div class="card-number-display" id="cardNumberDisplay">•••• •••• •••• ••••</div>
                            <div class="card-info-row">
                                <div>
                                    <div>Titulaire</div>
                                    <div class="card-info-val" id="cardNameDisplay">VOTRE NOM</div>
                                </div>
                                <div>
                                    <div>Expiration</div>
                                    <div class="card-info-val" id="cardExpDisplay">MM/AA</div>
                                </div>
                            </div>
                            <div class="card-logos">
                                <div class="card-logo visa">VISA</div>
                                <div class="card-logo mc">
                                    <div class="mc-left"></div>
                                    <div class="mc-right"></div>
                                </div>
                            </div>
                        </div>

                        <!-- Champs carte -->
                        <div class="form-row-card">
                            <div class="form-group full">
                                <label class="form-label">Numéro de carte</label>
                                <div class="input-card-wrap">
                                    <input type="text" id="cardNumber" class="form-control"
                                           placeholder="1234 5678 9012 3456"
                                           maxlength="19" autocomplete="cc-number">
                                    <i class="fa-regular fa-credit-card"></i>
                                </div>
                            </div>
                        </div>
                        <div class="form-row-card">
                            <div class="form-group full">
                                <label class="form-label">Nom sur la carte</label>
                                <input type="text" id="cardName" class="form-control"
                                       placeholder="JEAN DUPONT"
                                       autocomplete="cc-name">
                            </div>
                        </div>
                        <div class="form-row-card">
                            <div class="form-group">
                                <label class="form-label">Date d'expiration</label>
                                <input type="text" id="cardExp" class="form-control"
                                       placeholder="MM/AA" maxlength="5"
                                       autocomplete="cc-exp">
                            </div>
                            <div class="form-group">
                                <label class="form-label">CVV</label>
                                <div class="input-card-wrap">
                                    <input type="password" id="cardCvv" class="form-control"
                                           placeholder="•••" maxlength="4"
                                           autocomplete="cc-csc">
                                    <i class="fa-solid fa-question-circle"></i>
                                </div>
                            </div>
                        </div>

                        <div class="note-info">
                            <i class="fa-solid fa-shield-halved" style="color:#2ecc71"></i>
                            Ces informations sont à titre indicatif uniquement et ne sont pas enregistrées.
                        </div>
                    </div>

                </div>
            </section>

            <!-- ── ADRESSE LIVRAISON ── -->
            <section class="card">
                <div class="card-header">
                    <div class="icon"><i class="fa-solid fa-location-dot"></i></div>
                    <h2>Adresse de livraison</h2>
                </div>
                <div class="card-body">

                    <?php foreach ($adresses as $adr): ?>
                    <?php $isSelected = !$useNewAddr && $defaultAdresseId===(int)$adr['id']; ?>
                    <label class="adresse-item <?= $isSelected?'selected':'' ?>">
                        <input type="radio" name="adresse_id" value="<?= (int)$adr['id'] ?>" <?= $isSelected?'checked':'' ?>>
                        <div class="adresse-info">
                            <strong><?= h($adr['nom_complet']) ?></strong>
                            <span><?= h(trim(($adr['quartier']??'').', '.($adr['ville']??''), ' ,')) ?></span>
                            <?php if (!empty($adr['details'])): ?><span><?= h($adr['details']) ?></span><?php endif; ?>
                            <?php if (!empty($adr['telephone'])): ?><span>📞 <?= h($adr['telephone']) ?></span><?php endif; ?>
                        </div>
                        <!-- Bouton supprimer adresse -->
                        <button type="submit" form="form-supprimer-adresse-<?= (int)$adr['id'] ?>"
                                class="btn-delete-adr"
                                onclick="event.stopPropagation(); return confirm('Supprimer cette adresse ?');"
                                title="Supprimer cette adresse">
                            <i class="fa-solid fa-trash"></i>
                        </button>
                    </label>
                    <?php endforeach; ?>

                    <div class="new-address-toggle" onclick="toggleNouvelleAdresse()">
                        <i class="fa-solid fa-plus"></i> Utiliser une nouvelle adresse
                    </div>

                    <div class="new-address-form <?= $useNewAddr?'open':'' ?>" id="nouvelleAdresseForm">
                        <div class="form-grid">
                            <div class="form-group">
                                <label class="form-label">Nom complet</label>
                                <input type="text" name="nom_complet" class="form-control"
                                       value="<?= h($formValues['nom_complet']) ?>" placeholder="Votre nom">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Téléphone</label>
                                <input type="text" name="telephone" class="form-control"
                                       value="<?= h($formValues['telephone']) ?>" placeholder="6 XX XX XX XX">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Ville</label>
                                <select name="ville" class="form-control">
                                    <option value="">Choisir</option>
                                    <?php foreach(['Douala','Yaoundé','Bafoussam','Bamenda','Garoua','Autre'] as $v): ?>
                                    <option value="<?= h($v) ?>" <?= $formValues['ville']===$v?'selected':'' ?>><?= h($v) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Quartier</label>
                                <input type="text" name="quartier" class="form-control"
                                       value="<?= h($formValues['quartier']) ?>" placeholder="Akwa, Bonanjo...">
                            </div>
                            <div class="form-group full">
                                <label class="form-label">Détails supplémentaires</label>
                                <input type="text" name="details" class="form-control"
                                       value="<?= h($formValues['details']) ?>" placeholder="Près de l'école, immeuble bleu...">
                            </div>
                        </div>
                    </div>

                </div>
            </section>

        </div>

        <!-- ── RÉCAPITULATIF ── -->
        <aside>
            <section class="card summary-card" style="position:sticky;top:92px">
                <div class="card-header">
                    <div class="icon"><i class="fa-solid fa-receipt"></i></div>
                    <h2>Récapitulatif</h2>
                </div>
                <div class="card-body">
                    <?php foreach ($items as $item): ?>
                    <div class="recap-item">
                        <span class="name"><?= h($item['nom']) ?></span>
                        <span class="qty">x<?= (int)$item['quantite'] ?></span>
                        <span class="price"><?= number_format((float)$item['sous_total'],0,',',' ') ?> F</span>
                    </div>
                    <?php endforeach; ?>
                    <div class="recap-total">
                        <span>Total</span>
                        <span><?= number_format($total,0,',',' ') ?> F</span>
                    </div>
                    <button type="submit" class="btn-order">
                        <i class="fa-solid fa-check"></i> Confirmer la commande
                    </button>
                    <div class="secure-note">
                        <i class="fa-solid fa-lock"></i> Paiement sécurisé
                    </div>
                </div>
            </section>
        </aside>

    </div>
    </form>
    <?php foreach ($adresses as $adr): ?>
    <form method="post" id="form-supprimer-adresse-<?= (int)$adr['id'] ?>" style="display:none">
        <?= csrf_field() ?>
        <input type="hidden" name="supprimer_adresse" value="<?= (int)$adr['id'] ?>">
    </form>
    <?php endforeach; ?>
</div>

<script>
// ── Formulaire carte 
const carteRadio = document.getElementById('carte');
const carteForm  = document.getElementById('carteForm');

function toggleCarteForm() {
    carteForm.classList.toggle('open', carteRadio.checked);
}

document.querySelectorAll('input[name="methode_paiement"]').forEach(r => {
    r.addEventListener('change', toggleCarteForm);
});

// Ouvrir si déjà sélectionné au chargement
toggleCarteForm();

// Mise à jour visuelle de la carte en temps réel
const numInput  = document.getElementById('cardNumber');
const nameInput = document.getElementById('cardName');
const expInput  = document.getElementById('cardExp');
const numDisp   = document.getElementById('cardNumberDisplay');
const nameDisp  = document.getElementById('cardNameDisplay');
const expDisp   = document.getElementById('cardExpDisplay');

numInput.addEventListener('input', function() {
    // Formatage automatique : espaces tous les 4 chiffres
    let val = this.value.replace(/\D/g, '').substring(0, 16);
    this.value = val.replace(/(.{4})/g, '$1 ').trim();
    numDisp.textContent = this.value || '•••• •••• •••• ••••';
});

nameInput.addEventListener('input', function() {
    nameDisp.textContent = this.value.toUpperCase() || 'VOTRE NOM';
});

expInput.addEventListener('input', function() {
    let val = this.value.replace(/\D/g, '').substring(0, 4);
    if (val.length >= 2) val = val.substring(0,2) + '/' + val.substring(2);
    this.value = val;
    expDisp.textContent = this.value || 'MM/AA';
});

// ── Adresse livraison 
function syncNouvelleAdresse(isOpen) {
    const form   = document.getElementById('nouvelleAdresseForm');
    const flag   = document.getElementById('nouvelleAdresseFlag');
    const fields = form.querySelectorAll('input, select');
    const req    = ['nom_complet','telephone','ville','quartier'];
    form.classList.toggle('open', isOpen);
    flag.value = isOpen ? '1' : '0';
    fields.forEach(f => { f.disabled = !isOpen; f.required = isOpen && req.includes(f.name); });
}

function toggleNouvelleAdresse() {
    const isOpen = !document.getElementById('nouvelleAdresseForm').classList.contains('open');
    syncNouvelleAdresse(isOpen);
    if (isOpen) {
        document.querySelectorAll('input[name="adresse_id"]').forEach(r => r.checked = false);
        document.querySelectorAll('.adresse-item').forEach(el => el.classList.remove('selected'));
    }
}

document.querySelectorAll('input[name="adresse_id"]').forEach(r => {
    r.addEventListener('change', () => {
        document.querySelectorAll('.adresse-item').forEach(el => el.classList.remove('selected'));
        r.closest('.adresse-item')?.classList.add('selected');
        syncNouvelleAdresse(false);
    });
});

syncNouvelleAdresse(<?= $useNewAddr?'true':'false' ?>);
</script>
</body>
</html>