<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Request;

/**
 * Das Segment einer Detailadresse geht unveraendert ans Backend, das es aufloest.
 * Zeichenvorrat wie die Route im Backend ([A-Za-z0-9-], hoechstens 200 Zeichen);
 * \z statt $, damit ein abschliessender Zeilenumbruch nicht durchrutscht
 * (Port von TYPO3 PassthroughSegmentMapper::isValid).
 */
final class Segment
{
    private const PATTERN = '/^[A-Za-z0-9-]{1,200}\z/';

    public static function isValid(string $value): bool
    {
        return preg_match(self::PATTERN, $value) === 1;
    }
}
