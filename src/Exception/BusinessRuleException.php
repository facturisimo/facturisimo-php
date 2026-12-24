<?php

declare(strict_types=1);

namespace Facturisimo\Exception;

/**
 * 422: a business rule refuses the action ($errorCode: series_not_found, series_rule_violation, invoice_not_editable,
 * invoice_rule_violation, company_archived). The message says which.
 */
final class BusinessRuleException extends ApiException {}
