<?php

declare(strict_types=1);

namespace Facturisimo\Exception;

/**
 * The values of ApiException::$errorCode. New codes may appear in the API at any time.
 */
final class ErrorCode
{
    public const IDEMPOTENCY_KEY_REQUIRED = 'idempotency_key_required';

    public const UNAUTHENTICATED = 'unauthenticated';

    public const FORBIDDEN = 'forbidden';

    public const NOT_FOUND = 'not_found';

    public const IDEMPOTENCY_CONFLICT = 'idempotency_conflict';

    public const VALIDATION_FAILED = 'validation_failed';

    public const TOTAL_MISMATCH = 'total_mismatch';

    public const EFACTURA_DECISION_REQUIRED = 'efactura_decision_required';

    public const SERIES_NOT_FOUND = 'series_not_found';

    public const SERIES_RULE_VIOLATION = 'series_rule_violation';

    public const INVOICE_NOT_EDITABLE = 'invoice_not_editable';

    public const INVOICE_RULE_VIOLATION = 'invoice_rule_violation';

    public const COMPANY_ARCHIVED = 'company_archived';

    public const TOO_MANY_REQUESTS = 'too_many_requests';

    public const EMAIL_LIMIT_REACHED = 'email_limit_reached';

    public const PDF_UNAVAILABLE = 'pdf_unavailable';

    public const SERVER_ERROR = 'server_error';
}
