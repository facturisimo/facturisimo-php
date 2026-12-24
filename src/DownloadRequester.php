<?php

declare(strict_types=1);

namespace Facturisimo;

/**
 * Who asks for the PDF of an invoice.
 */
final class DownloadRequester
{
    /** Your staff. */
    public const ISSUER = 'issuer';

    /** The customer on the invoice. */
    public const CUSTOMER = 'customer';
}
