<?php
// Durchlauf aller Funktionen über HTTP, mit echter Datenbank. Leert die Testdatenbank vorher!
//   php tests/run.php
declare(strict_types=1);

putenv('PORTAL_CONFIG=' . __DIR__ . '/config.php');
require __DIR__ . '/../src/bootstrap.php';
require __DIR__ . '/Client.php';

use Portal\{Cleanup, Config, Crypto, Db, Invites, Lang, Markup, Newsletter, Password, PlayerName, Session, Totp, Users, View};

$base = (string) Config::get('base_url');
$port = parse_url($base, PHP_URL_PORT);
if (!preg_match('/dbname=\w*_test\b/', (string) Config::get('db.dsn'))) {
    exit("Der Name der Testdatenbank muss auf _test enden.\n");
}

// Datenbank und Postfach leeren
$pdo = new PDO(Config::get('db.dsn'), Config::get('db.user'), Config::get('db.password'));
$pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
foreach ($pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $table) {
    $pdo->exec("DROP TABLE `$table`");
}
$mailDir = Config::get('var_dir') . '/mail';
array_map('unlink', glob("$mailDir/*.eml") ?: []);

// PORTAL_PHP: anderes PHP-Programm für den Testserver, z. B. mit zusätzlichen Modulen
$log = sys_get_temp_dir() . '/portal-test-server.log';
$server = proc_open([getenv('PORTAL_PHP') ?: PHP_BINARY, '-S', "localhost:$port", '-t', __DIR__ . '/../public', __DIR__ . '/../bin/router.php'],
    [['file', '/dev/null', 'r'], ['file', $log, 'w'], ['file', $log, 'a']], $pipes, null, getenv());
register_shutdown_function(function () use ($server): void {
    proc_terminate($server);
});
for ($i = 0; $i < 50 && !@fsockopen('localhost', $port); $i++) {
    usleep(100000);
}

$failed = 0;
$passed = 0;
function ok(string $what, mixed $condition, string $detail = ''): void
{
    global $failed, $passed;
    $condition ? $passed++ : $failed++;
    if (!$condition) {
        echo "  ✗ $what" . ($detail !== '' ? " – $detail" : '') . "\n";
    }
}
function group(string $name): void
{
    echo "$name\n";
    Db::run('DELETE FROM rate_hits');
}
// Neue E-Mails seit dem letzten Aufruf: Empfänger, Betreff, Text
function mails(): array
{
    global $mailDir;
    static $seen = [];
    usleep(150000);
    $out = [];
    foreach (array_diff(glob("$mailDir/*.eml") ?: [], $seen) as $file) {
        $seen[] = $file;
        $raw = (string) file_get_contents($file);
        preg_match('/^To: (.+)\r$/m', $raw, $to);
        preg_match('/^Subject: (.+)\r$/m', $raw, $subject);
        preg_match('/text\/plain.*?\r\n\r\n(.+?)\r\n\r\n--/s', $raw, $text);
        $s = $subject[1];
        $out[] = ['to' => $to[1], 'subject' => str_starts_with($s, '=?') ? base64_decode(substr($s, 10, -2)) : $s, 'text' => (string) base64_decode($text[1] ?? ''), 'raw' => $raw];
    }
    return $out;
}
function linkIn(array $mail): string
{
    preg_match('#http://localhost:\d+(/\S+)#', $mail['text'], $m);
    return $m[1] ?? '';
}
function tokenIn(array $mail): string
{
    preg_match('/token=([0-9a-f]{64})/', $mail['text'], $m);
    return $m[1] ?? '';
}
const PW = 'korrekt pferd batterie';

// Konto anlegen und freischalten, liefert den angemeldeten Browser
function member(string $name, string $email, bool $newsletter = false): Client
{
    global $base;
    Db::run('DELETE FROM rate_hits');
    $c = new Client($base);
    $c->submit('/registrieren', '/registrieren', ['name' => $name, 'email' => $email, 'password' => PW, 'newsletter' => $newsletter ? '1' : '']);
    $link = linkIn(mails()[0]);
    $c->submit($link, '/bestaetigen', ['token' => substr($link, -64), 'password' => PW, 'newsletter' => $newsletter ? '1' : '']);
    return $c;
}

// ---------------------------------------------------------------------------------------------
group('Seiten und Kopfzeilen');
$c = new Client($base);
foreach (['/', '/spiele/testspiel', '/registrieren', '/anmelden', '/passwort-vergessen', '/datenschutz'] as $p) {
    ok("$p antwortet", $c->get($p)->status === 200, "Status $c->status");
}
ok('CSP gesetzt', str_contains($c->headers['content-security-policy'] ?? '', "default-src 'none'"));
ok('nicht einbettbar', ($c->headers['x-frame-options'] ?? '') === 'DENY');
ok('unbekannte Seite 404', $c->get('/gibt-es-nicht')->status === 404);
ok('falsche Methode 405', $c->get('/abmelden')->status === 405);
ok('Konto verlangt Anmeldung', $c->get('/konto')->status === 303 && $c->location() === '/anmelden?next=%2Fkonto');
ok('Verwaltung verlangt Anmeldung', $c->get('/admin')->status === 303);
ok('kein Zugriff aus public heraus', $c->get('/../config/config.sample.php')->status === 404 && $c->get('/.htaccess')->status === 404);

group('Spielnamen');
ok('Kleinbuchstaben werden groß', PlayerName::clean('  müller  ') === 'MÜLLER');
ok('zu kurz, zu lang, Sonderzeichen', PlayerName::clean('ab') === null && PlayerName::clean('ABCDEFGHIJK') === null && PlayerName::clean('<b>X</b>') === null);
ok('Ähnliches fällt zusammen', PlayerName::key('N0VA 5') === PlayerName::key('NOVAS'));
ok('reservierte Namen', PlayerName::isForbidden('ADMIN') && PlayerName::isForbidden('4DM1N') && PlayerName::isForbidden('GAST'));
ok('gesperrte Begriffe, auch mit Ziffern', PlayerName::isForbidden('H1TLER') && !PlayerName::isForbidden('MARSCHALL'));

group('Passwortregeln');
ok('zu kurz', Password::problem('kurz') !== null);
ok('mindestens 12 Zeichen', Password::MIN === 12 && Password::problem('elf zeichen') !== null && Password::problem('zwölfzeichen') === null);
ok('bekannt', Password::problem('Passwort1234') !== null);
ok('eintönig', Password::problem('aaaaaaaaaaaa') !== null);
ok('enthält den Namen', Password::problem('starfox12345', ['STARFOX']) !== null && Password::problem('starfox123456789', ['STARFOX']) === null);
ok('Umlaute zählen als ein Zeichen', Password::problem('äöüäöüäöü') !== null && Password::problem('grüne möwe ü') === null);

group('Registrierung mit Double-Opt-in');
$c = new Client($base);
$reg = ['name' => 'nova', 'email' => 'Nova@Example.com', 'password' => PW, 'newsletter' => '1'];
$c->submit('/registrieren', '/registrieren', ['name' => 'x', 'email' => 'quatsch', 'password' => 'kurz'] + $reg);
ok('Fehler werden angezeigt', $c->status === 422 && substr_count($c->body, 'class="error"') === 3);
ok('Passwort nicht im HTML wiederholt', !str_contains($c->body, 'value="kurz"'));
$c->get('/registrieren');
ok('Konto ohne Altersgrenze, mit Hinweis auf die Eltern', !str_contains($c->body, 'name="age"') && str_contains($c->body, 'wenn deine Eltern einverstanden sind'));
ok('Elternhinweis oben, getrennt vom Newsletter', strpos($c->body, 'wenn deine Eltern einverstanden sind') < strpos($c->body, '<form method="post" action="/registrieren"'));
$c->submit('/registrieren', '/registrieren', ['website' => 'http://spam'] + $reg);
ok('Bot-Falle legt nichts an', $c->status === 200 && mails() === [] && !Db::value('SELECT COUNT(*) FROM users'));
$c->submit('/registrieren', '/registrieren', $reg);
$mail = mails();
ok('Hinweis aufs Postfach', $c->status === 200 && str_contains($c->body, 'Schau in dein Postfach'));
ok('genau eine E-Mail an die Adresse', count($mail) === 1 && $mail[0]['to'] === 'nova@example.com' && $mail[0]['subject'] === 'Bestätige deine E-Mail-Adresse', json_encode(array_column($mail, 'subject')));
$link = linkIn($mail[0]);
$token = tokenIn($mail[0]);
ok('Token nur als Hash gespeichert', Db::value('SELECT token_hash FROM tokens') === hash('sha256', $token));
ok('Passwort als Argon2id', str_starts_with((string) Db::value('SELECT password_hash FROM users'), '$argon2id$'));
ok('Warteschlange ist geleert', !Db::value('SELECT COUNT(*) FROM mail_queue'));
ok('unbestätigt: kein Newsletter', Newsletter::recipients() === 0);
$c->get($link);
ok('Link allein schaltet nicht frei', $c->status === 200 && Db::value('SELECT status FROM users') === 'pending');
$c->submit($link, '/bestaetigen', ['token' => $token, 'password' => 'falsches passwort']);
ok('falsches Passwort schaltet nicht frei', $c->status === 422 && Db::value('SELECT status FROM users') === 'pending');
$c->submit($link, '/bestaetigen', ['token' => $token, 'password' => PW, 'newsletter' => '1']);
ok('freigeschaltet und angemeldet', $c->status === 303 && $c->get('/konto')->status === 200 && str_contains($c->body, 'NOVA'));
ok('Einwilligung mit Wortlaut belegt', Db::value("SELECT wording FROM consents WHERE type = 'newsletter' AND granted = 1") === Newsletter::WORDING);
ok('Einwilligung nennt das Mindestalter', str_contains(Newsletter::WORDING, 'mindestens 16 Jahre'));
ok('Link gilt nur einmal', (new Client($base))->get($link)->status === 410);
ok('Sitzung nur als Hash gespeichert', Db::value('SELECT id_hash FROM sessions') === hash('sha256', $c->cookies['sid']));
$nova = $c;

group('Keine Auskunft über vorhandene Konten');
$c = new Client($base);
$fresh = $c->submit('/registrieren', '/registrieren', ['name' => 'ANDERER', 'email' => 'neu@example.com'] + $reg)->body;
mails();
$known = $c->submit('/registrieren', '/registrieren', ['name' => 'FREMDER', 'email' => 'nova@example.com'] + $reg)->body;
$strip = fn (string $s): string => (string) preg_replace('/[\w.]+@example\.com|value="[0-9a-f]+"/', '', $s);
ok('gleiche Antwort bei bekannter Adresse', $strip($fresh) === $strip($known));
$mail = mails();
ok('Inhaber bekommt einen Hinweis', count($mail) === 1 && $mail[0]['subject'] === 'Du hast schon ein Konto');
ok('Name ist danach genauso belegt', !$c->api('/name-frei?name=FREMDER')['free'] && !$c->api('/name-frei?name=ANDERER')['free']);
ok('Passwort von NOVA unverändert', password_verify(PW, Db::value("SELECT password_hash FROM users WHERE name = 'NOVA'")));
$a = $c->submit('/passwort-vergessen', '/passwort-vergessen', ['email' => 'nova@example.com'])->body;
$m1 = mails();
$b = $c->submit('/passwort-vergessen', '/passwort-vergessen', ['email' => 'niemand@example.com'])->body;
ok('Passwort vergessen: gleiche Antwort, E-Mail nur an echtes Konto', $strip($a) === $strip($b) && count($m1) === 1 && mails() === []);
$c->submit('/registrieren', '/registrieren', ['name' => 'N0VA', 'email' => 'dieb@example.com'] + $reg);
ok('verwechselbarer Name abgelehnt', $c->status === 422 && str_contains($c->body, 'nicht verfügbar'));

group('Fremde Adresse vorab registrieren');
$attacker = new Client($base);
$attacker->submit('/registrieren', '/registrieren', ['name' => 'ANGREIFER', 'email' => 'opfer@example.com', 'password' => 'passwort des angreifers']);
$trap = mails()[0];
$victim = new Client($base);
$victim->submit(linkIn($trap), '/bestaetigen', ['token' => tokenIn($trap), 'password' => 'passwort des opfers']);
ok('Opfer kann das fremde Konto nicht versehentlich freischalten', $victim->status === 422 && Db::value("SELECT status FROM users WHERE email = 'opfer@example.com'") === 'pending');
$victim->submit('/registrieren', '/registrieren', ['name' => 'OPFER', 'email' => 'opfer@example.com'] + $reg);
ok('eigene Registrierung ersetzt die fremde', Db::value("SELECT name FROM users WHERE email = 'opfer@example.com'") === 'OPFER' && $attacker->get(linkIn($trap))->status === 410);
mails();

group('Anmeldung');
$c = new Client($base);
$c->submit('/anmelden', '/anmelden', ['email' => 'nova@example.com', 'password' => 'falsch falsch']);
$wrong = $c->body;
ok('falsches Passwort', $c->status === 422);
$c->submit('/anmelden', '/anmelden', ['email' => 'niemand@example.com', 'password' => 'falsch falsch']);
ok('unbekannte Adresse: gleiche Meldung', $strip($wrong) === $strip($c->body));
$c->cookies['sid'] = str_repeat('a', 64);
$c->submit('/anmelden', '/anmelden', ['email' => 'NOVA@example.com', 'password' => PW, 'next' => '//evil.example']);
ok('angemeldet, fremdes Ziel ignoriert', $c->status === 303 && $c->location() === '/konto', $c->location());
ok('untergeschobene Sitzung nicht übernommen', $c->cookies['sid'] !== str_repeat('a', 64));
$c2 = (new Client($base))->submit('/anmelden', '/anmelden', ['email' => 'nova@example.com', 'password' => PW, 'next' => '/spiele/testspiel']);
ok('Rücksprung auf eigene Seite', $c2->location() === '/spiele/testspiel');
$c2->submit('/konto', '/abmelden', []);
ok('Abmelden beendet die Sitzung', $c2->get('/konto')->status === 303);
$c3 = new Client($base);
$c3->submit('/anmelden', '/anmelden', ['email' => 'neu@example.com', 'password' => PW]);
ok('unbestätigt: keine Anmeldung, neuer Link', !isset($c3->cookies['sid']) && count(mails()) === 1);
Db::run('DELETE FROM rate_hits');
$c4 = new Client($base);
for ($i = 0; $i < 8; $i++) {
    $c4->submit('/anmelden', '/anmelden', ['email' => 'nova@example.com', 'password' => 'geraten ' . $i]);
}
$c4->submit('/anmelden', '/anmelden', ['email' => 'nova@example.com', 'password' => PW]);
ok('nach 8 Fehlversuchen gesperrt, auch mit richtigem Passwort', $c4->status === 429);

group('Formularschutz');
$c = clone $nova;
ok('ohne Token abgelehnt', $c->post('/konto/newsletter', [])->status === 403);
$c->get('/konto');
preg_match('/name="csrf" value="([0-9a-f]+)"/', $c->body, $m);
ok('Token eines anderen Browsers abgelehnt', (new Client($base))->post('/abmelden', ['csrf' => $m[1]])->status === 403);
ok('fremde Herkunft abgelehnt', $c->post('/konto/newsletter', ['csrf' => $m[1]], ['Origin' => 'https://evil.example'])->status === 403);
ok('Sec-Fetch-Site cross-site abgelehnt', $c->post('/konto/newsletter', ['csrf' => $m[1]], ['Sec-Fetch-Site' => 'cross-site'])->status === 403);
ok('Newsletter unverändert', Newsletter::recipients() === 1);
ok('Felder als Array stören nicht', $c->request('POST', '/anmelden', 'email[]=x&csrf[]=y', ['Content-Type' => 'application/x-www-form-urlencoded'])->status === 403);

group('Passwort zurücksetzen und ändern');
$orbit = member('ORBIT', 'orbit@example.com');
$c = new Client($base);
$c->submit('/passwort-vergessen', '/passwort-vergessen', ['email' => 'orbit@example.com']);
$mail = mails()[0];
ok('Feld zum Wiederholen', str_contains($c->get(linkIn($mail))->body, 'name="password_repeat"'));
$c->submit(linkIn($mail), '/passwort-neu', ['token' => tokenIn($mail), 'password' => 'kurz', 'password_repeat' => 'kurz']);
ok('schwaches Passwort abgelehnt, Link gilt weiter', $c->status === 422);
$c->submit(linkIn($mail), '/passwort-neu', ['token' => tokenIn($mail), 'password' => 'neues langes passwort', 'password_repeat' => 'neues langes passwortt']);
ok('Wiederholung muss passen, Link gilt weiter', $c->status === 422 && str_contains($c->body, 'stimmen nicht überein'));
$c->submit(linkIn($mail), '/passwort-neu', ['token' => tokenIn($mail), 'password' => 'neues langes passwort']);
ok('Wiederholung ist Pflicht', $c->status === 422);
$c->submit(linkIn($mail), '/passwort-neu', ['token' => tokenIn($mail), 'password' => 'neues langes passwort', 'password_repeat' => 'neues langes passwort']);
ok('neues Passwort gesetzt', $c->status === 200);
ok('alle Geräte abgemeldet', $orbit->get('/konto')->status === 303);
ok('Hinweis per E-Mail', (mails()[0]['subject'] ?? '') === 'Dein Passwort wurde geändert');
ok('Link gilt nur einmal', $c->get(linkIn($mail))->status === 410);
$orbit->submit('/anmelden', '/anmelden', ['email' => 'orbit@example.com', 'password' => PW]);
ok('altes Passwort geht nicht mehr', $orbit->status === 422);
$orbit->submit('/anmelden', '/anmelden', ['email' => 'orbit@example.com', 'password' => 'neues langes passwort']);
$other = (new Client($base))->submit('/anmelden', '/anmelden', ['email' => 'orbit@example.com', 'password' => 'neues langes passwort']);
ok('Feld zum Wiederholen', str_contains($orbit->get('/konto')->body, 'name="password_repeat"'));
$orbit->submit('/konto', '/konto/passwort', ['current' => 'falsch', 'password' => PW . '!', 'password_repeat' => PW . '!']);
ok('Ändern braucht das aktuelle Passwort', $orbit->status === 422);
$orbit->submit('/konto', '/konto/passwort', ['current' => 'neues langes passwort', 'password' => PW . '!', 'password_repeat' => PW . '?']);
ok('Wiederholung muss passen', $orbit->status === 422 && str_contains($orbit->body, 'stimmen nicht überein'));
$orbit->submit('/konto', '/konto/passwort', ['current' => 'neues langes passwort', 'password' => PW . '!']);
ok('Wiederholung ist Pflicht', $orbit->status === 422);
$orbit->submit('/konto', '/konto/passwort', ['current' => 'neues langes passwort', 'password' => 'elf zeichen', 'password_repeat' => 'elf zeichen']);
ok('auch beim Ändern mindestens 12 Zeichen', $orbit->status === 422 && str_contains($orbit->body, 'mindestens 12 Zeichen'));
$orbit->submit('/konto', '/konto/passwort', ['current' => 'neues langes passwort', 'password' => PW . '!', 'password_repeat' => PW . '!']);
ok('geändert, dieses Gerät bleibt angemeldet, andere nicht', $orbit->get('/konto')->status === 200 && $other->get('/konto')->status === 303);
mails();

group('E-Mail-Adresse ändern');
$orbit->submit('/konto', '/konto/email', ['current' => PW . '!', 'email' => 'orbit-neu@example.com']);
$mail = mails();
ok('Link an die neue, Hinweis an die alte Adresse', array_column($mail, 'to') === ['orbit-neu@example.com', 'orbit@example.com']);
ok('alte Adresse gilt bis zur Bestätigung', (bool) Db::value("SELECT 1 FROM users WHERE email = 'orbit@example.com'"));
$c = new Client($base);
$c->submit(linkIn($mail[0]), '/email-bestaetigen', ['token' => tokenIn($mail[0])]);
ok('neue Adresse übernommen', $c->status === 200 && (bool) Db::value("SELECT 1 FROM users WHERE email = 'orbit-neu@example.com'"));
$orbit->submit('/konto', '/konto/email', ['current' => PW . '!', 'email' => 'nova@example.com']);
ok('vergebene Adresse: gleiche Antwort', $orbit->location() === '/konto?m=email' && !Db::value("SELECT COUNT(*) FROM tokens WHERE purpose = 'email'"));
mails();

group('Zwei-Faktor-Anmeldung');
ok('Testwert aus RFC 6238', Totp::code('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ', intdiv(1111111109, 30)) === '081804');
$orbit->submit('/konto', '/konto/zwei-faktor', ['current' => PW . '!']);
preg_match('/class="secret">([A-Z2-7 ]+)</', $orbit->body, $m);
$secret = str_replace(' ', '', $m[1] ?? '');
$box = (string) Db::value("SELECT totp_pending FROM users WHERE name = 'ORBIT'");
ok('Schlüssel verschlüsselt gespeichert', strlen($secret) === 32 && !str_contains($box, $secret) && Crypto::decrypt('totp', $box) === $secret);
preg_match('/name="csrf" value="([0-9a-f]+)"/', $orbit->body, $t);
$orbit->post('/konto/zwei-faktor/ein', ['csrf' => $t[1], 'code' => '000000']);
ok('falscher Code abgelehnt', $orbit->status === 422);
$code = Totp::code($secret, intdiv(time(), 30));
$orbit->post('/konto/zwei-faktor/ein', ['csrf' => $t[1], 'code' => $code]);
preg_match_all('/<li>((?:[0-9a-f]{4}-){3}[0-9a-f]{4})</', $orbit->body, $codes);
ok('eingeschaltet, zehn Wiederherstellungscodes', count($codes[1]) === 10);
$c = new Client($base);
$login = ['email' => 'orbit-neu@example.com', 'password' => PW . '!'];
$c->submit('/anmelden', '/anmelden', $login);
ok('Passwort allein reicht nicht', !isset($c->cookies['sid']) && $c->get('/konto')->status === 303);
$mfa = function (Client $c, string $code) use ($login): Client {
    $c->submit('/anmelden', '/anmelden', $login);
    preg_match('/name="csrf" value="([0-9a-f]+)"/', $c->body, $m);
    return $c->post('/anmelden/code', ['csrf' => $m[1], 'code' => $code]);
};
ok('schon benutzter Code gilt nicht noch einmal', $mfa($c, $code)->status === 422);
ok('Wiederherstellungscode gilt', $mfa($c, $codes[1][0])->status === 303 && $c->get('/konto')->status === 200);
ok('aber nur einmal', $mfa(new Client($base), $codes[1][0])->status === 422);
Db::run("UPDATE users SET totp_last_step = 0 WHERE name = 'ORBIT'");
ok('App-Code gilt', $mfa(new Client($base), Totp::code($secret, intdiv(time(), 30)))->status === 303);
mails();

group('Spiele-Schnittstelle: Gäste');
$api = '/play/testspiel/api';
$guest = new Client($base);
ok('me ohne Konto', $guest->api("$api/me.php")['member'] === false);
$run = $guest->api("$api/start.php", [])['run'] ?? '';
ok('Spiel angemeldet', strlen($run) === 32);
$r = $guest->api("$api/submit.php", ['run' => $run, 'name' => 'ALICE', 'partial' => ['level' => 1, 'hits' => 7]]);
ok('Gast-Ergebnis: Server rechnet die Punkte', $r['ok'] && $r['score'] === 700);
ok('Gast steht in der Tagesliste, nicht in der dauerhaften', $r['scores'] === [] && $r['day'][0]['name'] === 'ALICE' && $r['day'][0]['guest']);
ok('Spiel zählt nur einmal', $guest->api("$api/submit.php", ['run' => $run, 'name' => 'ALICE', 'partial' => ['level' => 1, 'hits' => 7]])['error'] === 'run');
$run = $guest->api("$api/start.php", [])['run'];
$r = $guest->api("$api/submit.php", ['run' => $run, 'name' => 'N0VA', 'partial' => ['level' => 1, 'hits' => 9]]);
ok('Gast kann sich nicht als NOVA ausgeben', $r['name'] === 'GAST');
ok('Gast darf nicht speichern', $guest->api("$api/save.php", ['run' => $run, 'slot' => 1])['error'] === 'login');
ok('Formular statt JSON abgelehnt', $guest->post("$api/start.php", ['x' => 1])->status === 403);
ok('fremde Seite abgelehnt', $guest->api("$api/start.php", [], ['Origin' => 'https://evil.example'])['error'] === 'forbidden');
ok('unbekannte Funktion', $guest->api("$api/handle.php", [])['error'] === 'not_found' && $guest->api('/play/gibtsnicht/api/me.php')['error'] === 'not_found');

group('Spiele-Schnittstelle: Prüfung');
$run = $nova->api("$api/start.php", [])['run'];
ok('zu schnell fertig: abgelehnt', $nova->api("$api/level.php", ['run' => $run, 'stats' => ['level' => 1, 'hits' => 5]])['error'] === 'implausible');
ok('danach ist das Spiel ungültig', $nova->api("$api/submit.php", ['run' => $run, 'partial' => ['level' => 1, 'hits' => 1]])['error'] === 'implausible');
$run = $nova->api("$api/start.php", [])['run'];
ok('Sieg ohne Level: abgelehnt', $nova->api("$api/submit.php", ['run' => $run])['error'] === 'implausible');
$run = $nova->api("$api/start.php", [])['run'];
ok('unmögliche Werte: abgelehnt', $nova->api("$api/submit.php", ['run' => $run, 'partial' => ['level' => 1, 'hits' => 51]])['error'] === 'implausible');

group('Highscores, Speicherpunkte, exklusive Level');
$run = $nova->api("$api/start.php", [])['run'];
ok('vor dem ersten Level nichts zu speichern', $nova->api("$api/save.php", ['run' => $run, 'slot' => 1])['error'] === 'nothing_to_save');
usleep(350000);
ok('Level gemeldet', $nova->api("$api/level.php", ['run' => $run, 'stats' => ['level' => 1, 'hits' => 10]])['score'] === 2000);
$r = $nova->api("$api/save.php", ['run' => $run, 'slot' => 1, 'state' => ['lives' => 99, 'loadout' => ['laser' => 1], 'score' => 999999]]);
ok('Speicherpunkt angelegt', $r['ok'] && $r['saves'][0]['level'] === 2 && $r['saves'][0]['score'] === 2000);
ok('Spielstand auf erlaubte Werte begrenzt', Db::value('SELECT state FROM saves') === '{"lives":5,"loadout":{"laser":1}}');
ok('fremdes Spiel nicht speicherbar', $orbit->api("$api/save.php", ['run' => $run, 'slot' => 1])['error'] === 'run');
$r = $nova->api("$api/submit.php", ['run' => $run, 'name' => 'QUATSCH', 'partial' => ['level' => 2, 'hits' => 3]]);
ok('Kontoname statt eingegebenem Namen', $r['name'] === 'NOVA' && $r['score'] === 2300 && $r['scores'][0]['name'] === 'NOVA' && !$r['continued']);
$r = $nova->api("$api/start.php", ['save' => 1]);
ok('Speicherpunkt geladen', $r['level'] === 2 && $r['score'] === 2000 && $r['state']['lives'] === 5);
$r = $nova->api("$api/submit.php", ['run' => $r['run'], 'partial' => ['level' => 2, 'hits' => 50]]);
ok('Ergebnis mit Speicherpunkt zählt getrennt', $r['continued'] && $r['score'] === 7000 && $nova->api("$api/scores.php")['scores'][0]['score'] === 2300);
ok('fremder Speicherpunkt nicht ladbar', $orbit->api("$api/start.php", ['save' => 1])['error'] === 'save');
$run = $nova->api("$api/start.php", [])['run'];
foreach ([1, 2, 3] as $level) {
    usleep(350000);
    $nova->api("$api/level.php", ['run' => $run, 'stats' => ['level' => $level, 'hits' => 1]]);
}
$r = $nova->api("$api/submit.php", ['run' => $run]);
ok('durchgespielt', $r['ok'] && $r['score'] === 3300 && $r['scores'][0]['victory']);
ok('jeder Spieler steht nur einmal in der Liste', count($r['scores']) === 1);
ok('exklusives Level: Titel für alle, Inhalt nur mit Konto', $guest->api("$api/exclusive.php")['exclusive'][0]['title'] === 'Bonuslevel' && $guest->api("$api/exclusive.php?id=bonus")['error'] === 'login' && !str_contains($guest->body, 'geheim'));
ok('mit Konto abrufbar', $nova->api("$api/exclusive.php?id=bonus")['level'] === ['map' => 'geheim']);
ok('kein Ausbruch aus dem Ordner', $nova->api("$api/exclusive.php?id=../game")['error'] === 'not_found');
ok('Spielseite zeigt die Listen', str_contains($nova->get('/spiele/testspiel')->body, 'Mit Speicherpunkten') && str_contains($nova->body, '3.300'));

group('Verwaltung');
ok('für andere unsichtbar', $nova->get('/admin')->status === 404);
$chef = member('CHEF', 'chef@example.com', true);
ok('ohne Zwei-Faktor gesperrt', $chef->get('/admin')->status === 403);
$chef->submit('/konto', '/konto/zwei-faktor', ['current' => PW]);
preg_match('/class="secret">([A-Z2-7 ]+)</', $chef->body, $m);
preg_match('/name="csrf" value="([0-9a-f]+)"/', $chef->body, $t);
$chef->post('/konto/zwei-faktor/ein', ['csrf' => $t[1], 'code' => Totp::code(str_replace(' ', '', $m[1]), intdiv(time(), 30))]);
foreach (['/admin', '/admin/spieler?q=nova', '/admin/highscores', '/admin/newsletter', '/admin/newsletter/neu'] as $p) {
    ok("$p antwortet", $chef->get($p)->status === 200, "Status $chef->status");
}
mails();

group('Newsletter');
member('LESER EINS', 'leser1@example.com', true);
member('LESER ZWEI', 'leser2@example.com', true);
$chef->submit('/admin/newsletter/neu', '/admin/newsletter/neu', ['action' => 'speichern', 'subject' => 'Neues Spiel für {{name}}', 'body' => "# Hallo {{name}}\n\n**Neu:** [Testspiel](https://example.com/spiel)\n\n<script>alert(1)</script>"]);
$path = strtok($chef->location(), '?');
ok('Entwurf gespeichert', (bool) preg_match('#^/admin/newsletter/\d+$#', $path));
ok('Vorschau maskiert HTML', str_contains($chef->get($path)->body, '&lt;script&gt;') && !str_contains($chef->body, '<script>alert'));
$fields = ['subject' => 'Neues Spiel für {{name}}', 'body' => "# Hallo {{name}}\n\nText"];
$chef->submit($path, $path, ['action' => 'test'] + $fields);
$mail = mails();
ok('Test geht nur an mich', count($mail) === 1 && $mail[0]['to'] === 'chef@example.com' && str_starts_with($mail[0]['subject'], '[Test]'));
$chef->submit($path, $path, ['action' => 'senden'] + $fields);
ok('ohne Häkchen kein Versand', $chef->status === 422 && !Db::value('SELECT COUNT(*) FROM mail_queue'));
$chef->submit($path, $path, ['action' => 'senden', 'sure' => '1'] + $fields);
$chef->submit('/admin/newsletter', $path, ['action' => 'senden', 'sure' => '1'] + $fields);
ok('vier Empfänger, zweiter Klick wirkungslos', (int) Db::value('SELECT COUNT(*) FROM mail_queue') === 4 && $chef->status === 409);
ok('Cron braucht den Schlüssel', (new Client($base))->get('/cron/falsch')->status === 404);
$cron = fn () => (new Client($base))->get('/cron/cron-schluessel-fuer-tests');
$cron();
$first = mails();
ok('erste Portion: zwei E-Mails', count($first) === 2);
ok('persönlich und mit Abmeldelink', $first[0]['subject'] === 'Neues Spiel für NOVA' && str_contains($first[0]['text'], 'Hallo NOVA') && str_contains($first[0]['raw'], 'List-Unsubscribe-Post: List-Unsubscribe=One-Click'));
// Jemand meldet sich ab, während der Versand läuft: Ein-Klick-Abmeldung, wie Gmail sie schickt
$leser2 = Db::value("SELECT id FROM users WHERE name = 'LESER ZWEI'");
$url = substr(Newsletter::unsubscribeUrl((int) $leser2), strlen($base));
ok('Abmeldelink allein ändert nichts', (new Client($base))->get($url)->status === 200 && Newsletter::recipients() === 4);
ok('Ein-Klick-Abmeldung', (new Client($base))->post($url, ['List-Unsubscribe' => 'One-Click'])->status === 200 && Newsletter::recipients() === 3);
ok('gefälschter Abmeldelink', (new Client($base))->post('/newsletter/abmelden?u=1&t=' . str_repeat('0', 64), [])->status === 404);
$cron();
$second = mails();
ok('zweite Portion ohne den Abgemeldeten', array_column($second, 'to') === ['leser1@example.com'], json_encode(array_column($second, 'to')));
$issue = Db::one('SELECT * FROM newsletters');
ok('Ausgabe abgeschlossen', $issue['status'] === 'sent' && [$issue['recipients'], $issue['sent'], $issue['skipped'], $issue['failed']] == [4, 3, 1, 0]);
$cron();
ok('niemand bekommt sie doppelt', mails() === []);
ok('Abmeldung belegt', Db::value('SELECT granted FROM consents WHERE user_id = ? ORDER BY id DESC LIMIT 1', [$leser2]) == 0);

group('Spieler verwalten');
$id = Db::value("SELECT id FROM users WHERE name = 'ORBIT'");
$chef->submit('/admin/spieler', "/admin/spieler/$id", ['action' => 'sperren']);
ok('gesperrt und abgemeldet', $orbit->get('/konto')->status === 303);
$chef->submit('/admin/spieler', "/admin/spieler/$id", ['action' => 'umbenennen', 'name' => 'NOVA']);
ok('kein doppelter Name beim Umbenennen', str_contains($chef->location(), 'm=name'));
$own = Db::value("SELECT id FROM users WHERE name = 'CHEF'");
$chef->submit('/admin/spieler', "/admin/spieler/$own", ['action' => 'loeschen']);
ok('eigenes Konto geschützt', (bool) Db::value("SELECT 1 FROM users WHERE name = 'CHEF'"));
ok('Spieler kann keine Verwaltungsaktion auslösen', $nova->submit('/konto', "/admin/spieler/$own", ['action' => 'sperren'])->status === 404);
$score = Db::value('SELECT id FROM scores WHERE user_id IS NOT NULL ORDER BY score DESC LIMIT 1');
$chef->submit('/admin/highscores', "/admin/highscores/$score", []);
ok('Highscore gelöscht und protokolliert', !Db::value('SELECT 1 FROM scores WHERE id = ?', [$score]) && (int) Db::value('SELECT COUNT(*) FROM audit_log') >= 3);

group('Auskunft und Löschen');
$data = $nova->get('/konto/daten');
ok('Datenexport ohne Geheimnisse', str_contains($data->body, 'nova@example.com') && str_contains($data->body, '"highscores"') && !str_contains($data->body, 'argon2') && !str_contains($data->body, 'ip_hash'));
$nova->submit('/konto', '/konto/loeschen', ['current' => 'falsch']);
ok('Löschen braucht das Passwort', $nova->status === 422);
$nid = Db::value("SELECT id FROM users WHERE name = 'NOVA'");
$nova->submit('/konto', '/konto/loeschen', ['current' => PW]);
$left = 0;
foreach (['scores', 'saves', 'sessions', 'consents', 'runs', 'tokens'] as $t) {
    $left += (int) Db::value("SELECT COUNT(*) FROM $t WHERE user_id = ?", [$nid]);
}
ok('Konto und alle Daten weg', $nova->status === 200 && !Db::value("SELECT COUNT(*) FROM users WHERE id = ?", [$nid]) && $left === 0);
ok('Name bleibt vorerst gesperrt', PlayerName::isTaken('NOVA'));
ok('Abschied per E-Mail', (mails()[0]['subject'] ?? '') === 'Dein Konto wurde gelöscht');

group('Einladungen');
$invite = function (string $email, string $lang = 'de', string $message = '') use ($chef): string {
    $chef->submit('/admin/einladungen', '/admin/einladungen', ['action' => 'einladen', 'email' => $email, 'lang' => $lang, 'message' => $message]);
    return linkIn(mails()[0] ?? ['text' => '']);
};
ok('nur für die Verwaltung', (new Client($base))->get('/admin/einladungen')->status !== 200 && $chef->get('/admin/einladungen')->status === 200);
$chef->submit('/admin/einladungen', '/admin/einladungen', ['action' => 'einladen', 'email' => 'keine-adresse', 'lang' => 'de']);
ok('ungültige Adresse abgelehnt', $chef->status === 422 && !Db::value('SELECT COUNT(*) FROM invites'));
$chef->submit('/admin/einladungen', '/admin/einladungen', ['action' => 'einladen', 'email' => 'leser1@example.com', 'lang' => 'de']);
ok('keine Einladung an vorhandene Konten', $chef->status === 422 && str_contains($chef->body, 'schon ein Konto') && mails() === []);
$chef->submit('/admin/einladungen', '/admin/einladungen', ['action' => 'einladen', 'email' => ' Gast@Example.com ', 'lang' => 'fr', 'message' => "Salut Max,\nvoici ton accès <b>test</b>."]);
$mail = mails()[0] ?? ['to' => '', 'subject' => '', 'text' => ''];
ok('Einladung in der gewählten Sprache', $chef->location() === '/admin/einladungen?m=eingeladen' && $mail['to'] === 'gast@example.com' && $mail['subject'] === 'Invitation à Dobital Games', $mail['subject']);
ok('mit persönlicher Zeile', str_contains($mail['text'], 'Salut Max, voici ton accès <b>test</b>.'));
ok('Protokoll ohne volle Adresse', Db::value("SELECT target FROM audit_log WHERE action = 'Einladung verschickt'") === 'g…@example.com');
$first = linkIn($mail);
$link = $invite('gast@example.com', 'en');
ok('neue Einladung ersetzt die alte', str_starts_with($link, '/registrieren?einladung=') && $link !== $first && (int) Db::value('SELECT COUNT(*) FROM invites') === 1);
$g = new Client($base);
ok('alter Link gilt nicht mehr', $g->get($first)->status === 410);
$g->get($link);
ok('Formular mit fester Adresse in der Sprache der Einladung', $g->status === 200 && str_contains($g->body, 'value="gast@example.com"') && str_contains($g->body, 'readonly') && str_contains($g->body, '<html lang="en"'));
$token = substr($link, -64);
$g->submit($link, '/registrieren', ['einladung' => $token, 'name' => 'Maxi', 'password' => 'kurz']);
ok('Regeln gelten auch mit Einladung', $g->status === 422 && str_contains($g->body, 'readonly'));
$g->submit($link, '/registrieren', ['einladung' => $token, 'name' => 'Maxi', 'password' => PW, 'newsletter' => '1', 'email' => 'fremd@example.com']);
$u = Users::byEmail('gast@example.com');
ok('Konto sofort freigeschaltet und angemeldet', $g->location() === '/konto?m=willkommen' && $u && $u['status'] === 'active' && $u['verified_at'] !== null && $g->get('/konto')->status === 200, $g->location());
ok('Adresse aus der Einladung, nicht aus dem Formular', !Users::byEmail('fremd@example.com') && $u && $u['lang'] === 'en');
ok('keine Bestätigungsmail nötig', mails() === []);
ok('Newsletter mit Nachweis', $u && (int) $u['newsletter'] === 1
    && Db::value("SELECT source FROM consents WHERE user_id = ? AND type = 'newsletter'", [$u['id']]) === 'Registrierung über Einladungslink');
$row = Db::one('SELECT * FROM invites');
ok('Einladung verbraucht, Adresse und Nachricht geleert', $u && $row['user_id'] == $u['id'] && $row['email'] === null && $row['message'] === '' && $row['accepted_at'] !== null);
ok('Link nur einmal', (new Client($base))->get($link)->status === 410);
ok('Verwaltung zeigt den Spieler', str_contains($chef->get('/admin/einladungen')->body, 'MAXI') && str_contains($chef->body, 'angenommen'));

$link = $invite('tester@example.com');
$id = Db::value("SELECT id FROM invites WHERE email = 'tester@example.com'");
// Ein angemeldeter Spieler ohne Admin-Rolle ($g) kommt an nichts davon heran: Die Seiten gibt es für ihn nicht
$before = [(int) Db::value('SELECT COUNT(*) FROM invites'), (string) Db::value('SELECT token_hash FROM invites WHERE id = ?', [$id])];
preg_match('/name="csrf" value="([0-9a-f]+)"/', $g->get('/konto')->body, $t);
ok('Spieler ohne Admin-Rolle: Seite unsichtbar', $g->get('/admin/einladungen')->status === 404);
ok('Spieler ohne Admin-Rolle: kann nicht einladen', $g->post('/admin/einladungen', ['csrf' => $t[1], 'action' => 'einladen', 'email' => 'freund@example.com', 'lang' => 'de'])->status === 404);
ok('Spieler ohne Admin-Rolle: kann nicht umschalten', $g->post('/admin/einladungen', ['csrf' => $t[1], 'action' => 'schliessen'])->status === 404 && Invites::open());
ok('Spieler ohne Admin-Rolle: kann nicht erneut schicken oder zurückziehen', $g->post("/admin/einladungen/$id", ['csrf' => $t[1], 'action' => 'erneut'])->status === 404
    && $g->post("/admin/einladungen/$id", ['csrf' => $t[1], 'action' => 'zurueckziehen'])->status === 404);
ok('Spieler ohne Admin-Rolle: nichts verändert, nichts verschickt', $before === [(int) Db::value('SELECT COUNT(*) FROM invites'), (string) Db::value('SELECT token_hash FROM invites WHERE id = ?', [$id])]
    && !Users::byEmail('freund@example.com') && !Db::value("SELECT COUNT(*) FROM invites WHERE email = 'freund@example.com'") && mails() === []);
// Admin-Adresse mit richtigem Passwort, aber ohne den Code aus der App: noch nicht angemeldet
$chef2 = new Client($base);
$chef2->submit('/anmelden', '/anmelden', ['email' => 'chef@example.com', 'password' => PW]);
preg_match('/name="csrf" value="([0-9a-f]+)"/', $chef2->body, $t);
ok('Admin ohne Zwei-Faktor-Code: Seite gesperrt', str_contains($chef2->body, 'name="code"') && $chef2->get('/admin/einladungen')->location() === '/anmelden?next=%2Fadmin%2Feinladungen', $chef2->location());
ok('Admin ohne Zwei-Faktor-Code: kann nicht einladen', $chef2->post('/admin/einladungen', ['csrf' => $t[1] ?? '', 'action' => 'einladen', 'email' => 'freund@example.com', 'lang' => 'de'])->status === 303
    && str_starts_with($chef2->location(), '/anmelden') && !Db::value("SELECT COUNT(*) FROM invites WHERE email = 'freund@example.com'") && mails() === []);
$chef->submit('/admin/einladungen', "/admin/einladungen/$id", ['action' => 'erneut']);
$again = linkIn(mails()[0] ?? ['text' => '']);
ok('erneut schicken: neuer Link, alter ungültig', $again !== '' && $again !== $link && (new Client($base))->get($link)->status === 410);
$id = Db::value("SELECT id FROM invites WHERE email = 'tester@example.com'");
$chef->submit('/admin/einladungen', "/admin/einladungen/$id", ['action' => 'zurueckziehen']);
ok('zurückgezogen', !Db::value("SELECT COUNT(*) FROM invites WHERE email = 'tester@example.com'") && (new Client($base))->get($again)->status === 410);
$link = $invite('alt@example.com');
Db::run("UPDATE invites SET expires_at = ? WHERE email = 'alt@example.com'", [Db::time(-60)]);
ok('abgelaufen', (new Client($base))->get($link)->status === 410 && str_contains($chef->get('/admin/einladungen')->body, 'abgelaufen'));

(new Client($base))->submit('/registrieren', '/registrieren', ['name' => 'Halb', 'email' => 'halb@example.com', 'password' => PW]);
mails();
$link = $invite('halb@example.com');
$h = new Client($base);
$h->submit($link, '/registrieren', ['einladung' => substr($link, -64), 'name' => 'Ganz', 'password' => PW]);
$u = Users::byEmail('halb@example.com');
ok('ersetzt ein unbestätigtes Konto', $u && $u['name'] === 'GANZ' && $u['status'] === 'active');

$chef->submit('/admin/einladungen', '/admin/einladungen', ['action' => 'schliessen']);
$c = new Client($base);
ok('geschlossen: keine Links zur Registrierung', !str_contains($c->get('/')->body, 'href="/registrieren"') && !str_contains($c->get('/anmelden')->body, 'href="/registrieren"')
    && !str_contains($c->get('/spiele/testspiel')->body, 'href="/registrieren"'));
ok('geschlossen: Hinweis statt Formular', $c->get('/registrieren')->status === 403 && str_contains($c->body, 'nur mit Einladung'));
$c->submit('/anmelden', '/registrieren', ['name' => 'Heimlich', 'email' => 'heimlich@example.com', 'password' => PW]);
ok('geschlossen: auch direkt kein Konto', $c->status === 403 && !Users::byEmail('heimlich@example.com') && mails() === []);
$link = $invite('beta@example.com');
$b = new Client($base);
$b->submit($link, '/registrieren', ['einladung' => substr($link, -64), 'name' => 'Beta', 'password' => PW]);
ok('geschlossen: mit Einladung geht es', $b->location() === '/konto?m=willkommen');
$chef->submit('/admin/einladungen', '/admin/einladungen', ['action' => 'oeffnen']);
ok('wieder offen', $c->get('/registrieren')->status === 200 && str_contains($c->get('/')->body, 'href="/registrieren"'));
ok('Umschalten im Protokoll', (int) Db::value("SELECT COUNT(*) FROM audit_log WHERE action LIKE 'Registrierung%'") === 2);

group('Sprachen');
ok('Browsersprache wird erkannt', Lang::negotiate('fr-CH, fr;q=0.9, en;q=0.8') === 'fr' && Lang::negotiate('es, en-GB;q=0.7') === 'en'
    && Lang::negotiate('en;q=0.2, de;q=0.9') === 'de' && Lang::negotiate('') === 'de' && Lang::negotiate('es') === 'de');
$c = new Client($base);
$c->request('GET', '/anmelden', null, ['Accept-Language' => 'fr-FR,fr;q=0.9']);
ok('ohne Wahl gilt die Browsersprache', str_contains($c->body, '<html lang="fr"') && str_contains($c->body, "Mot de passe oublié\u{202F}?"));
$c->get('/sprache/en?zurueck=' . rawurlencode('/anmelden?next=/konto'));
ok('Sprachwechsel führt auf dieselbe Seite zurück', $c->status === 303 && $c->location() === '/anmelden?next=/konto' && ($c->cookies['lang'] ?? '') === 'en', $c->location());
$c->request('GET', '/anmelden', null, ['Accept-Language' => 'fr']);
ok('gewählte Sprache geht vor', str_contains($c->body, '<html lang="en"') && str_contains($c->body, 'Forgot your password?'));
ok('kein Sprung auf fremde Seiten', $c->get('/sprache/de?zurueck=//example.com')->location() === '/' && $c->get('/sprache/de?zurueck=https://example.com/')->location() === '/'
    && $c->get('/sprache/de?zurueck=' . rawurlencode('/\\example.com'))->location() === '/');
ok('unbekannte Sprache', $c->get('/sprache/xx')->status === 404);
$c->get('/sprache/en');
ok('Datenschutz in eigener Fassung', str_contains($c->get('/datenschutz')->body, '<h1>Privacy</h1>') && str_contains($c->body, 'German version of this page is the binding one'));
ok('Fehlerseiten übersetzt', $c->get('/gibts-nicht')->status === 404 && str_contains($c->body, 'Not found'));
ok('Spieltexte je Sprache', str_contains($c->get('/spiele/testspiel')->body, 'Good to know') && str_contains($c->get('/')->body, 'Create account'));
ok('Zahlen nach Sprache', View::number(186335) === '186.335' && Lang::with('en', fn () => View::number(186335)) === '186,335'
    && Lang::with('fr', fn () => View::number(186335)) === "186\u{202F}335");
ok('französische Satzzeichen', Lang::with('fr', fn () => t('Noch kein Konto?')) === "Pas encore de compte\u{202F}?" && Lang::current() === 'de');

$ada = new Client($base);
$ada->get('/sprache/en');
$ada->submit('/registrieren', '/registrieren', ['name' => 'Ada', 'email' => 'ada@example.com', 'password' => PW, 'newsletter' => '1']);
$mail = array_values(array_filter(mails(), fn ($m) => $m['to'] === 'ada@example.com'))[0] ?? ['subject' => '', 'text' => '', 'raw' => ''];
ok('Bestätigung in der Sprache der Registrierung', $mail['subject'] === 'Confirm your email address' && str_contains($mail['text'], 'Hi ADA,') && str_contains($mail['text'], 'Legal notice:'), $mail['subject']);
ok('Konto merkt sich die Sprache', Db::value("SELECT lang FROM users WHERE name = 'ADA'") === 'en');
$link = linkIn($mail);
$ada->submit($link, '/bestaetigen', ['token' => substr($link, -64), 'password' => PW, 'newsletter' => '1']);
ok('Hinweis nach dem Freischalten übersetzt', str_contains($ada->get('/konto?m=willkommen')->body, 'Welcome! Your account is activated.'));
ok('Einwilligung im gezeigten Wortlaut gespeichert', Db::value("SELECT c.wording FROM consents c JOIN users u ON u.id = c.user_id WHERE u.name = 'ADA' AND c.granted = 1") === Lang::dict('en')[Newsletter::WORDING]);
$home = $ada->get('/')->body;
ok('Kopfzeile mit Symbolen', str_contains($home, 'aria-label="Your account: ADA"') && str_contains($home, 'aria-label="Log out"') && str_contains($home, 'data-theme-toggle') && !str_contains($home, '>Log out<'));
ok('Begrüßung für alle Tageszeiten', str_contains($home, 'data-greeting data-name="ADA" data-hello="Hello, {name}" data-morning="Good morning, {name}" data-evening="Good evening, {name}"')
    && str_contains($home, 'Hello, <span class="arcade">ADA</span>'));
ok('keine Begrüßung für Gäste', !str_contains($c->get('/')->body, 'data-greeting'));
$ada->get('/sprache/fr');
ok('Sprachwechsel ändert die Sprache des Kontos', Db::value("SELECT lang FROM users WHERE name = 'ADA'") === 'fr');
$issue = Newsletter::compose(['subject' => 'Neu', 'body' => 'Hallo {{name}}'], Users::byEmail('ada@example.com'));
ok('Newsletter-Fuß in der Sprache des Empfängers', str_contains($issue['html'], 'Se désabonner de la newsletter') && str_contains($issue['text'], 'Mentions légales') && Lang::current() === 'de');

group('Übersetzungen vollständig');
$pattern = <<<'RE'
/\bt\('((?:[^'\\]|\\.)*)'/u
RE;
$used = [PlayerName::RULES => true, Newsletter::WORDING => true];
foreach ((new ReflectionClassConstant(Portal\Controllers\Account::class, 'MESSAGES'))->getValue() as $text) {
    $used[$text] = true;
}
$root = __DIR__ . '/..';
foreach (array_merge(glob("$root/src/*.php"), glob("$root/src/Controllers/*.php"), glob("$root/views/*.php"), ["$root/public/index.php"]) as $file) {
    preg_match_all($pattern, (string) file_get_contents($file), $m);
    foreach ($m[1] as $text) {
        $used[str_replace(["\\'", '\\\\'], ["'", '\\'], $text)] = true;
    }
}
foreach (['en' => 'Englisch', 'fr' => 'Französisch'] as $lang => $label) {
    $dict = Lang::dict($lang);
    $missing = array_keys(array_diff_key($used, $dict));
    $unused = array_keys(array_diff_key($dict, $used));
    $holes = array_filter(array_keys($dict), function ($de) use ($dict, $lang) {
        preg_match_all('/\{[a-z\/]+\}/', $de, $a);
        preg_match_all('/\{[a-z\/]+\}/', $dict[$de], $b);
        sort($a[0]);
        sort($b[0]);
        return $a[0] !== $b[0];
    });
    ok("$label: jeder Text übersetzt", !$missing, implode(' | ', array_slice($missing, 0, 3)));
    ok("$label: keine verwaisten Einträge", !$unused, implode(' | ', array_slice($unused, 0, 3)));
    ok("$label: Platzhalter vollständig", !$holes, implode(' | ', array_slice($holes, 0, 3)));
    foreach (['privacy'] as $view) {
        ok("$label: eigene Fassung von $view", is_file("$root/views/$view.$lang.php"));
    }
}

group('Aufräumen');
Db::run("UPDATE users SET created_at = ? WHERE status = 'pending'", [Db::time(-49 * 3600)]);
Db::run('UPDATE scores SET created_at = ? WHERE user_id IS NULL', [Db::time(-25 * 3600)]);
Db::run('UPDATE invites SET created_at = ? WHERE accepted_at IS NULL', [Db::time(-31 * 86400)]);
Cleanup::run();
ok('unbestätigte Konten gelöscht', !Db::value("SELECT COUNT(*) FROM users WHERE status = 'pending'"));
ok('Gast-Ergebnisse nach einem Tag gelöscht', !Db::value('SELECT COUNT(*) FROM scores WHERE user_id IS NULL'));
ok('ungenutzte Einladungen gelöscht, angenommene bleiben', !Db::value('SELECT COUNT(*) FROM invites WHERE accepted_at IS NULL') && (int) Db::value('SELECT COUNT(*) FROM invites') === 3);

group('Textauszeichnung');
ok('keine gefährlichen Links', !str_contains(Markup::html('[x](javascript:alert(1))'), '<a'));
ok('kein Ausbruch aus Attributen', !str_contains(Markup::html('[x](https://a.de/"onclick="x)'), '"onclick'));
ok('Listen', substr_count(Markup::html("- eins\n- zwei"), '<li>') === 2);

$errors = array_filter(file($log) ?: [], fn ($l) => preg_match('/Portal:|PHP (Warning|Notice|Fatal|Deprecated)/', $l));
ok('keine Fehler im Server-Protokoll', !$errors, implode('', array_slice($errors, 0, 5)));

echo "\n$passed bestanden, $failed fehlgeschlagen\n";
exit($failed ? 1 : 0);
