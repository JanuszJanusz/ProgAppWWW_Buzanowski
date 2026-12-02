<?php
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'
]);
session_start();
$kodBledu = null;
$komunikat = '';
$pdoAdmin = null;
try {
    require_once __DIR__.'/cfg_admin.php';
} catch (Throwable $e) {
    error_log('[lab7 admin cfg: '.$e->getMessage());
    http_response_code(500);
    $kodBledu = 500;
}
function csrfToken(): string {
    if(empty($_SESSION['csrf_admin'])) {
        $_SESSION['csrf_admin'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_admin'];
}
function sprawdzCsrf(): bool {
    $token = $_POST['csrf'] ?? null;
    if(!is_string($token) || empty($_SESSION['csrf_admin'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_admin'], $token);
}
function czyZalogowany(): bool {
    return !empty($_SESSION['admin_zalogowany']);
}
function wymagajLogin(): void {
    if(!czyZalogowany()) {
        http_response_code(403);
        exit('Brak dostępu. <a href="admin.php">Zaloguj się</a>');
    }
}
function walidujAlias(string $alias): bool {
    return (bool) preg_match('/^[a-z0-9-]{1,20}$/', $alias);
}
function walidujTytul(string $tytul): bool {
    $t = trim($tytul);
    return mb_strlen($t, 'UTF-8') >= 1 && mb_strlen($t, 'UTF-8') <= 255;
}
function walidujTresc(string $tresc): bool {
    $t = trim($tresc);
    if ($t === '') return false;
    return strlen($t) <= 60000;
}
function purifier(string $html): string {
    require_once __DIR__.'/../vendor/autoload.php';
    $config = HTMLPurifier_Config::createDefault();
    $config->set('HTML.SafeIframe', true);
    $config->set('URI.SafeIframeRegexp', '%^https://(www\.)?youtube(?:-nocookie)?\.com/embed/%');
    $config->set('Attr.EnableID', true);
    $config->set('HTML.Allowed', 'p,br,strong,em,ul,ol,li,a[href|title],img[src|alt|width|height],h2,h3,h4,section,article,div[id|class],span,iframe[src|width|height|title|allow|allowfullscreen|loading]');
    $config->set('URI.AllowedSchemes', ['http' => true, 'https' => true]);
    $purifier = new HTMLPurifier($config);
    return $purifier->purify($html);
}
$akcja = $_GET['akcja'] ?? 'lista';
if(!is_string($akcja) || !in_array($akcja, ['lista','edytuj','dodaj','usun','wyloguj','login'], true)) {
    $akcja = 'lista';
}
if($_SERVER['REQUEST_METHOD'] === 'POST' && $akcja === 'wyloguj') {
    if(!sprawdzCsrf()) {
        http_response_code(403);
        exit('403 CSRF');
    }
    unset($_SESSION['admin_zalogowany']);
    unset($_SESSION['csrf_admin']);
    header('Location: admin.php', true, 303);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $akcja === 'login') {
    if (!sprawdzCsrf()) { 
        http_response_code(403); 
        exit('403 CSRF'); 
    }

    $login = $_POST['login'] ?? null;
    $haslo = $_POST['haslo'] ?? null;

    $loginOk = is_string($login) && $login === $adminLogin;
    $hasloOk = is_string($haslo) && password_verify($haslo, $adminHash);

    if ($loginOk && $hasloOk) {
        session_regenerate_id(true);
        $_SESSION['admin_zalogowany'] = true;
        $_SESSION['csrf_admin'] = bin2hex(random_bytes(32));
        header('Location: admin.php', true, 303);
        exit;
    } else {
        $komunikat = 'Nieprawidłowy login lub hasło';
    }
}
//crud
if($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($akcja, ['edytuj','dodaj','usun'], true)) {
    wymagajLogin();
    if(!sprawdzCsrf()) {
        http_response_code(403);
        exit('403 CSRF - brakujący lub zły token');
    }
    if($akcja === 'edytuj') {
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
        if($id === false) {
            http_response_code(400); 
            exit('400 - błędne id');
        }
        $tytulRaw = $_POST['tytul'] ?? null;
        $trescRaw = $_POST['tresc'] ?? null;
        $statusRaw = $_POST['status'] ?? '0';
        if (!is_string($tytulRaw) || !is_string($trescRaw)) {
            http_response_code(400); 
            exit('400 - pola muszą być tekstem');
        }
        $status = $statusRaw === '1' ? 1 : ($statusRaw === '0' || $statusRaw === '' ? 0 : null);
        if ($status === null) { 
           http_response_code(400); 
            exit('400 - błędny status'); 
        }
        if (!walidujTytul($tytulRaw)) { 
            http_response_code(400); 
            exit('400 - błędny tytuł'); 
        }
        if (!walidujTresc($trescRaw)) { 
            http_response_code(400); 
            exit('400 - błędna treść'); 
        }
        $tytul = trim($tytulRaw);
        $trescCzysta = purifier($trescRaw);
        if (trim($trescCzysta) === '') { 
            http_response_code(400); 
            exit('400 - treść pusta po sanityzacji'); 
        }
        $stmt = $pdoAdmin->prepare('SELECT alias FROM page_list WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $rec = $stmt->fetch();
        if (!$rec) { 
            http_response_code(404); 
            exit('404'); 
        }
        if ($rec['alias'] === 'glowna' && $status === 0) {
            http_response_code(409); 
            exit('409 - nie można wyłączyć strony głównej');
        }
        $stmt = $pdoAdmin->prepare(
            'UPDATE page_list SET page_title = :t, page_content = :c, status = :s WHERE id = :id'
        );
        $stmt->execute([':t'=>$tytul, ':c'=>$trescCzysta, ':s'=>$status, ':id'=>$id]);
        header('Location: admin.php', true, 303);
        exit;
    }
    if ($akcja === 'dodaj') {
        $aliasRaw = $_POST['alias'] ?? null;
        $tytulRaw = $_POST['tytul'] ?? null;
        $trescRaw = $_POST['tresc'] ?? null;
        $statusRaw = $_POST['status'] ?? '0';

        if (!is_string($aliasRaw) || !is_string($tytulRaw) || !is_string($trescRaw)) {
            http_response_code(400); exit('400');
        }
        $status = $statusRaw === '1' ? 1 : ($statusRaw === '0' || $statusRaw === '' ? 0 : null);
        if ($status === null) { 
            http_response_code(400); 
            exit('400'); 
        }
        if (!walidujAlias($aliasRaw)) { http_response_code(400); exit('400 - alias'); }
        if (!walidujTytul($tytulRaw)) { http_response_code(400); exit('400 - tytuł'); }
        if (!walidujTresc($trescRaw)) { http_response_code(400); exit('400 - treść'); }

        $trescCzysta = purifier($trescRaw);
        if (trim($trescCzysta) === '') { 
            http_response_code(400); 
            exit('400 - treść pusta po sanityzacji'); 
        }

        try {
            $stmt = $pdoAdmin->prepare(
                'INSERT INTO page_list (alias, page_title, page_content, status)
                 VALUES (:a, :t, :c, :s)'
            );
            $stmt->execute([':a'=>$aliasRaw, ':t'=>trim($tytulRaw), ':c'=>$trescCzysta, ':s'=>$status]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') { http_response_code(409); exit('409 - alias już istnieje'); }
            throw $e;
        }
        header('Location: admin.php', true, 303);
        exit;
    }
    if ($akcja === 'usun') {
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
        if ($id === false) { 
            http_response_code(400); 
            exit('400'); 
        }
        $stmt = $pdoAdmin->prepare('SELECT alias FROM page_list WHERE id = :id LIMIT 1');
        $stmt->execute([':id'=>$id]);
        $rec = $stmt->fetch();
        if (!$rec) { 
            http_response_code(404); 
            exit('404'); 
        }
        if ($rec['alias'] === 'glowna') { 
            http_response_code(409); 
            exit('409'); 
        }
        $stmt = $pdoAdmin->prepare('DELETE FROM page_list WHERE id = :id');
        $stmt->execute([':id'=>$id]);
        header('Location: admin.php', true, 303);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="pl" data-theme="light" id="html">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sklepik Komputerowy - Panel CMS</title>
    <link rel="stylesheet" href="../css/style.css">
    <script src="../js/main.js" defer></script>
</html>
<body>
    <header class="naglowek">
        <h1>Panel CMS</h1>
        <button id="theme_btn" type="button" aria-pressed="false">Tryb Ciemny</button>
        <?php if(czyZalogowany()): ?>
            <form action="admin.php?akcja=wyloguj" method="post">
                <input type="hidden" name="csrf" value="<?php echo htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                <button type="submit">Wyloguj</button>
            </form>
        <?php endif; ?>
    </header>
    <main class="kontener">
        <?php if($kodBledu === 500): ?>
            <h2>Błąd serwera</h2>
            <p>Wystąpił problem z połączeniem. Spróbuj ponownie później.</p>
        <?php elseif(!czyZalogowany()): ?>
            <h2>Logowanie administratora</h2>
            <?php if($komunikat): ?>
                <p class="blad"><?php echo htmlspecialchars($komunikat, ENT_QUOTES, 'UTF-8'); ?></p>
            <?php endif; ?>
            <form action="admin.php?akcja=login" method="post" class="form-admin inline">
                <input type="hidden" name="csrf" value="<?php echo htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                <label for="login">Login:</label>
                <input type="text" name="login" id="login" required>
                <label for="haslo">Hasło:</label>
                <input type="password" name="haslo" id="haslo" required>
                <button type="submit">Zaloguj</button>
            </form>
        <?php else: ?>
            <?php if ($akcja === 'lista'): ?>
                <?php $stmt = $pdoAdmin->query('SELECT id, alias, page_title, status FROM page_list ORDER BY id'); ?>
                <h2>Lista podstron</h2>
                <p>
                    <a href="admin.php?akcja=dodaj">Nowa podstrona</a>
                    <a href="../index.php">Wróć do sklepu</a>
                </p>
                <table class="tabela-admin">
                    <thead><tr> <th>ID</th> <th>Alias</th> <th>Tytuł</th> <th>Status</th> <th>Akcje</th> </tr></thead>
                    <tbody>
                        <?php while($row = $stmt->fetch()): ?>
                            <tr>
                                <td><?php echo (int)$row['id']; ?></td>
                                <td><?php echo htmlspecialchars($row['alias'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars($row['page_title'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo $row['status'] ? 'Opublikowana' : 'Szkic'; ?></td>
                                <td>
                                    <a href="admin.php?akcja=edytuj&id=<?php echo (int) $row['id']; ?>">Edytuj</a> |
                                    <a href="admin.php?akcja=usun&id=<?php echo (int) $row['id']; ?>">Usuń</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php elseif($akcja === 'edytuj' || $akcja === 'dodaj'): ?>
                <?php 
                $id = null; $alias = ''; $tytul = ''; $tresc = ''; $status = 1;    
                if($akcja === 'edytuj') {
                    $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
                    if ($id === false) { http_response_code(400); exit('400 - błędne id'); }
                    $stmt = $pdoAdmin->prepare('SELECT * FROM page_list WHERE id = :id LIMIT 1');
                    $stmt->execute([':id' => $id]);
                    $rec = $stmt->fetch();
                    if (!$rec) { http_response_code(404); exit('404 - brak rekordu'); }
                    $alias = $rec['alias']; $tytul = $rec['page_title'];
                    $tresc = $rec['page_content']; $status = (int)$rec['status'];
                }
                ?>
                <h2><?php echo $akcja === 'edytuj' ? 'Edycja podstrony' : 'Nowa podstrona'; ?></h2>
                <form action="admin.php?akcja=<?php echo $akcja; ?>" method="post" class="form-admin">
                    <input type="hidden" name="csrf" value="<?php echo htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                    <?php if($id): ?><input type="hidden" name="id" value="<?php echo (int)$id; ?>"><?php endif; ?>
                    <?php if($akcja === 'dodaj'): ?>
                    <label for="alias">Alias (1-20 małych liter/cyfr/łączników):</label>
                    <input type="text" name="alias" id="alias" pattern="[a-z0-9-]{1,20}" required value="<?php echo htmlspecialchars($alias, ENT_QUOTES, 'UTF-8'); ?>">
                    <?php else: ?>
                    <p>Alias: <strong><?php echo htmlspecialchars($alias, ENT_QUOTES, 'UTF-8'); ?></strong> (nie zmienny)</p>
                    <?php endif; ?>
                    <label for="tytul">Tytuł (1-255 znaków):</label>
                    <input type="text" id="tytul" name="tytul" maxlength="255" required value="<?php echo htmlspecialchars($tytul, ENT_QUOTES, 'UTF-8'); ?>">
                    <label for="tresc">Treść HTML:</label>
                    <textarea id="tresc" name="tresc" rows="12" required><?php echo htmlspecialchars($tresc, ENT_QUOTES, 'UTF-8'); ?></textarea>
                    <label> <input type="checkbox" name="status" value="1" <?php echo $status ? 'checked' : ''; ?>> Opublikowana </label>
                    <button type="submit">Zapisz</button>
                    <a href="admin.php">Anuluj</a>
                </form>
            <?php elseif($akcja === 'usun'): ?>
                <?php 
                    $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                    if ($id === false) {
                        http_response_code(400);
                        exit('400 - błędne id');
                    }
                    $stmt = $pdoAdmin->prepare('SELECT * FROM page_list WHERE id = :id LIMIT 1');
                    $stmt->execute([':id' => $id]);
                    $rec = $stmt->fetch();
                    if(!$rec) {
                        http_response_code(404);
                        exit('404 - brak rekordu');
                    }
                    if ($rec['alias'] === 'glowna') {
                        http_response_code(409);
                        exit('Nie można usunąć strony głównej');
                    }
                    ?>
                    <h2>Usuwanie podstrony</h2>
                    <p>Czy napewno usunąć <strong>#<?php echo (int) $rec['id']; echo htmlspecialchars($rec['page_title'], ENT_QUOTES, 'UTF-8'); ?></p>
                    <form action="admin.php?akcja=usun" method="post" class="form-admin">
                        <input type="hidden" name="csrf" value="<?php echo htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8'); ?>">
                        <input type="hidden" name="id" value="<?php echo (int) $rec['id']; ?>">
                        <button type="submit">Tak</button>
                        <a href="admin.php">Anuluj</a>
                    </form>
            <?php endif; ?>
        <?php endif; ?>
    </main>
</body>