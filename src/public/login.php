<?php
session_start();
// Ak je pouzivatel uz prihlaseny, presmeruj ho na index alebo restricted. 
// Nie je potrebne znovu vyplnat formular. 
if (isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true) {
    header("location: index.php");
    exit;
}

require_once __DIR__ . "/../config.php";
require_once __DIR__ . "/utils.php";
require_once __DIR__ . "/../vendor/autoload.php";

use RobThree\Auth\Providers\Qr\BaconQrCodeProvider;
use RobThree\Auth\Providers\Qr\QrCodeProvider;
use RobThree\Auth\Providers\Qr\EndroidQrCodeProvider;
use RobThree\Auth\TwoFactorAuth;

if ($_SERVER["REQUEST_METHOD"] == "POST") {



    //pripojenie k DB
    $pdo = connectDatabase($hostname, $database, $username, $password);
    //inicializacia premennej pre errory
    $errors = "";

    // TODO: Implementovat osetrenie vstupov formulara
    if (isEmpty($_POST['email']) || isEmpty($_POST['password'])) {
        $errors = "Zadajte prihlasovací e-mail aj heslo.";
    }
    elseif (!isValidEmail($_POST['email'])) {
        // Aj keď je formát zlý, vypíšeme neutrálnu chybu podľa zadania
        $errors = "Nesprávne meno alebo heslo.";
    }
    
    $sql = "SELECT id, first_name, last_name, email, password_hash, created_at, tfa_secret FROM user_accounts WHERE email = :email";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(":email", $_POST["email"], PDO::PARAM_STR);
    
    if ($stmt->execute()) {
        if ($stmt->rowCount() == 1) {
            // Pouzivatel existuje, skontroluj, ci zadal spravne heslo
            $row = $stmt->fetch();
            $hashed_password = $row["password_hash"];
            
            if (password_verify($_POST['password'], $hashed_password)) {
                    // Heslo sa zhoduje, skontroluj 2FA    
                    // Inicializuj kniznicu pre overenie zadaneho kodu            
                    $tfa = new TwoFactorAuth(new BaconQrCodeProvider(4, '#ffffff', '#000000', 'svg'));
                    // Heslo sa zhoduje, pouzivatel je autentifikovany
                    // Do session superglobal uloz potrebne udaje
                    // Treti argument metody verifyCode je tzv. discrepancy - urcuje nasobok casu kolko bude platit generovany kod.
                    // Standardne su kody generovane kazdych 30 sekund a rovnaky cas su aj platne. Tym, ze nastavime 
                    // discrepancy na 2, umoznime zadat generovany 6 ciselny TOTP kod 60 sekund.
                    if ($tfa->verifyCode($row["tfa_secret"], $_POST['totp'], 2)) {
                    $_SESSION["loggedin"] = true;
                    $_SESSION["full_name"] = $row['first_name'] . " " . $row['last_name'];
                    $_SESSION["email"] = $row['email'];
                    $_SESSION["created_at"] = $row['created_at'];

                    // TODO: Implementujte funkciu pre pridanie zaznamu o prihlaseni do tabulky login_history
                    // kedze pozname aj ID pouzivatela, sposob prihlasenia je LOCAL, cas a datum prihlasenia sa nam vytvori automaticky.
                    logLogin($pdo, (int)$row['id'], 'LOCAL'); //samotna funkcia je deklarovana v utils.php

                    // Presmeruj pouzivatela na stranku s obsahom pre prihlasenych
                    header("location: restricted.php");
                    exit;
                    }else {
                        $errors = "Neplatný 2FA kód.";
                    }                                        
            } else {
                $errors = "Nesprávne meno alebo heslo.";
            }
        } else {
            $errors = "Nesprávne meno alebo heslo.";
        }
    } else {
        $errors = "Chyba prihlásenia";
    }

    unset($stmt);
    unset($pdo);
}
?>

<!DOCTYPE html>
<html lang="sk">
<head>
    <meta charset="UTF-8">
    <title>CSV Upload</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/main.css">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark mb-4">
    <div class="container">
        <a class="navbar-brand" href="index.php">Olympijské hry</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto">
                <?php if (isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="restricted.php">Profil</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="admin.php">Olympijské hry (CSV)</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link btn btn-danger btn-sm ms-lg-3 text-white" href="logout.php">Odhlásiť sa</a>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link" href="login.php">Prihlásenie</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="register.php">Registrácia</a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<div class="container container-main">
    </div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>


<div class="container">
    <div class="custom-card">
        <h2 class="text-center mb-4">Prihlásenie</h2>
        
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger"><?php echo $errors; ?></div>
        <?php endif; ?>

        <form action="" method="post">
            <div class="mb-3">
                <label for="email" class="form-label">E-Mail</label>
                <input type="email" name="email" class="form-control" id="email" required>
            </div>
            
            <div class="mb-3">
                <label for="password" class="form-label">Heslo</label>
                <input type="password" name="password" class="form-control" id="password" required>
            </div>

            <div class="mb-3">
                <label for="totp" class="form-label">Kód pre 2FA (6 číslic)</label>
                <input type="text" name="totp" class="form-control" id="totp" placeholder="000 000" required>
            </div>

            <button type="submit" class="btn btn-primary">Prihlásiť sa</button>
            
            <div class="text-center mt-3">
                <a href="forgot_password.php" class="small">Zabudli ste heslo?</a>
            </div>

            <p>Nemáte vytvorené konto? <a href="register.php">Zaregistrujte sa tu.</a></p>
        </form>
    </div>
</div>
</main>
</body>
</html>