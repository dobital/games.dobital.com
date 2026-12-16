<?php
declare(strict_types=1);

namespace Portal;

// Alle paar Minuten: wartende E-Mails verschicken und aufräumen
final class Cron
{
    public static function run(): string
    {
        $sent = MailQueue::run((int) Config::get('newsletter_batch'));
        Cleanup::run();
        Db::setMeta('cron_last', Db::time());
        return "$sent E-Mails verschickt";
    }
}
