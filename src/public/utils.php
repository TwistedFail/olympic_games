<?php
// Kontrola, či je vstup prázdny
function isEmpty($value) {
    return !isset($value) || trim($value) === '';
}

// Kontrola, či e-mail už existuje v DB
function userExist($pdo, $email) {
    $stmt = $pdo->prepare("SELECT id FROM user_accounts WHERE email = :email LIMIT 1");
    $stmt->execute([':email' => $email]);
    return $stmt->fetch() !== false;
}

// Validácia formátu e-mailu
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

// Kontrola dĺžky reťazca
function isValidLength($value, $min, $max) {
    $len = mb_strlen(trim($value));
    return ($len >= $min && $len <= $max);
}

// Kontrola, či obsahuje iba písmená (vrátane diakritiky)
function isAlpha($value) {
    return preg_match('/^[\p{L}\s]+$/u', $value);
}

//Zapíše záznam o úspešnom prihlásení do tabuľky login_history
function logLogin(PDO $pdo, int $userId, string $type = 'LOCAL'): bool {
    $sql = "INSERT INTO login_history (user_id, login_type) VALUES (:user_id, :login_type)";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([
        ':user_id' => $userId,
        ':login_type' => $type
    ]);
}