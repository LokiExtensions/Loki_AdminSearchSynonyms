<?php declare(strict_types=1);

namespace Loki\AdminSearchSynonyms\Test\Eris;

use Eris\Generators;
use Eris\TestTrait;
use Loki\AdminComponents\UiComponent\FormDefinitionProvider;
use Loki\AdminSearchSynonyms\Test\Unit\Traits\CreatesRecoveryPlugin;
use PHPUnit\Framework\TestCase;

final class FormRecoveryTest extends TestCase
{
    use TestTrait;
    use CreatesRecoveryPlugin;

    public function testGeneratedRetryValuesStayScopedAndAreNotReplayedForAnotherProvider(): void
    {
        $this->forAll(Generators::choose(1, 100000), Generators::string())
            ->then(function (int $identifier, string $synonyms): void {
                $expected = $this->retryData($identifier, $synonyms);
                $data = $expected;
                $plugin = $this->createRecoveryPlugin($data);
                $provider = $this->createStub(FormDefinitionProvider::class);

                self::assertSame([], $plugin->afterGetData(
                    $provider, [], 'search_synonyms_form', $identifier + 1, 'search/synonyms'
                ));
                self::assertSame($expected, $data);
                self::assertSame($expected, $plugin->afterGetData(
                    $provider, [], 'search_synonyms_form', $identifier, 'search/synonyms'
                ));
                self::assertNull($data);
                self::assertSame([], $plugin->afterGetData(
                    $provider, [], 'other_form', $identifier, 'search/synonyms'
                ));
                self::assertSame([], $plugin->afterGetData(
                    $provider, [], 'search_synonyms_form', $identifier, 'other/route'
                ));
                self::assertSame([], $plugin->afterGetData(
                    $this->createStub(FormDefinitionProvider::class),
                    [],
                    'search_synonyms_form',
                    $identifier,
                    'search/synonyms'
                ));
            });
    }
}
