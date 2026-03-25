<?php
require_once __DIR__ . "/../config.php";
require_once __DIR__ . "/utils.php";

$pdo = connectDatabase($hostname, $database, $username, $password);
$message = "";
$error = "";
$user_found = false;

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST['email'];

    //Overenie, či používateľ existuje
    if (isset($_POST['check_email'])) {
        if (userExist($pdo, $email)) {
            $user_found = true;
            // E-mail uložíme do skrytého poľa v ďalšom kroku
        } else {
            $error = "Používateľ s týmto e-mailom neexistuje.";
        }
    }

    //Samotná zmena hesla
    if (isset($_POST['reset_password'])) {
        $new_password = $_POST['password'];
        $confirm_password = $_POST['password_confirm'];

        if (strlen($new_password) < 8) {
            $error = "Nové heslo musí mať aspoň 8 znakov.";
            $user_found = true; // Musíme ostať na formulári pre heslo
        } elseif ($new_password !== $confirm_password) {
            $error = "Heslá sa nezhodujú.";
            $user_found = true;
        } else {
            // Zahashujeme nové heslo
            $hashed_password = password_hash($new_password, PASSWORD_ARGON2ID);
            
            $sql = "UPDATE user_accounts SET password_hash = :pw WHERE email = :email";
            $stmt = $pdo->prepare($sql);
            $stmt->bindParam(":pw", $hashed_password, PDO::PARAM_STR);
            $stmt->bindParam(":email", $email, PDO::PARAM_STR);

            if ($stmt->execute()) {
                $message = "Heslo bolo úspešne zmenené. Teraz sa môžete <a href='login.php'>prihlásiť</a>.";
            } else {
                $error = "Chyba pri aktualizácii databázy.";
            }
        }
    }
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
        <h2 class="text-center mb-4">Reset hesla</h2>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>

        <?php if (!empty($message)): ?>
            <div class="alert alert-success"><?php echo $message; ?></div>
            <div class="text-center">
                <a href="login.php" class="btn btn-primary">Späť na prihlásenie</a>
            </div>
        <?php endif; ?>

        <?php if (!$user_found && empty($message)): ?>
            <form method="post">
                <p class="text-muted text-center">Zadajte svoj e-mail pre overenie účtu.</p>
                <div class="mb-3">
                    <label for="email" class="form-label">E-mail</label>
                    <input type="email" name="email" class="form-control" id="email" required>
                </div>
                <button type="submit" name="check_email" class="btn btn-primary">Overiť používateľa</button>
                <div class="text-center mt-3">
                    <a href="login.php">Naspäť na prihlásenie</a>
                </div>
            </form>

        <?php elseif ($user_found && empty($message)): ?>
            <form method="post">
                <div class="alert alert-info">Používateľ <strong><?php echo htmlspecialchars($email); ?></strong> bol nájdený.</div>
                
                <input type="hidden" name="email" value="<?php echo htmlspecialchars($email); ?>">

                <div class="mb-3">
                    <label for="password" class="form-label">Nové heslo</label>
                    <input type="password" name="password" class="form-control" id="password" required>
                </div>

                <div class="mb-3">
                    <label for="password_confirm" class="form-label">Zopakujte nové heslo</label>
                    <input type="password" name="password_confirm" class="form-control" id="password_confirm" required>
                </div>

                <button type="submit" name="reset_password" class="btn btn-primary">Zmeniť heslo</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
</body>
</html>