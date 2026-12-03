<?php

declare(strict_types=1);

namespace Moox\EBilling\Support;

/**
 * Queue names for the e-billing jobs, read from e-billing.queues.
 */
final class EBillingQueues
{
    /**
     * Intake and master-data recheck jobs.
     */
    public static function processing(): string
    {
        return self::queue('processing');
    }

    /**
     * Artifact generation and validation (JVM-bound, 30-45 s per document).
     */
    public static function validation(): string
    {
        return self::queue('validation');
    }

    /**
     * Delivery of approved documents.
     */
    public static function delivery(): string
    {
        return self::queue('delivery');
    }

    /**
     * Review notifications and approval escalation scans.
     */
    public static function notifications(): string
    {
        return self::queue('notifications');
    }

    private static function queue(string $group): string
    {
        return (string) config("e-billing.queues.{$group}", 'default');
    }
}
