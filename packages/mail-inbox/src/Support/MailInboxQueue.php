<?php

declare(strict_types=1);

namespace Moox\MailInbox\Support;

/**
 * Queue name for the mail-inbox jobs, read from mail-inbox.queue.
 */
final class MailInboxQueue
{
    public static function name(): string
    {
        return (string) config('mail-inbox.queue', 'default');
    }
}
