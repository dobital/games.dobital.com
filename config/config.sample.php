<?php
// Kopie als config.php anlegen und ausfüllen. config.php wird nicht ins Repository übernommen.
return [
    // Adresse des Portals ohne Schrägstrich am Ende. Alle Links in E-Mails entstehen daraus.
    'base_url' => 'https://games.dobital.com',

    // 64 Hex-Zeichen, erzeugen mit: php -r 'echo bin2hex(random_bytes(32)), "\n";'
    // Danach nicht mehr ändern: Damit sind 2FA-Schlüssel und Abmeldelinks geschützt.
    'app_key' => '',

    'db' => [
        'dsn' => 'mysql:host=localhost;dbname=DATENBANK;charset=utf8mb4',
        'user' => 'BENUTZER',
        'password' => 'PASSWORT',
    ],

    'mail' => [
        // smtp (empfohlen), mail (PHP-Funktion mail()) oder log (schreibt nach var/mail, für die Entwicklung)
        'transport' => 'smtp',
        'from' => 'games@dobital.com',
        'from_name' => 'Dobital Games',
        'reply_to' => 'info@dobital.com',
        'smtp' => [
            'host' => 'SMTP-SERVER',
            'port' => 587,
            'secure' => 'starttls', // starttls (587) oder ssl (465)
            'user' => 'BENUTZER',
            'password' => 'PASSWORT',
        ],
    ],

    // Konten mit diesen bestätigten E-Mail-Adressen dürfen in die Verwaltung (/admin),
    // sobald sie die Zwei-Faktor-Anmeldung eingerichtet haben.
    'admin_emails' => ['info@dobital.com'],

    // Newsletter: höchstens so viele E-Mails pro Cron-Lauf. An das Limit des Webhosters anpassen.
    'newsletter_batch' => 50,

    // Nur nötig, wenn der Webhoster Cronjobs ausschließlich per URL aufrufen kann:
    // lange Zufallszeichenkette eintragen, dann https://…/cron/ZEICHENKETTE aufrufen lassen.
    'cron_key' => '',

    'imprint_url' => 'https://dobital.com/impressum.html',
];
