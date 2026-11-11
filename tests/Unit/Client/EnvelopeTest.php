<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Tests\Unit\Client;

use PHPUnit\Framework\TestCase;
use Werkraum\Ausstello\Client\Envelope;

final class EnvelopeTest extends TestCase
{
    /**
     * @param array<string, mixed> $override
     * @return array<string, mixed>
     */
    public static function valid(array $override = []): array
    {
        return $override + [
            'version' => 2,
            'status' => 200,
            'html' => '<div class="ausstello"></div>',
            'head' => ['title' => 'T', 'titleSuffix' => null, 'description' => null, 'canonical' => null, 'robots' => 'index,follow', 'meta' => [], 'links' => [], 'jsonLd' => []],
            'assets' => ['css' => [], 'js' => [], 'inlineCss' => ''],
            'cache' => ['maxAge' => 60],
        ];
    }

    public function test_fromArray_readsTheContract(): void
    {
        $envelope = Envelope::fromArray(self::valid());

        self::assertNotNull($envelope);
        self::assertTrue($envelope->available);
        self::assertSame(200, $envelope->status);
        self::assertSame(60, $envelope->maxAge);
        self::assertFalse($envelope->isNotFound());
    }

    public function test_fromArray_rejectsOtherVersionsAndBrokenShapes(): void
    {
        self::assertNull(Envelope::fromArray(self::valid(['version' => 1])));
        self::assertNull(Envelope::fromArray(self::valid(['version' => '2'])));
        self::assertNull(Envelope::fromArray(['version' => 2, 'status' => 200]));
        self::assertNull(Envelope::fromArray(self::valid(['html' => ['x']])));
        self::assertNull(Envelope::fromArray(self::valid(['status' => '200'])));
        self::assertNull(Envelope::fromArray(self::valid(['head' => 'x'])));
        self::assertNull(Envelope::fromArray(self::valid(['assets' => null])));
    }

    public function test_fromArray_defaultsMaxAgeToSixty(): void
    {
        $data = self::valid();
        unset($data['cache']);

        self::assertSame(60, Envelope::fromArray($data)?->maxAge);
    }

    public function test_notFound(): void
    {
        self::assertTrue(Envelope::fromArray(self::valid(['status' => 404]))?->isNotFound());
        self::assertTrue(Envelope::notFound()->isNotFound());
        self::assertTrue(Envelope::notFound()->available);
    }

    public function test_unavailable(): void
    {
        self::assertFalse(Envelope::unavailable()->available);
        self::assertSame(503, Envelope::unavailable()->status);
    }
}
