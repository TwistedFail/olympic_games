<?php
session_start(); 
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("Location: login.php");
    exit;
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

        <?php if (isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true): ?>
            <span class="navbar-text ms-3 d-none d-lg-inline-block text-white-50">
                Prihlásený: <strong><?php echo htmlspecialchars($_SESSION['full_name']); ?></strong>
            </span>
        <?php endif; ?>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto">
                <?php if (isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true): ?>
                    <li class="nav-item"><a class="nav-link" href="index.php">Prehľad</a></li>
                    <li class="nav-item">
                        <a class="nav-link" href="restricted.php">Profil</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="admin.php">Import</a>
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

<div class="container">
    <div class="custom-card shadow-sm" style="max-width: 600px;">
        <div class="text-center mb-4">
            <div class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center mb-3" style="width: 80px; height: 80px; font-size: 2rem; font-weight: bold;">
                <?php echo strtoupper(substr($_SESSION['full_name'], 0, 1)); ?>
            </div>
            <h2 class="mb-1"><?php echo htmlspecialchars($_SESSION['full_name']); ?></h2>
            <p class="text-muted">Používateľský profil</p>
        </div>

        <div class="list-group list-group-flush border-top border-bottom mb-4">
            <div class="list-group-item d-flex justify-content-between align-items-center py-3">
                <span class="text-muted">E-mailová adresa:</span>
                <span class="fw-bold"><?php echo htmlspecialchars($_SESSION['email']); ?></span>
            </div>
            <div class="list-group-item d-flex justify-content-between align-items-center py-3">
                <span class="text-muted">Spôsob prihlásenia:</span>
                <span class="badge bg-info text-dark px-3">Lokálne údaje</span>
            </div>
            <div class="list-group-item d-flex justify-content-between align-items-center py-3">
                <span class="text-muted">Dátum vytvorenia konta:</span>
                <span class="fw-bold"><?php echo htmlspecialchars($_SESSION['created_at']); ?></span>
            </div>
        
        </div>
        

        <div class="d-grid gap-2">
            <a href="index.php" class="btn btn-outline-primary">Späť na úvod</a>
            <a href="logout.php" class="btn btn-danger">Odhlásiť sa</a>
        </div>
    </div>
    <div class="list-group-item d-flex justify-content-between align-items-center py-3">
    <span class="text-muted">Dátum vytvorenia konta:</span>
    <span class="fw-bold"><?php echo htmlspecialchars($_SESSION['created_at']); ?></span>
    
</div>
    
</div>


</body>

</html>