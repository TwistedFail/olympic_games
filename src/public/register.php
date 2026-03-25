<?php
session_start();
if (isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true) {
    header("location: index.php");
    exit;
}

require_once __DIR__ . '/../config.php';  // Pripojenie konfiguracneho suboru s pripojenim na DB
require_once __DIR__ . '/utils.php';  // Externy subor s funkciami isEmpty, userExist a pod...
require_once __DIR__ . '/../vendor/autoload.php';  // Nacitanie kniznice

use RobThree\Auth\Providers\Qr\BaconQrCodeProvider;  // Cesta pre triedu providera generatora QR kodu.
use RobThree\Auth\TwoFactorAuth;  // Cesta pre triedu generovania 2FA kodu.

$pdo = connectDatabase($hostname, $database, $username, $password);

// Inicializácia premenných, aby PHP "nefrfľalo"
$errors = "";
$reg_status = "";


if ($_SERVER["REQUEST_METHOD"] == "POST") {  
    // Ak bol odoslany formular - tzn. bol urobeny HTTP POST Request na tento skript...
    
    // Validacia zadania e-mailu
    if (isEmpty($_POST['email']) === true) {
        $errors .= "Nevyplnený e-mail.\n";
    }
    // TODO: validacia, zi pouzivatel zadal e-mail v korektnom formate
    elseif (isValidEmail($_POST['email']) === false) {
        $errors .= "Neplatný formát e-mailu.\n";
    }
   
    // Validacia, ci pouzivatel v DB existuje - kontrolujeme stlpec e-mail, ktory sme si zadali ako UNIQUE.
    if (userExist($pdo, $_POST['email']) === true) {
        $errors .= "Používateľ s týmto e-mailom už existuje.\n";
        //die();
    }

    // Valiadacia zadania mena a priezviska
    if (isEmpty($_POST['first_name']) === true) {
        $errors .= "Nevyplnené meno.\n";
    } elseif (isEmpty($_POST['last_name']) === true) {
        $errors .= "Nevyplnené priezvisko.\n";
    }else {
        // TODO: Implementujte validaciu dlzky mena a priezviska na zaklade dlzky, ktoru ste definovali pre stlpce v DB
        if (!isValidLength($_POST['first_name'], 2, 100)) {
            $errors .= "Meno musí mať 2 až 100 znakov.\n";
        }
        if (!isValidLength($_POST["last_name"], 2,100)) {
            $errors .= "Priezvisko musí mať 2 až 100 znakov.\n";
        }
        // TODO: Implementujte validaciu, ci meno a priezvisko obsahuje iba povolene znaky
        if (!isAlpha($_POST['first_name'])) {
            $errors .= "Meno môže obsahovať iba písmená.\n";
        }
        if (!isAlpha($_POST['last_name'])) {
            $errors .= "Priezvisko môže obsahovať iba písmená.\n";
        }
    }

    
    // Validacia hesla
    if (isEmpty($_POST['password']) === true) {
        $errors .= "Nevyplnené heslo.\n";
    }
    else{
        // TODO: Implementujte validaciu kontroly opakovane zadaneho hesla - kontrola, ci $_POST['password'] a $_POST['password_repeat'] su rovnake retazce.
        if ($_POST['password'] !== $_POST['password_repeat']) {
            $errors .= "Heslá sa nezhodujú.\n";
        }
        // TODO: Osetrite a validujte vstupy pouzivatela
        if (strlen($_POST["password"]) < 8) {
            $errors .= "Heslo musí mať aspoň 8 znakov.\n";
        }
    }

    
    

    if (empty($errors)) {

       $stmt = $pdo->prepare(
    "INSERT INTO user_accounts (first_name, last_name, email, password_hash, tfa_secret) 
            VALUES (:first_name, :last_name, :email, :password_hash, :tfa_secret)"
        );

        $pw_hash = password_hash($_POST['password'], PASSWORD_ARGON2ID);

        // Vytvorenie 2FA kodu a konstruktora kniznice pre QR kod.
        // Pripadne zmeny alebo personalizaciu pozri: https://robthree.github.io/TwoFactorAuth/
        $tfa = new TwoFactorAuth(new BaconQrCodeProvider(4, '#ffffff', '#000000', 'svg')); 
        $user_secret = $tfa->createSecret(); // Vygenerovanie kodu, ktory sa ulozi do databazy.
        // Vygenerovanie QR kodu pre naskenovanie mob. aplikaciou pre TOTP, napr. Google Authenticator a pod.
        $qr_code = $tfa->getQRCodeImageAsDataUri('Olympic Games APP', $user_secret);

        $stmt->bindParam(":first_name", $_POST['first_name'], PDO::PARAM_STR);
        $stmt->bindParam(":last_name", $_POST['last_name'], PDO::PARAM_STR);
        $stmt->bindParam(":email", $_POST['email'], PDO::PARAM_STR);
        $stmt->bindParam(":password_hash", $pw_hash, PDO::PARAM_STR);
        $stmt->bindParam(":tfa_secret", $user_secret, PDO::PARAM_STR);

        if ($stmt->execute()) {
            $reg_status = "Registracia prebehla uspesne.";
        } else {
            $reg_status = "Chyba pri registracii.";
        }

        unset($stmt);
    }
    unset($pdo);
}

?>

<!doctype html>
<html lang="sk">
<head>
    <meta charset="UTF-8">
    <title>Registrácia</title>
</head>
<body>

<?php if (!empty($errors)): ?>
    <div style="color: red; white-space: pre-line;"><?php echo $errors; ?></div>
<?php endif; ?>

<?php if (!empty($reg_status)): ?>
    <div style="color: green;"><?php echo $reg_status; ?></div>
<?php endif; ?>

<!-- HTML kod stranky s formularom -->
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
        <h2 class="text-center mb-4">Registrácia</h2>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger" style="white-space: pre-line;"><?php echo $errors; ?></div>
        <?php endif; ?>

        <?php if (!empty($reg_status)): ?>
            <div class="alert alert-success"><?php echo $reg_status; ?></div>
        <?php endif; ?>

        <?php if (!isset($qr_code)): ?>
            <form method="post" class="needs-validation" novalidate>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="firstname" class="form-label">Meno</label>
                        <input type="text" name="first_name" class="form-control" id="firstname" placeholder="John" required minlength="2" maxlength="100" pattern="[A-Za-zÁ-ž ]+">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="lastname" class="form-label">Priezvisko</label>
                        <input type="text" name="last_name" class="form-control" id="lastname" placeholder="Doe" required minlength="2" maxlength="100" pattern="[A-Za-zÁ-ž ]+">
                    </div>
                </div>

                <div class="mb-3">
                    <label for="email" class="form-label">E-mail</label>
                    <input type="email" name="email" class="form-control" id="email" placeholder="johndoe@example.com" required pattern="[a-z0-9._%+-]+@[a-z0-9.-]+\.[a-z]{2,}$">
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label">Heslo</label>
                    <input type="password" name="password" class="form-control" id="password" required minlength="8">
                </div>

                <div class="mb-3">
                    <label for="password_repeat" class="form-label">Heslo znova</label>
                    <input type="password" name="password_repeat" class="form-control" id="password_repeat" required minlength="8">
                </div>

                <button type="submit" class="btn btn-primary">Vytvoriť konto</button>
                <p class="text-center mt-3">Už máte konto? <a href="login.php">Prihláste sa</a></p>
            </form>
        <?php else: ?>
            <div class="text-center">
                <div class="alert alert-info">Registrácia úspešná! Nastavte si 2FA:</div>
                <p>Zadajte kód: <code><?php echo $user_secret; ?></code></p>
                <p>alebo naskenujte QR kód:</p>
                <img src="<?php echo $qr_code; ?>" alt="QR kód" class="img-fluid mb-3" style="max-width: 200px;">
                <br>
                <a href="login.php" class="btn btn-success">Pokračovať na prihlásenie</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
 <?php
    if (isset($qr_code)) {
        // Ak sme po uspesnej registracii vygenerovali QR kod, zobrazime ho na stranke
        $message = '<p>Zadajte kód: ' . $user_secret . ' do aplikácie pre 2FA</p>';
        $message .= '<p>alebo naskenujte QR kód:<br><img src="' . $qr_code . '" alt="qr kod pre aplikaciu authenticator"></p>';
        echo $message;
        echo '<p>Teraz sa môžete prihlásiť: <a href="login.php">Login stránka</a></p>';
    }
?>
</body>
<script>
(() => {
  'use strict'
  const forms = document.querySelectorAll('.needs-validation')
  Array.from(forms).forEach(form => {
    form.addEventListener('submit', event => {
      if (!form.checkValidity()) {
        event.preventDefault()
        event.stopPropagation()
      }
      form.classList.add('was-validated')
    }, false)
  })
})()
</script>

</html>