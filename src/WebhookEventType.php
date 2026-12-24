<?php

declare(strict_types=1);

namespace Facturisimo;

/**
 * The values of WebhookEvent::$type. New events may appear at any time: ignore the ones you do not know.
 */
final class WebhookEventType
{
    public const EFACTURA_STATUS_CHANGED = 'invoice.efactura_status_changed';

    public const PAYMENT_STATUS_CHANGED = 'invoice.payment_status_changed';

    public const STORNOED = 'invoice.stornoed';

    public const UPDATED = 'invoice.updated';

    public const SUPPLIER_INVOICE_RECEIVED = 'supplier_invoice.received';

    /** Sent on demand from the API clients page. */
    public const TEST = 'webhook.test';
}
