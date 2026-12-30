<?php declare(strict_types=1);

namespace Loki\AdminSearchSynonyms\Test\Integration\Controller\Adminhtml\Index;

use Magento\Framework\Module\Manager;
use Magento\Framework\Module\ModuleListInterface;
use Magento\Framework\Registry;
use Magento\Search\Controller\RegistryConstants;
use Magento\TestFramework\TestCase\AbstractBackendController;

class DependencyTest extends AbstractBackendController
{
    private ?Manager $originalModuleManager = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->resource = 'Magento_Search::synonyms';
        $this->uri = 'backend/loki_search_synonyms/index/index';
    }

    protected function tearDown(): void
    {
        try {
            if ($this->originalModuleManager !== null) {
                $this->_objectManager->addSharedInstance($this->originalModuleManager, Manager::class);
            }
        } finally {
            parent::tearDown();
        }
    }

    public function testListingIsUnavailableWithoutAdminComponents(): void
    {
        $this->assertDependencyDisabled('Loki_AdminComponents', 'index');
    }

    public function testFormIsUnavailableWithoutAdminComponents(): void
    {
        $this->assertDependencyDisabled('Loki_AdminComponents', 'form');
    }

    public function testListingIsUnavailableWithoutComponents(): void
    {
        $this->assertDependencyDisabled('Loki_Components', 'index');
    }

    public function testFormIsUnavailableWithoutComponents(): void
    {
        $this->assertDependencyDisabled('Loki_Components', 'form');
    }

    public function testListingIsUnavailableWithoutSearch(): void
    {
        $this->assertDependencyDisabled('Magento_Search', 'index');
    }

    public function testFormIsUnavailableWithoutSearch(): void
    {
        $this->assertDependencyDisabled('Magento_Search', 'form');
    }

    public function testListingIsUnavailableWithoutUi(): void
    {
        $this->assertDependencyDisabled('Magento_Ui', 'index');
    }

    public function testFormIsUnavailableWithoutUi(): void
    {
        $this->assertDependencyDisabled('Magento_Ui', 'form');
    }

    public function testRequiredEnabledConfigurationRendersListing(): void
    {
        $this->assertRequiredConfiguration();
        $this->dispatch($this->uri);
        $this->assertSame(200, $this->getResponse()->getHttpResponseCode());
        $this->assertStringContainsString('id="grid-search"', $this->getResponse()->getBody());
        $this->assertStringContainsString('search/synonyms/massDelete', $this->getResponse()->getBody());
    }

    public function testRequiredEnabledConfigurationRendersForm(): void
    {
        $this->assertRequiredConfiguration();
        $this->dispatch('backend/loki_search_synonyms/index/form');
        $this->assertSame(200, $this->getResponse()->getHttpResponseCode());
        $this->assertStringContainsString('data-name="synonyms"', $this->getResponse()->getBody());
        $this->assertStringContainsString('data-name="scope_id"', $this->getResponse()->getBody());
    }

    private function assertRequiredConfiguration(): void
    {
        $manager = $this->_objectManager->get(Manager::class);
        foreach (['Magento_Backend', 'Magento_Search', 'Magento_Ui', 'Loki_Components', 'Loki_AdminComponents'] as $module) {
            $this->assertTrue($manager->isEnabled($module), $module.' must be enabled for this configuration.');
        }
    }

    private function assertDependencyDisabled(string $disabledModule, string $action): void
    {
        $this->assertRequiredConfiguration();
        $this->originalModuleManager = $this->_objectManager->get(Manager::class);
        $enabledModules = $this->_objectManager->get(ModuleListInterface::class)->getNames();
        $moduleList = $this->createMock(ModuleListInterface::class);
        $moduleList->method('has')->willReturnCallback(
            static fn (string $module): bool => $module !== $disabledModule
                && in_array($module, $enabledModules, true)
        );
        $manager = $this->_objectManager->create(Manager::class, ['moduleList' => $moduleList]);
        $this->_objectManager->addSharedInstance($manager, Manager::class);
        $this->assertFalse($manager->isEnabled($disabledModule));

        $registry = $this->_objectManager->get(Registry::class);
        $registry->unregister(RegistryConstants::SEARCH_SYNONYMS);
        $this->dispatch('backend/loki_search_synonyms/index/'.$action);

        $this->assertSame(
            404,
            $this->getResponse()->getHttpResponseCode(),
            $disabledModule.' is disabled: the controller must stop before creating its Loki page.'
        );
        $this->assertSame('loki_search_synonyms_index_'.$action, $this->getRequest()->getFullActionName());
        $this->assertNull($registry->registry(RegistryConstants::SEARCH_SYNONYMS));
        $body = (string)$this->getResponse()->getBody();
        $this->assertStringNotContainsString('id="grid-search"', $body);
        $this->assertStringNotContainsString('LokiAdminUiFormComponent', $body);
    }
}
