<!DOCTYPE html>
<?php

session_start();

require_once __DIR__.'/includes/produkty.php';
$tytul = 'Sklepik Komputerowy - Katalog PHP';
$grupa = 'GR-13';
$bledy = [];
$bledyFiltra = null;
$stan = ['id' => null, 'ilosc' => null];

$filtr = 'all';
if ($_SERVER['REQUEST_METHOD'] === 'GET' && array_key_exists('kategoria', $_GET)) {
    $kandydat = $_GET['kategoria'];
    if(!is_string($kandydat)) {
        $bledyFiltra = 'Nieprawidłowy parametr dla filtra';
    } else {
        $dozwolone = ['all', 'ksiazki', 'akcesoria'];
        if(in_array($kandydat, $dozwolone, true)) {
            $filtr = $kandydat;
        } else {
            $bledyFiltra = 'Nieznana kategoria';
        }
    }
}

if($_SERVER['REQUEST_METHOD'] === 'POST') {
    $produktRaw = $_POST['produkt'] ?? null;
    $iloscRaw = $_POST['ilosc'] ?? null;

    $produktId = filter_var(
        $produktRaw,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );
    $ilosc = filter_var(
        $iloscRaw,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1, 'max_range' => 5]]
    );

    if($produktId === false || $produktId === null) {
        $bledy['produkt'] = 'Wybierz istniejący produkt';
    }
    if($ilosc === false || $ilosc === null) {
        $bledy['ilosc'] = 'Ilość musi być liczbą całkowitą od 1 do 5.';
    }

    $znaleziony = null;
    if($produktId !== false && $produktId !== null) {
        foreach($prod as $p) {
            if($p['id'] === $produktId) {
                $znaleziony = $p;
                break;
            }
        }
        if($znaleziony === null) {
            $bledy['produkt'] = 'Produkt o podanym id nie istnieje';
        }
    }
    if($znaleziony !== null && is_int($ilosc)) {
        if($ilosc > $znaleziony['stan']) {
            $bledy['ilosc'] = "Ilość przekracza stan magazynowy (".$znaleziony['stan'].').';
        }
    }
    if(empty($bledy)) {
        $_SESSION['ostatni_wybor'] = [
            'id' => $produktId,
            'ilosc' => $ilosc
        ];
        header('Location: lab4.php', true, 303);
        exit;
    } else {
        http_response_code(400);
    }
}

include __DIR__.'/includes/naglowek.php';

function etykietaKategorii(string $kod):string {
    switch ($kod) {
        case 'ksiazki':
            return 'Książki';
        case 'akcesoria':
            return 'Akcesoria';
        default:
            return 'Inne';
    }
}
?>
<html lang="pl" data-theme="light"  id="html">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($tytul, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="css/style.css">
    <script src="js/main.js" defer></script>
</head>
<body>
    <main class="kontener">
        <p>Grupa: <?php echo htmlspecialchars($grupa, ENT_QUOTES, 'UTF-8') ?></p>

        <?php 
        if (isset($_SESSION['ostatni_wybor'])):
            $w = $_SESSION['ostatni_wybor'];
            $nazwaWyboru = '';
            foreach($prod as $p) {
                if ($p['id'] === $w['id']) {
                    $nazwaWyboru = $p['nazwa'];
                    break;
                }
            }
        ?>
        <p>Ostatni wybór:
        <?php echo htmlspecialchars($nazwaWyboru, ENT_QUOTES, 'UTF-8'); ?>
        - ilość: <?php echo (int) $w['ilosc']; ?>
        </p>
        <?php else: ?>
            <p>Nie zapisano jeszcze żadnego wyboru.</p>
        <?php endif; ?>
        <form action="lab4.php" method="get">
            <label for="kategoria">Kategoria:</label>
            <select name="kategoria" id="kategoria">
                <?php foreach (['all', 'ksiazki', 'akcesoria'] as $opcje): ?>
                    <option value="<?php echo $opcje; ?>" <?php echo $filtr === $opcje ? 'selected' : ''; ?>>
                        <?php echo etykietaKategorii($opcje === 'all' ? '' : $opcje) ?: 'all'; ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button class="przycisk" type="submit">Filtruj</button>
        </form>
        <?php if($bledyFiltra !== null): ?>
            <p><?php echo htmlspecialchars($bledyFiltra, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>

        <h2>Katalog</h2>
        <?php
        $stanText = '';
        $i = 0;
        $n = count($prod);
        while ($i < $n):
            $p = $prod[$i];
            $i++;
            if ($filtr !== 'all' && $p['kategoria'] !== $filtr) {
                continue;
            }
            if ($p['stan'] === 0) {
                $stanText = 'Niedostępny';
            } elseif ($p['stan'] <= 5) {
                $stanText = 'Niski stan';
            } else {
                $stanText = 'Dostępny';
            }
        ?>
        <div>
            <?php echo htmlspecialchars($p['nazwa'], ENT_QUOTES, 'UTF-8'); ?>
            - <?php echo htmlspecialchars(etykietaKategorii($p['kategoria']), ENT_QUOTES, 'UTF-8'); ?>
            - stan: <?php echo (int) $p['stan']; ?> (<?php echo $stanText; ?>)
        </div>
        <?php endwhile; ?>
        <h2>Zamówienie</h2>
        <form action="lab4.php" method="post">
            <label for="produkt">Produkt:</label>
            <select name="produkt" id="produkt">
                <?php foreach ($prod as $p): ?>
                    <option value="<?php echo (int) $p['id']; ?>">
                        <?php echo htmlspecialchars($p['nazwa'], ENT_QUOTES, 'UTF-8'); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($bledy['produkt'])): ?>
                <span><?php echo htmlspecialchars($bledy['produkt'], ENT_QUOTES, 'UTF-8'); ?></span>
            <?php endif; ?>
            <label for="ilosc">Ilość</label>
            <select name="ilosc" id="ilosc">
                <?php for($k = 1; $k <= 5; $k++): ?>
                <option value="<?php echo $k; ?>"><?php echo $k; ?></option>
                <?php endfor; ?>
            </select>
            <?php if (isset($bledy['ilosc'])): ?>
                <span><?php echo htmlspecialchars($bledy['ilosc'], ENT_QUOTES, 'UTF-8'); ?></span>
            <?php endif; ?>
            <button class="przycisk" type="submit">Zapisz wybór</button>
        </form>
    </main>
</body>
</html>