<?php

declare(strict_types=1);

namespace Finansfatura;

// Typed errors for the Finansfatura API.
//
// Every failed HTTP call throws a FinansfaturaException (or a subclass) carrying
// the HTTP `status` and the parsed `body`, so callers branch on the kind of
// failure with `instanceof` instead of inspecting status codes by hand.
//
// `$retryable` encodes the API's retry table: 429/5xx are worth retrying with
// backoff, everything else needs the request fixed first.
//
// This file is loaded eagerly via Composer's "files" autoload (several classes +
// one helper function live here — PSR-4 wants one class per file).

class FinansfaturaException extends \RuntimeException
{
    public int $status;

    /** @var mixed parsed response body (array for JSON, string otherwise) */
    public $body;

    /** retry with increasing backoff, or fix the request first? */
    public bool $retryable = false;

    /** @param mixed $body */
    public function __construct(int $status, $body, ?string $message = null)
    {
        $rendered = is_string($body) ? $body : json_encode($body);
        parent::__construct($message ?? "[$status] $rendered");
        $this->status = $status;
        $this->body = $body;
    }
}

/** 400 / 422 — bad request body. `$body['errors']` lists the offending fields. */
class ValidationException extends FinansfaturaException {}

/** 401 — key/token missing, invalid, revoked or expired. */
class AuthException extends FinansfaturaException {}

/** 402 — not enough credits (kontör) to issue the document. */
class InsufficientCreditsException extends FinansfaturaException {}

/**
 * 403 — missing scope (invoice:read / invoice:write), or the endpoint is closed
 * to API keys entirely (ERROR_API_KEY_NOT_ALLOWED).
 */
class ScopeException extends FinansfaturaException {}

/**
 * 412 — e-invoice onboarding not finished. Invoicing fails but `createOrder()`
 * still works; the pending sales can be invoiced later.
 */
class OnboardingRequiredException extends FinansfaturaException {}

/**
 * 409 — conflict. `$errorCode` is the API's code (the body's `message`).
 *
 * `ERROR_IMPORT_IN_PROGRESS` / `ERROR_ISSUANCE_IN_PROGRESS` are NOT failures:
 * the same order (or document) is being created by another request right now —
 * it was sent twice at once. The other request creates it; retrying shortly
 * returns the existing one (`already_imported: true`). So these are
 * `retryable`, and `inProgress()` is true. Do not mark the order as failed.
 *
 * Any other 409 (e.g. `ERROR_TRANSACTION_ALREADY_INVOICED`) needs a decision,
 * not a retry.
 */
class ConflictException extends FinansfaturaException
{
    public const IN_PROGRESS_CODES = ['ERROR_IMPORT_IN_PROGRESS', 'ERROR_ISSUANCE_IN_PROGRESS'];

    public string $errorCode = '';

    /** @param mixed $body */
    public function __construct(int $status, $body, ?string $message = null)
    {
        parent::__construct($status, $body, $message);
        if (is_array($body)) {
            $code = $body['message'] ?? $body['code'] ?? '';
            $this->errorCode = is_string($code) ? $code : '';
        }
        $this->retryable = $this->inProgress();
    }

    /** Another request is creating the same thing right now; retry shortly. */
    public function inProgress(): bool
    {
        return in_array($this->errorCode, self::IN_PROGRESS_CODES, true);
    }
}

/** 429 — too many requests. Back off and retry. */
class RateLimitException extends FinansfaturaException
{
    public bool $retryable = true;
}

/** 5xx — gateway/provider or transient upstream. Safe to retry with the same Idempotency-Key. */
class ProviderException extends FinansfaturaException
{
    public bool $retryable = true;
}

/**
 * Map an HTTP status + parsed body to the right exception class.
 *
 * @param mixed $body
 */
function errorFromResponse(int $status, $body): FinansfaturaException
{
    switch ($status) {
        case 400:
        case 422: return new ValidationException($status, $body);
        case 401: return new AuthException($status, $body);
        case 402: return new InsufficientCreditsException($status, $body);
        case 403: return new ScopeException($status, $body);
        case 409: return new ConflictException($status, $body);
        case 412: return new OnboardingRequiredException($status, $body);
        case 429: return new RateLimitException($status, $body);
        default:
            return $status >= 500
                ? new ProviderException($status, $body)
                : new FinansfaturaException($status, $body);
    }
}
