<?php
// Copy to config.php and fill in. config.php is not committed to the repository.
return [
    // Portal address without a trailing slash. All links in emails are built from it.
    'base_url' => 'https://games.dobital.com',

    // 64 hex characters, generate with: php -r 'echo bin2hex(random_bytes(32)), "\n";'
    // Never change it afterwards: it protects 2FA secrets and unsubscribe links.
    'app_key' => '',

    'db' => [
        'dsn' => 'mysql:host=localhost;dbname=DATENBANK;charset=utf8mb4',
        'user' => 'BENUTZER',
        'password' => 'PASSWORT',
    ],

    'mail' => [
        // smtp (recommended), mail (PHP's mail() function) or log (writes to var/mail, for development)
        'transport' => 'smtp',
        'from' => 'games@dobital.com',
        'from_name' => 'Dobital Games',
        'reply_to' => 'info@dobital.com',
        'smtp' => [
            'host' => 'SMTP-SERVER',
            'port' => 587,
            'secure' => 'starttls', // starttls (587) or ssl (465)
            'user' => 'BENUTZER',
            'password' => 'PASSWORT',
        ],
    ],

    // Accounts with these confirmed email addresses are always admins, whatever role the account has:
    // the way in for the first admin. Further admins and test players get their role in the admin area.
    // The admin area (/admin) still needs two-factor login.
    'admin_emails' => ['info@dobital.com'],

    // Newsletter: at most this many emails per cron run. Adjust to your web host's limit.
    'newsletter_batch' => 50,

    // Only needed if your web host can only run cron jobs by calling a URL:
    // enter a long random string, then have https://…/cron/THAT_STRING called.
    'cron_key' => '',

    'imprint_url' => 'https://dobital.com/impressum.html',
];
