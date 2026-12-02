<!DOCTYPE html>

<?php

$kodBledu = null;
$strona = null;
$menu = [];
$tytul = 'BŁĄD';

$footer = 'sklep-demo v1.6;  Wykonał 181078, 100% Clanker Free';

require_once __DIR__.'/showpage.php';
$alias = 'glowna';
if (array_key_exists('idp', $_GET)) {
    $raw = $_GET['idp'];
    if (is_string($raw)) {
        if ($raw !== '') {
            $alias = $raw;
        }
    } else {
        $alias = null;
    }
}

if($alias !== null && !preg_match('/^[a-z0-9-]{1,20}$/', $alias)) {
    $alias = null;
}



if($alias !== null) {
    try {
        require_once __DIR__.'/cfg.php';
        
        $strona = PokazSubPage($pdo, $alias);

        $stmtMenu = $pdo->query(
            'SELECT alias, page_title
             FROM page_list
             WHERE status = 1
             ORDER BY id'
        );
        $menu = $stmtMenu->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        error_log('[lab6] '.$e->getMessage());
        http_response_code(500);
        $kodBledu = 500;
    }
}

if ($kodBledu === null) {
    if($strona === null) {
        http_response_code(404);
        $kodBledu = 404;
    } else {
        $tytul = $strona['page_title'];
    }
}


// $widoki = [
//     'glowna' => ['tytuł' => 'Katalog', 'plik' => 'glowna.html'],
//     'produkt' => ['tytuł' => 'Produkt', 'plik' => 'produkt.html'],
//     'kontakt' => ['tytuł' => 'Kontakt', 'plik' => 'kontakt.html'],
//     'filmy' => ['tytuł' => 'Filmy', 'plik' => 'filmy.html']
// ];

// $idp = 'glowna';
// if(array_key_exists('idp', $_GET)) {
//     $raw = $_GET['idp'];
//     if(is_string($raw)) {
//         $idp = $raw === '' ? 'glowna' : $raw;
//     } else {
//         $idp = null;
//     }
// }

// $trescBledu = '';
// $sciezka = '';

// if($idp === null || !isset($widoki[$idp])) {
//     http_response_code(404);
//     $kodBledu = 404;
//     $widok = null;
// } else {
//     $widok = $widoki[$idp];
//     $sciezka = __DIR__.'/html/'.$widok['plik'];
//     if(!is_file($sciezka) || !is_readable($sciezka)) {
//         http_response_code(500);
//         $kodBledu = 500;
//         $widok = null;
//     }
// }

// $tytul = $widok !== null ? $widok['tytuł'] : 'Błąd';

?>

<html lang="pl" data-theme="light" id="html">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="css/style.css">
    <title>Sklepik Komputerowy - <?php echo htmlspecialchars($tytul, ENT_QUOTES, 'UTF-8'); ?></title>
    <script src="js/main.js" defer></script>
    <script src="vendor/jquery-4.0.0.min.js" defer></script>
    <script src="js/lab3.js" defer></script>
</head>
<body>
    <header>
        <h1>Sklepik Komputerowy</h1>
        <button id="theme_btn" type="button" aria-pressed="false">Tryb Ciemny</button>
    </header>
    <nav class="menu">
        <?php foreach($menu as $m): ?>
        <a href="index.php?idp=<?php echo urlencode($m['alias']); ?>"
        <?php echo $m['alias'] === $alias ? 'aria-current="page"' : ''; ?>>
            <?php echo htmlspecialchars($m['page_title'], ENT_QUOTES, 'UTF-8'); ?>
        </a>
        <?php endforeach; ?>
        <a href="lab4.php">Katalog PHP</a>
    </nav>
    <main class="kontener">
    <?php if ($kodBledu === 404): ?>
        <h2>Nie znaleziono podstrony</h2>
        <p>Podany adres nie odpowiada żadnej opublikowanej stronie.</p>
        <p><a href="index.php?idp=glowna">Powrót do strony głównej</a></p>
    <?php elseif ($kodBledu === 500): ?>
        <h2>Błąd serwera</h2>
        <p>Wystąpił błąd z pobraniem treści. Spróbuj ponownie później.</p>
        <p><a href="index.php?idp=glowna">Powrót do strony głównej</a></p>
    <?php else: 
       echo $strona['page_content'];
    endif;    
    ?>
    </main>
</body>
<footer>
    <p><?php echo htmlspecialchars($footer, ENT_QUOTES, 'UTF-8'); ?></p>
    <p id="srvResponse" role="status"></p>
    <p id="czas"></p>
    <button id="zegarStart">Start zegara</button>
    <button id="zegarStop">Stop zegara</button>
</footer>
</html>