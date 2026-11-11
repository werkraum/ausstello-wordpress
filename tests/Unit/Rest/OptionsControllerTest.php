<?php

declare(strict_types=1);

namespace Werkraum\Ausstello\Tests\Unit\Rest;

use Brain\Monkey\Functions;
use Werkraum\Ausstello\Client\FetchFailed;
use Werkraum\Ausstello\Client\FetchResult;
use Werkraum\Ausstello\Rest\OptionsController;
use Werkraum\Ausstello\Tests\Unit\Support\Fixture;
use Werkraum\Ausstello\Tests\Unit\TestCase;

final class OptionsControllerTest extends TestCase
{
    private Fixture $fixture;

    /**
     * @param list<FetchResult|FetchFailed> $answers
     */
    private function controller(array $answers): OptionsController
    {
        $this->fixture = new Fixture($answers);

        return new OptionsController($this->fixture->client());
    }

    /**
     * @param array<string, mixed> $data
     */
    private static function json(array $data): FetchResult
    {
        return new FetchResult(200, (string) json_encode($data));
    }

    public function test_registersTheRouteOnlyForEditors(): void
    {
        $route = null;
        Functions\expect('register_rest_route')->once()->andReturnUsing(function (string $namespace, string $path, array $args) use (&$route): bool {
            $route = [$namespace, $path, $args];

            return true;
        });
        $controller = $this->controller([]);

        $controller->registerRoutes();

        self::assertNotNull($route);
        self::assertSame(['ausstello/v1', '/optionen'], [$route[0], $route[1]]);
        self::assertSame('GET', $route[2]['methods']);

        Functions\expect('current_user_can')->once()->with('edit_posts')->andReturn(false);
        self::assertFalse(($route[2]['permission_callback'])());
        Functions\expect('current_user_can')->once()->with('edit_posts')->andReturn(true);
        self::assertTrue(($route[2]['permission_callback'])());
    }

    public function test_mapsTheBackendOptionsToPresetKeys(): void
    {
        $data = $this->controller([self::json([
            'locations' => [['id' => 1, 'name' => 'Auenpark', 'areaOf' => null]],
            'tags' => [['id' => 3, 'name' => 'Kinder']],
            'primary_categories' => [['id' => 1, 'name' => 'Musik & Bühne']],
            'secondary_categories' => [['id' => 9, 'name' => 'Für Familien']],
        ])])->options();

        self::assertTrue($data['available']);
        self::assertSame([['id' => 1, 'name' => 'Auenpark', 'depth' => 0]], $data['locations']);
        self::assertSame([['id' => 3, 'name' => 'Kinder', 'depth' => 0]], $data['tags']);
        self::assertSame([['id' => 1, 'name' => 'Musik & Bühne', 'depth' => 0]], $data['primary_category']);
        self::assertSame([['id' => 9, 'name' => 'Für Familien', 'depth' => 0]], $data['secondary_category']);
        self::assertSame(['optionen'], $this->fixture->requestedPaths());
    }

    public function test_locationsAreIndentedBelowTheirArea(): void
    {
        $data = $this->controller([self::json(['locations' => [
            ['id' => 16, 'name' => 'Bienenpavillon', 'areaOf' => 1],
            ['id' => 2, 'name' => 'Festwiese', 'areaOf' => null],
            ['id' => 1, 'name' => 'Auenpark', 'areaOf' => null],
            ['id' => 20, 'name' => 'Imkerstand', 'areaOf' => 16],
            ['id' => 12, 'name' => 'Blumenhalle', 'areaOf' => 1],
            ['id' => 30, 'name' => 'Waise', 'areaOf' => 99],
        ]])])->options();

        self::assertSame([
            ['id' => 2, 'name' => 'Festwiese', 'depth' => 0],
            ['id' => 1, 'name' => 'Auenpark', 'depth' => 0],
            ['id' => 16, 'name' => 'Bienenpavillon', 'depth' => 1],
            ['id' => 20, 'name' => 'Imkerstand', 'depth' => 2],
            ['id' => 12, 'name' => 'Blumenhalle', 'depth' => 1],
            ['id' => 30, 'name' => 'Waise', 'depth' => 0],
        ], $data['locations']);
    }

    public function test_cyclicAreasDoNotLoop(): void
    {
        $data = $this->controller([self::json(['locations' => [
            ['id' => 1, 'name' => 'A', 'areaOf' => 2],
            ['id' => 2, 'name' => 'B', 'areaOf' => 1],
        ]])])->options();

        self::assertSame([1, 2], array_column($data['locations'], 'id'));
    }

    public function test_brokenEntriesAreDropped(): void
    {
        $data = $this->controller([self::json([
            'tags' => [['id' => '3', 'name' => 'x'], ['name' => 'ohne Id'], ['id' => 4], 'kaputt', ['id' => 5, 'name' => 'ok']],
            'locations' => 'kaputt',
        ])])->options();

        self::assertSame([['id' => 5, 'name' => 'ok', 'depth' => 0]], $data['tags']);
        self::assertSame([], $data['locations']);
    }

    public function test_backendDownGivesEmptyListsAndAHint(): void
    {
        $data = $this->controller([new FetchFailed('down')])->options();

        self::assertSame(['available' => false, 'locations' => [], 'tags' => [], 'primary_category' => [], 'secondary_category' => []], $data);
    }
}
