<?php
/**
 * includes/security.php
 * Fonctions utilitaires : jeton CSRF, échappement HTML, requêtes préparées.
 * Ce fichier est chargé automatiquement par includes/session.php.
 */

/** Retourne le jeton CSRF de la session (le crée si besoin). */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Champ caché à insérer dans chaque formulaire POST. */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/** Vérifie que le jeton reçu correspond à celui de la session. */
function csrf_verify(?string $token = null): bool
{
    $token = $token ?? ($_POST['csrf_token'] ?? '');
    return is_string($token)
        && $token !== ''
        && isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * À appeler en haut de toute page qui traite un POST.
 * Interrompt la requête avec un code 403 si le jeton est absent ou invalide.
 */
function csrf_require(): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !csrf_verify()) {
        http_response_code(403);
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Session expirée, rechargez la page.']);
        } else {
            echo 'Requête refusée : jeton de sécurité manquant ou expiré. Revenez en arrière et réessayez.';
        }
        exit;
    }
}

/** Échappe une valeur pour l'affichage HTML. */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Exécute une requête préparée.
 * $types : chaîne de types mysqli ("s" string, "i" int, "d" double), un caractère par paramètre.
 * Retourne le mysqli_stmt exécuté (à fermer par l'appelant si besoin).
 */
function db_run(mysqli $conn, string $sql, string $types = '', array $params = []): mysqli_stmt
{
    $stmt = mysqli_prepare($conn, $sql);
    if ($stmt === false) {
        throw new RuntimeException('Erreur SQL (prepare) : ' . mysqli_error($conn));
    }
    if ($types !== '') {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    if (!mysqli_stmt_execute($stmt)) {
        $msg = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        throw new RuntimeException('Erreur SQL (execute) : ' . $msg);
    }
    return $stmt;
}

/** Exécute une requête SELECT préparée et retourne toutes les lignes. */
function db_select_all(mysqli $conn, string $sql, string $types = '', array $params = []): array
{
    $stmt   = db_run($conn, $sql, $types, $params);
    $result = mysqli_stmt_get_result($stmt);
    $rows   = $result ? mysqli_fetch_all($result, MYSQLI_ASSOC) : [];
    mysqli_stmt_close($stmt);
    return $rows;
}

/** Exécute une requête SELECT préparée et retourne la première ligne (ou null). */
function db_select_one(mysqli $conn, string $sql, string $types = '', array $params = []): ?array
{
    $rows = db_select_all($conn, $sql, $types, $params);
    return $rows[0] ?? null;
}

/**
 * Exécute une requête INSERT/UPDATE/DELETE préparée.
 * Retourne le nombre de lignes affectées.
 */
function db_execute(mysqli $conn, string $sql, string $types = '', array $params = []): int
{
    $stmt     = db_run($conn, $sql, $types, $params);
    $affected = mysqli_stmt_affected_rows($stmt);
    mysqli_stmt_close($stmt);
    return $affected;
}
