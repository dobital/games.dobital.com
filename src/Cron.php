<?php
declare(strict_types=1);

namespace Portal;

// Every few minutes: send pending emails and clean up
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
