<?php

declare(strict_types=1);

namespace Facturisimo;

/**
 * The values of Invoice::$efacturaStatus. New values may appear in the API at any time.
 */
final class EfacturaStatus
{
    /** Issued, waits for its moment (Invoice::$efacturaSendAfter). */
    public const PENDING = 'pending';

    /** Technical problem; Facturisimo tries again by itself. */
    public const FAILED = 'failed';

    /** Sent to ANAF, waits for the validation; can no longer be edited. */
    public const UPLOADED = 'uploaded';

    /** Accepted by ANAF; corrected only by a storno. */
    public const VALIDATED = 'validated';

    /** Refused by ANAF: correct it with an update, or reverse it. */
    public const REJECTED = 'rejected';

    /** Does not go to eFactura. */
    public const NOT_APPLICABLE = 'not_applicable';
}
