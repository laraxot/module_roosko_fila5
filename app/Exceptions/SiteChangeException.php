<?php

declare(strict_types=1);

namespace Modules\Roosko\Exceptions;

/**
 * Proposta di modifica di un cantiere non registrabile o non decidibile (story 08).
 */
class SiteChangeException extends RooskoException
{
    public static function notOwnSite(): self
    {
        return new self(self::translated('site_change.not_own_site'));
    }

    public static function nothingChanged(): self
    {
        return new self(self::translated('site_change.nothing_changed'));
    }

    public static function pendingExists(string $site): self
    {
        return new self(self::translated('site_change.pending_exists', ['site' => $site]));
    }

    public static function invalidRentriNumber(string $value): self
    {
        return new self(self::translated('site_change.invalid_rentri_number', ['value' => $value]));
    }

    public static function outdated(string $field, string $expected, string $current): self
    {
        return new self(self::translated('site_change.outdated', ['field' => $field, 'expected' => $expected, 'current' => $current]));
    }

    public static function siteGone(): self
    {
        return new self(self::translated('site_change.site_gone'));
    }

    public static function reasonRequired(): self
    {
        return new self(self::translated('site_change.reason_required'));
    }

    public static function notRequester(): self
    {
        return new self(self::translated('site_change.not_requester'));
    }
}
