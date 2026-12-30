<?php declare(strict_types=1);

namespace Loki\AdminSearchSynonyms\Test\Integration;

use Loki\AdminComponents\UiComponent\FormDefinitionProvider;
use Loki\AdminComponents\UiComponent\FormDefinitionReader;
use Loki\AdminComponents\UiComponent\ListingLoader;
use Loki\AdminComponents\UiComponent\OptionsNormalizer;
use Magento\Backend\Model\Session;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\AuthorizationInterface;
use Magento\Framework\Exception\AuthorizationException;
use Magento\Framework\ObjectManagerInterface;
use Magento\Framework\View\Element\UiComponent\ContextInterface;
use Magento\Framework\View\Element\UiComponent\DataProvider\DataProviderInterface;
use Magento\Framework\View\Element\UiComponentInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

#[AppArea('adminhtml')]
final class FormRecoveryTest extends TestCase
{
    protected function tearDown(): void
    {
        Bootstrap::getObjectManager()->get(Session::class)->unsetData('form_data');
        parent::tearDown();
    }

    public function testRejectedNewInputIsRecoveredAndConsumed(): void
    {
        $this->assertRecovery(null, []);
    }

    public function testRejectedEditInputOverridesSavedValues(): void
    {
        $this->assertRecovery(37, [
            'group_id' => 37,
            'synonyms' => 'saved,words',
            'scope_id' => '0:0',
        ]);
    }

    public function testOtherFormsDoNotConsumeSynonymRetryData(): void
    {
        $data = $this->retryData(null);
        $session = Bootstrap::getObjectManager()->get(Session::class);
        $session->setData('form_data', $data);
        $provider = $this->createProvider([]);

        self::assertSame([], $provider->getData('cms_page_form', null, 'cms/page'));
        self::assertSame([], $provider->getData('search_synonyms_form', null, 'other/route'));
        self::assertSame($data, $session->getData('form_data'));
    }

    public function testRecoveredValuesStayScopedOnTheSameProvider(): void
    {
        $session = Bootstrap::getObjectManager()->get(Session::class);
        $data = $this->retryData(37);
        $session->setData('form_data', $data);
        $other = ['group_id' => 38, 'synonyms' => 'other,group'];
        $provider = $this->createProvider([38 => $other]);

        self::assertSame($data, $provider->getData('search_synonyms_form', 37, 'search/synonyms'));
        self::assertSame($other, $provider->getData('search_synonyms_form', 38, 'search/synonyms'));
        self::assertSame([], $provider->getData('cms_page_form', 37, 'cms/page'));
        self::assertSame([], $provider->getData('search_synonyms_form', 37, 'other/route'));
    }

    public function testEditRetryDataDoesNotAppearOnTheNewForm(): void
    {
        $data = $this->retryData(37);
        $session = Bootstrap::getObjectManager()->get(Session::class);
        $session->setData('form_data', $data);

        self::assertSame([], $this->createProvider([])->getData('search_synonyms_form', null, 'search/synonyms'));
        self::assertSame($data, $session->getData('form_data'));
    }

    public function testNewRetryDataDoesNotAppearOnAnExistingGroup(): void
    {
        $data = $this->retryData(null);
        $session = Bootstrap::getObjectManager()->get(Session::class);
        $session->setData('form_data', $data);
        $saved = ['group_id' => 37, 'synonyms' => 'saved,words'];

        self::assertSame(
            $saved,
            $this->createProvider([37 => $saved])->getData('search_synonyms_form', 37, 'search/synonyms')
        );
        self::assertSame($data, $session->getData('form_data'));
    }

    public function testNumericStringIdentifierRecoversEditRetryData(): void
    {
        $data = $this->retryData(37);
        $session = Bootstrap::getObjectManager()->get(Session::class);
        $session->setData('form_data', $data);
        $saved = ['group_id' => 37, 'synonyms' => 'saved,words'];

        self::assertSame(
            $data,
            $this->createProvider([37 => $saved])->getData('search_synonyms_form', '37', 'search/synonyms')
        );
        self::assertNull($session->getData('form_data'));
    }

    public function testIdentityChangesAfterConsumptionReturnSavedOrDefaultData(): void
    {
        $data = $this->retryData(37);
        $session = Bootstrap::getObjectManager()->get(Session::class);
        $session->setData('form_data', $data);
        $other = ['group_id' => 38, 'synonyms' => 'other,group'];
        $provider = $this->createProvider([38 => $other]);

        self::assertSame($data, $provider->getData('search_synonyms_form', 37, 'search/synonyms'));
        self::assertNull($session->getData('form_data'));
        self::assertSame([], $provider->getData('search_synonyms_form', null, 'search/synonyms'));
        self::assertSame($other, $provider->getData('search_synonyms_form', 38, 'search/synonyms'));
        self::assertSame($data, $provider->getData('search_synonyms_form', 37, 'search/synonyms'));
    }

    public function testDeniedReadLeavesRetryDataUnconsumed(): void
    {
        $data = $this->retryData(null);
        $session = Bootstrap::getObjectManager()->get(Session::class);
        $session->setData('form_data', $data);

        try {
            $this->createProvider([], false)->getData('search_synonyms_form', null, 'search/synonyms');
            self::fail('An unauthorized form read must be rejected.');
        } catch (AuthorizationException) {
            self::assertSame($data, $session->getData('form_data'));
        }
    }

    public function testUnrelatedSessionDataIsNotConsumedOrExposed(): void
    {
        $data = ['title' => 'Unrelated form', 'group_id' => null];
        $session = Bootstrap::getObjectManager()->get(Session::class);
        $session->setData('form_data', $data);

        self::assertSame([], $this->createProvider([])->getData('search_synonyms_form', null, 'search/synonyms'));
        self::assertSame($data, $session->getData('form_data'));
    }

    public function testAnotherGroupDoesNotReceiveOrConsumeRetryData(): void
    {
        $data = $this->retryData(37);
        $session = Bootstrap::getObjectManager()->get(Session::class);
        $session->setData('form_data', $data);
        $saved = ['group_id' => 38, 'synonyms' => 'other,group'];

        self::assertSame(
            $saved,
            $this->createProvider([38 => $saved])->getData('search_synonyms_form', 38, 'search/synonyms')
        );
        self::assertSame($data, $session->getData('form_data'));
    }

    private function assertRecovery(?int $identifier, array $saved): void
    {
        $data = $this->retryData($identifier);
        $session = Bootstrap::getObjectManager()->get(Session::class);
        $session->setData('form_data', $data);
        $provider = $this->createProvider($identifier === null ? [] : [$identifier => $saved]);

        self::assertSame($data, $provider->getData('search_synonyms_form', $identifier, 'search/synonyms'));
        self::assertNull($session->getData('form_data'));
        self::assertSame($data, $provider->getData('search_synonyms_form', $identifier, 'search/synonyms'));

        $nextProvider = $this->createProvider($identifier === null ? [] : [$identifier => $saved]);
        self::assertSame(
            $saved,
            $nextProvider->getData('search_synonyms_form', $identifier, 'search/synonyms')
        );
    }

    private function retryData(?int $identifier): array
    {
        return [
            'group_id' => $identifier,
            'synonyms' => 'rejected,words',
            'scope_id' => '1:2',
            'website_id' => '1',
            'store_id' => '2',
            'mergeOnConflict' => 'false',
        ];
    }

    private function createProvider(array $items, bool $allowed = true): FormDefinitionProvider
    {
        $dataProvider = $this->createStub(DataProviderInterface::class);
        $dataProvider->method('getConfigData')->willReturn(['aclResource' => 'Magento_Search::synonyms']);
        $dataProvider->method('getData')->willReturn($items);
        $context = $this->createStub(ContextInterface::class);
        $context->method('getDataProvider')->willReturn($dataProvider);
        $form = $this->createStub(UiComponentInterface::class);
        $form->method('getContext')->willReturn($context);
        $loader = $this->createStub(ListingLoader::class);
        $loader->method('load')->willReturn($form);
        $loader->method('runInRoute')->willReturnCallback(static fn (string $route, callable $callback) => $callback());
        $authorization = $this->createStub(AuthorizationInterface::class);
        $authorization->method('isAllowed')->willReturn($allowed);

        return Bootstrap::getObjectManager()->create(FormDefinitionProvider::class, [
            'componentLoader' => $loader,
            'formDefinitionReader' => new FormDefinitionReader(
                $this->createStub(ObjectManagerInterface::class),
                $this->createStub(OptionsNormalizer::class),
                $authorization
            ),
            'request' => Bootstrap::getObjectManager()->get(RequestInterface::class),
        ]);
    }
}
