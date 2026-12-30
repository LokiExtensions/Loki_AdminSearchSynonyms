<?php declare(strict_types=1);

namespace Loki\AdminSearchSynonyms\Test\Unit\Plugin;

use Loki\AdminComponents\UiComponent\FormDefinitionProvider;
use Loki\AdminSearchSynonyms\Test\Unit\Traits\CreatesRecoveryPlugin;
use PHPUnit\Framework\TestCase;

final class RecoverFormDataTest extends TestCase
{
    use CreatesRecoveryPlugin;

    public function testRetryIsConsumedOnceAndMemoizedOnlyForItsProviderAndIdentifier(): void
    {
        foreach ([null, 37] as $identifier) {
            $expected = $this->retryData($identifier);
            $data = $expected;
            $plugin = $this->createRecoveryPlugin($data);
            $provider = $this->createStub(FormDefinitionProvider::class);

            self::assertSame($expected, $plugin->afterGetData(
                $provider, [], 'search_synonyms_form', $identifier, 'search/synonyms'
            ));
            self::assertNull($data);
            self::assertSame($expected, $plugin->afterGetData(
                $provider, [], 'search_synonyms_form', $identifier, 'search/synonyms'
            ));
            self::assertSame([], $plugin->afterGetData(
                $provider, [], 'search_synonyms_form', 38, 'search/synonyms'
            ));
            self::assertSame([], $plugin->afterGetData(
                $this->createStub(FormDefinitionProvider::class), [], 'search_synonyms_form', $identifier, 'search/synonyms'
            ));
        }
    }

    public function testRecoveryDoesNotExposeUnrelatedSessionFields(): void
    {
        $expected = $this->retryData(null);
        $data = $expected + ['form_key' => 'not-form-data', 'unrelated' => 'private'];
        $plugin = $this->createRecoveryPlugin($data);

        self::assertSame($expected, $plugin->afterGetData(
            $this->createStub(FormDefinitionProvider::class), [], 'search_synonyms_form', null, 'search/synonyms'
        ));
    }

    public function testDisabledDependenciesLeaveRetryDataUntouched(): void
    {
        $expected = $this->retryData(null);
        $data = $expected;
        $plugin = $this->createRecoveryPlugin($data, false);

        self::assertSame([], $plugin->afterGetData(
            $this->createStub(FormDefinitionProvider::class), [], 'search_synonyms_form', null, 'search/synonyms'
        ));
        self::assertSame($expected, $data);
    }

    public function testIncompleteOrMalformedRetryDataIsNotConsumed(): void
    {
        foreach ([
            ['title' => 'Another form'],
            array_replace($this->retryData(null), ['group_id' => []]),
            array_replace($this->retryData(null), ['synonyms' => []]),
            array_replace($this->retryData(null), ['scope_id' => null]),
        ] as $expected) {
            $data = $expected;
            $plugin = $this->createRecoveryPlugin($data);
            self::assertSame([], $plugin->afterGetData(
                $this->createStub(FormDefinitionProvider::class), [], 'search_synonyms_form', null, 'search/synonyms'
            ));
            self::assertSame($expected, $data);
        }
    }
}
