<?php
session_start();
// Ak premenna 'loggedin' neexistuje alebo nie je true, presmeruj na login
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: login.php");
    exit;
}
require_once(__DIR__ . '/../config.php');
require_once(__DIR__ . '/utils.php');

$pdo = connectDatabase($hostname, $database, $username, $password);

// 1. Logika pre filtre a zoradenie
$filterYear = $_GET['year'] ?? '';
$filterDiscipline = $_GET['discipline'] ?? '';
$sortBy = $_GET['sort'] ?? ''; 
$sortDir = intval($_GET['dir'] ?? 0);

// Získanie unikátnych hodnôt pre dropdowny
$years = $pdo->query("SELECT DISTINCT year FROM olympic_games ORDER BY year DESC")->fetchAll(PDO::FETCH_COLUMN);
$disciplines = $pdo->query("SELECT DISTINCT discipline FROM placements ORDER BY discipline ASC")->fetchAll(PDO::FETCH_COLUMN);

// Funkcia na prepínanie smeru (0 -> 1 -> 2 -> 0)
function getNextDir($currentCol, $clickedCol, $currentDir) {
    if ($currentCol !== $clickedCol) return 1;
    return ($currentDir + 1) % 3;
}

// Základný SQL dopyt
$sql = "SELECT a.id, a.first_name, a.last_name, og.year, c.name as country_name, p.discipline, p.placing 
        FROM athletes a
        JOIN placements p ON a.id = p.athlete_id
        JOIN olympic_games og ON p.og_id = og.id
        JOIN countries c ON og.country_id = c.id";

$params = [];
$where = [];

if ($filterYear) { $where[] = "og.year = ?"; $params[] = $filterYear; }
if ($filterDiscipline) { $where[] = "p.discipline = ?"; $params[] = $filterDiscipline; }

if ($where) { $sql .= " WHERE " . implode(" AND ", $where); }

// Zoradenie
if ($sortDir > 0) {
    $dir = ($sortDir == 1) ? "ASC" : "DESC";
    // Špeciálne poradie pre rok podľa zadania (najprv najnovšie)
    if ($sortBy == 'year') $dir = ($sortDir == 1) ? "DESC" : "ASC";
    
    if ($sortBy == 'last_name') $sql .= " ORDER BY a.last_name $dir";
    elseif ($sortBy == 'year') $sql .= " ORDER BY og.year $dir";
    elseif ($sortBy == 'discipline') $sql .= " ORDER BY p.discipline $dir";
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="sk">
<head>
    <meta charset="UTF-8">
    <title>Olympijské hry - Výsledky</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="assets/main.css">
</head>

<div id="cookie-banner" class="alert alert-dark text-center mb-0 fixed-bottom shadow-lg d-none" role="alert">
    <span>Táto stránka používa súbory cookies na zabezpečenie funkčnosti prihlasovania. </span>
    <button type="button" class="btn btn-primary btn-sm ms-3" onclick="acceptCookies()">Rozumiem</button>
</div>

<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
    <div class="container">
        <a class="navbar-brand" href="index.php">Olympijské hry</a>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto">
                <?php if (isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true): ?>
                    <li class="nav-item"><a class="nav-link" href="index.php">Prehľad</a></li>
                    <li class="nav-item"><a class="nav-link" href="restricted.php">Profil</a></li>
                    <li class="nav-item"><a class="nav-link" href="admin.php">Import</a></li>
                    <li class="nav-item"><a class="nav-link btn btn-danger btn-sm ms-lg-3 text-white" href="logout.php">Odhlásiť sa</a></li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link" href="login.php">Prihlásenie</a></li>
                    <li class="nav-item"><a class="nav-link" href="register.php">Registrácia</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<div class="container">
    <?php if (isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true): ?>
        <div class="alert alert-info">Vitaj, <strong><?= htmlspecialchars($_SESSION['full_name']) ?></strong>!</div>
    <?php endif; ?>

    <h3 class="mb-4">Zoznam olympijských víťazov</h3>

    <div class="row mb-4">
        <div class="col-md-4">
            <form method="GET">
                <select name="year" class="form-select" onchange="this.form.submit()">
                    <option value="">Všetky roky (Filter)</option>
                    <?php foreach ($years as $y): ?>
                        <option value="<?= $y ?>" <?= $filterYear == $y ? 'selected' : '' ?>><?= $y ?></option>
                    <?php endforeach; ?>
                </select>
                <input type="hidden" name="discipline" value="<?= htmlspecialchars($filterDiscipline) ?>">
            </form>
        </div>
        <div class="col-md-4">
            <form method="GET">
                <select name="discipline" class="form-select" onchange="this.form.submit()">
                    <option value="">Všetky disciplíny (Filter)</option>
                    <?php foreach ($disciplines as $d): ?>
                        <option value="<?= $d ?>" <?= $filterDiscipline == $d ? 'selected' : '' ?>><?= $d ?></option>
                    <?php endforeach; ?>
                </select>
                <input type="hidden" name="year" value="<?= htmlspecialchars($filterYear) ?>">
            </form>
        </div>
        <div class="col-md-2">
            <a href="index.php" class="btn btn-outline-secondary w-100">Reset</a>
        </div>
    </div>

    <div class="table-responsive shadow-sm">
        <table id="winnersTable" class="table table-bordered table-striped">
            <thead class="table-dark">
                <tr>
                    <th>Meno</th>
                    
                    <th>
                        <a href="?<?= http_build_query(array_merge($_GET, ['sort' => 'last_name', 'dir' => getNextDir($sortBy, 'last_name', $sortDir)])) ?>" class="text-white text-decoration-none">
                            Priezvisko <i class="bi bi-arrows-expand small"></i>
                        </a>
                    </th>
                    <?php if (!$filterYear): ?>
                    <th>
                        <a href="?<?= http_build_query(array_merge($_GET, ['sort' => 'year', 'dir' => getNextDir($sortBy, 'year', $sortDir)])) ?>" class="text-white text-decoration-none">
                            Rok <i class="bi bi-arrows-expand small"></i>
                        </a>
                    </th>
                    <?php endif; ?>
                    <?php if (!$filterDiscipline): ?>
                    <th>
                        <a href="?<?= http_build_query(array_merge($_GET, ['sort' => 'discipline', 'dir' => getNextDir($sortBy, 'discipline', $sortDir)])) ?>" class="text-white text-decoration-none">
                            Disciplína <i class="bi bi-arrows-expand small"></i>
                        </a>
                    </th>
                    <?php endif; ?>
                    <th>Krajina</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($results as $row): ?>
                <tr>
                    <td>
                        <a href="detail.php?id=<?= $row['id'] ?>">
                            <?= htmlspecialchars($row['first_name']) ?>
                        </a>
                    </td>
                    <td><?= htmlspecialchars($row['last_name']) ?></td>
                    <?php if (!$filterYear): ?><td><?= htmlspecialchars($row['year']) ?></td><?php endif; ?>
                    <?php if (!$filterDiscipline): ?><td><?= htmlspecialchars($row['discipline']) ?></td><?php endif; ?>
                    <td><?= htmlspecialchars($row['country_name']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script src="https://code.jquery.com/jquery-3.7.0.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>

<script>
$(document).ready(function () {
    $('#winnersTable').DataTable({
        "language": {
            "url": "https://cdn.datatables.net/plug-ins/1.13.6/i18n/sk.json" // Slovenčina
        },
        "pageLength": 10, // Predvolene 10 záznamov
        "lengthMenu": [[10, 20, 50, -1], [10, 20, 50, "Všetky"]] // Možnosť zobraziť všetko (-1)
    });
});
</script>

<script>
document.addEventListener("DOMContentLoaded", function() {
    // Skontrolujeme, či už používateľ súhlasil (či je v localStorage záznam)
    if (!localStorage.getItem("cookieConsent")) {
        // Ak nie, odstránime triedu 'd-none', čím banner zobrazíme
        document.getElementById("cookie-banner").classList.remove("d-none");
    }
});

function acceptCookies() {
    // Uložíme informáciu do prehliadača
    localStorage.setItem("cookieConsent", "true");
    // Schováme banner
    document.getElementById("cookie-banner").classList.add("d-none");
}

</script>
</body>
</html>