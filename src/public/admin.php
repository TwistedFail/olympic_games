<?php

use Symfony\Component\Console\Output\NullOutput;
session_start();
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: login.php");
    exit;
}
require_once(__DIR__ . '/../config.php');
require_once(__DIR__ . '/utils.php');

$pdo = connectDatabase($hostname, $database, $username, $password);
$message = "";
$error = "";
function parseCsvToAssocArray(string $filePath, string $delimiter = ";"): array
{
    $result = [];
    //kontrola, ci subor na danej ceste existuje.
    if (!file_exists($filePath) || !is_readable($filePath)) {
        return $result; 
    }

    $handle = fopen($filePath, 'r');
    //kontrola, ci sa subor podarilo otvorit.
    if ($handle === false) {
        return $result;
    }
    $headers = fgetcsv($handle, 0, $delimiter); // Nacitanie hlavicky - prveho riadku suboru. Nazvy v hlavicke sa pouziju ako kluce asoc. pola.
    // kontrola, ak hlavicka neexistuje.
    if ($headers) {
        // ODSTRÁNI skryté znaky a medzery z názvov stĺpcov
        $headers = array_map(function($h) {
            return strtolower(trim(preg_replace('/[\x00-\x1F\x80-\xFF]/', '', $h)));
        }, $headers);
    }

    // Parsovanie riadkov
    while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
        if (count($row) === count($headers)) {
            $data[] = array_combine($headers, $row);
        }
    }

    // Korektne ukoncenie prace so suborom a vratenie spracovanych dat.
    fclose($handle);
    return $data;
}

function insertCountry(PDO $pdo, string $name, ?string $code = null): int {
    $sql = "INSERT INTO countries (name, code) VALUES (:name, :code)";
    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ':name' => $name,
        ':code' => $code
    ]);

    return (int) $pdo->lastInsertId();
}

function insertOlympicGames(PDO $pdo, int $year, string $type, string $city, int $countryId): int {
    // Kontrola, ci argument type splna podmienky ENUM typu (LOH,ZOH)
    if (!in_array($type, ['LOH', 'ZOH'])) {
        die("Chyba: Typ hier musí byť LOH alebo ZOH.");
    }

    $sql = "INSERT INTO olympic_games (year, type, city, country_id) VALUES (:year, :type, :city, :country_id)";
    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ':year' => $year,
        ':type' => $type,
        ':city' => $city,
        ':country_id' => $countryId
    ]);

    return (int) $pdo->lastInsertId();
}

function insertAthlete(
    PDO $pdo,
    string $firstName,
    string $lastName,
    ?string $birthDay = null,
    ?string $birthPlace = null,
    ?int $birthCountryId = null,
    ?string $deathDay = null,
    ?string $deathPlace = null,
    ?int $deathCountryId = null
): int {
    // pred vlozenim skontrolujeme, ci uz neexistuje zhodny zaznam
    if ($birthDay !== null) {
        $checkSql = "SELECT id FROM athletes
                     WHERE first_name = :first_name
                       AND last_name = :last_name
                       AND birth_day = :birth_day
                     LIMIT 1";
        $checkStmt = $pdo->prepare($checkSql);
        $checkStmt->execute([
            ':first_name' => $firstName,
            ':last_name'  => $lastName,
            ':birth_day'  => $birthDay
        ]);
    } else {
        // porovnanie NULL hodnoty osobitne, lebo v SQL sa NULL = NULL nerovna
        $checkSql = "SELECT id FROM athletes
                     WHERE first_name = :first_name
                       AND last_name = :last_name
                       AND birth_day IS NULL
                     LIMIT 1";
        $checkStmt = $pdo->prepare($checkSql);
        $checkStmt->execute([
            ':first_name' => $firstName,
            ':last_name'  => $lastName
        ]);
    }
    $existingId = $checkStmt->fetchColumn();
    if ($existingId) {
        // uz existuje, vratime jeho id a nedame duplicitny vklad
        return (int) $existingId;
    }

    $sql = "INSERT INTO athletes
            (first_name, last_name, birth_day, birth_place, birth_country_id,
             death_day, death_place, death_country_id)
            VALUES
            (:first_name, :last_name, :birth_day, :birth_place, :birth_country_id,
             :death_day, :death_place, :death_country_id)";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ':first_name' => $firstName,
        ':last_name' => $lastName,
        ':birth_day' => $birthDay,
        ':birth_place' => $birthPlace,
        ':birth_country_id' => $birthCountryId,
        // Ak je dátum prázdny, pošle sa NULL
        ':death_day' => !empty($deathDay) ? $deathDay : null,
        ':death_place' => !empty($deathPlace) ? $deathPlace : null,
        ':death_country_id' => !empty($deathCountryId) ? $deathCountryId : null
    ]);

    return (int) $pdo->lastInsertId();
}

function getOrCreateCountry(PDO $pdo, string $name): int {
    // Najprv najdi, ci krajina s danym nazvom uz existuje.
    $stmt = $pdo->prepare("SELECT id FROM countries WHERE name = :name LIMIT 1");
    $stmt->execute([':name' => $name]);
    $id = $stmt->fetchColumn();

    // Ak existuje, vrat jej ID
    if ($id) {
        return (int) $id;
    }

    // Ak neexistuje, vloz novy zaznam a vrat jeho ID.
    $stmt = $pdo->prepare("INSERT INTO countries (name, code) VALUES (:name, NULL)");
    $stmt->execute([':name' => $name]);
    return (int) $pdo->lastInsertId();
}

function getOrCreateGames(PDO $pdo, int $year, string $type, string $city, int $countryId): int {
    // Najdi OH, podla roku konania a typu - kedze sme ich definovali ako UNIQUE
    $stmt = $pdo->prepare("SELECT id FROM olympic_games WHERE year = :year AND type = :type LIMIT 1");
    $stmt->execute([
        ':year' => $year,
        ':type' => $type
    ]);
    $id = $stmt->fetchColumn();

    // Ak existuje, vrat ID.
    if ($id) {
        return (int) $id;
    }

    // kontrola, ci argument type splna podmienky ENUM typu (LOH,ZOH)
    if (!in_array($type, ['LOH', 'ZOH'])) {
        die("Chyba: Typ hier musí byť LOH alebo ZOH.");
    }

    // Ak neexistuje, vytvor novy zaznam.
    $stmt = $pdo->prepare("INSERT INTO olympic_games (year, type, city, country_id) VALUES (:year, :type, :city, :country_id)");
    $stmt->execute([
        ':year' => $year,
        ':type' => $type,
        ':city' => $city,
        ':country_id' => $countryId
    ]);

    // Vrat ID novovytvoreneho zaznamu.
    return (int) $pdo->lastInsertId();
}
$data = []; // Definicia premennej pre ukladanie obsahu csv

// Ak bol odoslany formular, a vo formulari sa nachadza subor s klucom csv_file, spracujeme ho.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['csv_file'])) {

    $file = $_FILES['csv_file'];  // Ziskame subor zo superglobal pola
    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);  // Zistime pripomu suboru...

    if (strtolower($ext) !== 'csv') {  // ...a skontrolujeme, ci ide o csv subor.
        die("Povolené sú iba CSV súbory.");  // Ak nie, skript sa ukonci.
    }

    if ($file['error'] === 0) {  // Ak bol subor nacitany bez chyby...
        $data = parseCsvToAssocArray($file['tmp_name'], ";");  // ...spracujeme ho pomocou funkcie.
    }
}

// --- LOGIKA PRE VYMAZANIE ÚDAJOV
if (isset($_POST['delete_all_data'])) {
    try {
        // Musíme vypnúť kontrolu kľúčov, aby sme mohli vymazať prepojené tabuľky
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 0;");
        $pdo->exec("TRUNCATE TABLE placements;");
        $pdo->exec("TRUNCATE TABLE athletes;");
        $pdo->exec("TRUNCATE TABLE olympic_games;");
        $pdo->exec("TRUNCATE TABLE countries;");
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 1;");
        $message = "Všetky údaje boli úspešne odstránené z databázy.";
    } catch (PDOException $e) {
        $error = "Chyba pri mazaní: " . $e->getMessage();
    }
}

// --- LOGIKA PRE IMPORT
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['csv_file'])) {
    $file = $_FILES['csv_file'];
    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);

    if (strtolower($ext) === 'csv' && $file['error'] === 0) {
        $data = parseCsvToAssocArray($file['tmp_name'], ";");

        if (!empty($data)) {
            try {
                $pdo->beginTransaction(); // Bezpečnejšie spracovanie v transakcii
                foreach ($data as $row) {
                    $birthCountryId = !empty($row['birth_country']) ? getOrCreateCountry($pdo, $row['birth_country']) : null;
                    $deathCountryId = !empty($row['death_country']) ? getOrCreateCountry($pdo, $row['death_country']) : null;
                    $ohCountryId = getOrCreateCountry($pdo, $row['oh_country']);

                    $ohId = getOrCreateGames($pdo, (int)$row['oh_year'], $row['oh_type'], $row['oh_city'], $ohCountryId);

                    $athleteId = insertAthlete(
                        $pdo, 
                        $row['name'], 
                        $row['surname'], 
                        date('Y-m-d', strtotime($row['birth_day'])), 
                        $row['birth_place'], 
                        $birthCountryId,
                        !empty($row['death_day']) ? date('Y-m-d', strtotime($row['death_day'])) : null,
                        $row['death_place'], 
                        $deathCountryId
                    );

                    $sql = "INSERT INTO placements (athlete_id, og_id, placing, discipline) VALUES (?, ?, ?, ?)";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([$athleteId, $ohId, $row['placing'] ?? null, $row['discipline']]);
                }
                $pdo->commit();
                $message = "Import bol úspešne dokončený.";
            } catch (Exception $e) {
                $pdo->rollBack();
                $error = "Chyba pri importe: " . $e->getMessage();
            }
        }
    } else {
        $error = "Neplatný súbor. Prosím nahrajte CSV.";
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
                    <li class="nav-item"><a class="nav-link" href="index.php">Prehľad</a></li></li>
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

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<div class="container">
    <div class="custom-card text-center shadow-sm">
        <h3 class="mb-4">Správa Olympijských hier</h3>
        <p class="text-muted mb-4">Nahrajte CSV súbor so zoznamom športovcov a výsledkov.</p>
        
        <form method="POST" enctype="multipart/form-data" class="text-start">

            <div class="mb-4 text-center">
                <label for="csv_file" class="form-label d-block fw-bold">Vybrať CSV súbor</label>
                <input type="file" name="csv_file" id="csv_file" class="form-control mx-auto" style="max-width: 350px;" accept=".csv" required>
            </div>
            
            <div class="text-center">
                <button type="submit" class="btn btn-primary px-5 py-2">
                    <i class="bi bi-upload"></i> Spracovať a nahrať
                </button>
            </div>
        </form>

        <hr>
            <div class="text-center mt-3">
                <p class="text-muted small">Pozor: Táto akcia nenávratne vymaže všetkých športovcov, krajiny a výsledky.</p>
                <form method="POST">
                    <button type="submit" name="delete_all_data" class="btn btn-outline-danger px-4">
                        <i class="bi bi-trash"></i> Vymazať celú databázu
                    </button>
                </form>
            </div>
    </div>

    <div class="container mt-3">
        <?php if (!empty($message)): ?>
            <div class="alert alert-success"><?php echo $message; ?></div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
    </div>
    
    <?php if (!empty($data)): ?>
        <div class="mt-5">
            <h4 class="mb-3">Náhľad spracovaných dát</h4>
            <div class="table-responsive bg-white p-3 rounded shadow-sm">
                <table class="table table-hover table-striped align-middle">
                    <thead class="table-dark">
                        <tr>
                            <?php foreach (array_keys($data[0]) as $header): ?>
                                <th><?php echo htmlspecialchars($header); ?></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($data as $row): ?>
                            <tr>
                                <?php foreach ($row as $cell): ?>
                                    <td><?php echo htmlspecialchars($cell); ?></td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

    
</div>
</body>
</html>