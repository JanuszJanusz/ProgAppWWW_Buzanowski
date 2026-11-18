<!DOCTYPE html>

<?php

$footer = 'sklep-demo; Wykonał 181078, 100% Clanker Free';
$widoki = [
    'glowna' => ['tytuł' => 'Katalog', 'plik' => 'glowna.html'],
    'produkt' => ['tytuł' => 'Produkt', 'plik' => 'produkt.html'],
    'kontakt' => ['tytuł' => 'Kontakt', 'plik' => 'kontakt.html'],
    'filmy' => ['tytuł' => 'Filmy', 'plik' => 'filmy.html']
];

$idp = 'glowna';
if(array_key_exists('idp', $_GET)) {
    $raw = $_GET['idp'];
    if(is_string($raw)) {
        $idp = $raw === '' ? 'glowna' : $raw;
    } else {
        $idp = null;
    }
}

$kodBledu = null;
$trescBledu = '';
$sciezka = '';

if($idp === null || !isset($widoki[$idp])) {
    http_response_code(404);
    $kodBledu = 404;
    $widok = null;
} else {
    $widok = $widoki[$idp];
    $sciezka = __DIR__.'/html/'.$widok['plik'];
    if(!is_file($sciezka) || !is_readable($sciezka)) {
        http_response_code(500);
        $kodBledu = 500;
        $widok = null;
    }
}

$tytul = $widok !== null ? $widok['tytuł'] : 'Błąd';

?>

<html lang="pl" data-theme="light" id="html">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="css/style.css">
    <title><?php echo htmlspecialchars($tytul, ENT_QUOTES, 'UTF-8'); ?></title>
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
        <?php foreach($widoki as $klucz => $w): ?>
        <a href="index.php?idp=<?php echo urlencode($klucz); ?>"
        <?php echo $klucz === $idp ? 'aria-current="page"' : ''; ?>>
            <?php echo htmlspecialchars($w['tytuł'], ENT_QUOTES, 'UTF-8'); ?>
        </a>
        <?php endforeach; ?>
        <a href="lab4.php">Katalog PHP</a>
    </nav>
    <main class="kontener">
    <?php if ($kodBledu === 404): ?>
        <h2>Nie znalezniono podstrony</h2>
        <p>podany adres nie odpowiada żadnemu widokowi</p>
        <p><a href="index.php">Powrót do strony głównej</a></p>
    <?php elseif ($kodBledu === 500): ?>
        <h2>Błąd serwera</h2>
        <p>Nie można wczytać zawartości tej podstrony</p>
        <p><a href="index.php">Powrót do strony głównej</a></p>
    <?php else: 
        include $sciezka;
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