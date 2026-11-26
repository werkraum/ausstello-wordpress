<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Tests\Unit\Admin;

use PHPUnit\Framework\TestCase;
use Werkraum\Ausstello\Admin\BackLink;

final class BackLinkTest extends TestCase
{
    public function test_readsTheBackLink(): void
    {
        $html = '<div><a class="ausstello-share" href="https://site.example/teilen">teilen</a>'
            . '<a class="ausstello-back btn" href="https://site.example/veranstaltungen?a=1&amp;b=2" target="_top"><svg></svg> zurück</a></div>';

        self::assertSame('https://site.example/veranstaltungen?a=1&b=2', BackLink::fromHtml($html));
    }

    public function test_noBackLink(): void
    {
        self::assertNull(BackLink::fromHtml('<div><a class="ausstello-back-to-top" href="#top">nach oben</a></div>'));
        self::assertNull(BackLink::fromHtml('<a class="ausstello-back" href="">zurück</a>'));
        self::assertNull(BackLink::fromHtml(''));
    }
}
