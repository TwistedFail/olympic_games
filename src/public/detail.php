<?php
session_start();
require_once(__DIR__ . '/../config.php');
require_once(__DIR__ . '/utils.php');

$pdo = connectDatabase($hostname, $database, $username, $password);

$athleteId = $_GET['id'] ?? null;

if (!$athleteId) {
    header("Location: index.php");
    exit;
}

// 1. Získame základné údaje o športovcovi + názvy krajín narodenia/úmrtia
$sqlAthlete = "SELECT a.*, 
                cb.name as birth_country_name, 
                cd.name as death_country_name 
               FROM athletes a
               LEFT JOIN countries cb ON a.birth_country_id = cb.id
               LEFT JOIN countries cd ON a.death_country_id = cd.id
               WHERE a.id = ?";
$stmt = $pdo->prepare($sqlAthlete);
$stmt->execute([$athleteId]);
$athlete = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$athlete) {
    die("Športovec sa nenašiel.");
}

// 2. Získame všetky jeho umiestnenia na OH
$sqlPlacements = "SELECT p.*, og.year, og.city, og.type, c.name as country_name
                  FROM placements p
                  JOIN olympic_games og ON p.og_id = og.id
                  JOIN countries c ON og.country_id = c.id
                  WHERE p.athlete_id = ?
                  ORDER BY og.year DESC";
$stmt = $pdo->prepare($sqlPlacements);
$stmt->execute([$athleteId]);
$placements = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="sk">
<head>
    <meta charset="UTF-8">
    <title>Detail: <?= htmlspecialchars($athlete['first_name'] . ' ' . $athlete['last_name']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/main.css">
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
    <div class="container">
        <a class="navbar-brand" href="index.php">Olympijské hry</a>
        <div class="collapse navbar-collapse">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item"><a class="nav-link" href="index.php">Späť na prehľad</a></li>
            </ul>
        </div>
    </div>
</nav>

<div class="container">
    <div class="row">
        <div class="col-md-4">
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">Osobné údaje</h5>
                </div>
                <div class="card-body">
                    <p><strong>Meno:</strong> <?= htmlspecialchars($athlete['first_name'] . ' ' . $athlete['last_name']) ?></p>
                    <p><strong>Narodený/á:</strong> <br>
                       <?= $athlete['birth_day'] ? date('d.m.Y', strtotime($athlete['birth_day'])) : '-' ?>, 
                       <?= htmlspecialchars($athlete['birth_place']) ?> 
                       (<?= htmlspecialchars($athlete['birth_country_name'] ?? '-') ?>)
                    </p>
                    
                    <?php if ($athlete['death_day']): ?>
                    <p><strong>Zomrel/a:</strong> <br>
                       <?= date('d.m.Y', strtotime($athlete['death_day'])) ?>, 
                       <?= htmlspecialchars($athlete['death_place']) ?> 
                       (<?= htmlspecialchars($athlete['death_country_name'] ?? '-') ?>)
                    </p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-md-8">
            <div class="card shadow-sm">
                <div class="card-header bg-dark text-white">
                    <h5 class="mb-0">Všetky olympijské výsledky</h5>
                </div>
                <div class="card-body p-0">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Rok</th>
                                <th>Mesto (Typ)</th>
                                <th>Disciplína</th>
                                <th>Umiestnenie</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($placements as $p): ?>
                            <tr>
                                <td><?= htmlspecialchars($p['year']) ?></td>
                                <td><?= htmlspecialchars($p['city']) ?> (<?= htmlspecialchars($p['type']) ?>)</td>
                                <td><?= htmlspecialchars($p['discipline']) ?></td>
                                <td>
                                    <span class="badge <?= $p['placing'] == 1 ? 'bg-warning text-dark' : 'bg-secondary' ?>">
                                        <?= htmlspecialchars((string)($p['placing'] ?? '')) ?>. miesto
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>