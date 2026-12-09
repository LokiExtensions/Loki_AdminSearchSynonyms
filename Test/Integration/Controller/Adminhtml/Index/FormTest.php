<?php declare(strict_types=1);

namespace Loki\AdminSearchSynonyms\Test\Integration\Controller\Adminhtml\Index;

use Magento\Search\Api\Data\SynonymGroupInterfaceFactory;
use Magento\Search\Api\SynonymGroupRepositoryInterface;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\TestCase\AbstractBackendController;

/**
 * @magentoAppArea adminhtml
 */
class FormTest extends AbstractBackendController
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->resource = 'Magento_Search::synonyms';
        $this->uri = 'backend/loki_search_synonyms/index/form';
    }

    #[DbIsolation(true)]
    public function testFormRendersTheFieldsAndButtonsOfSearchSynonymsForm(): void
    {
        $om = Bootstrap::getObjectManager();
        $group = $om->get(SynonymGroupInterfaceFactory::class)->create();
        $group->setSynonymGroup('lokiform,lokiformalt');
        $group->setStoreId(0);
        $group->setWebsiteId(0);
        $group = $om->get(SynonymGroupRepositoryInterface::class)->save($group);

        $this->dispatch($this->uri.'/group_id/'.$group->getGroupId());

        $this->assertSame(200, $this->getResponse()->getHttpResponseCode());
        $body = (string)$this->getResponse()->getBody();
        $this->assertStringContainsString('LokiAdminUiFormComponent', $body);
        $this->assertStringContainsString('lokiform,lokiformalt', $body);
        $this->assertStringContainsString('data-name="scope_id"', $body);
        $this->assertStringContainsString('Save and Continue Edit', $body);
        $this->assertStringContainsString('Delete Synonym Group', $body);
        $this->assertStringContainsString('/search/synonyms/delete/group_id/'.$group->getGroupId().'/', $body);
    }

    public function testNewFormHasNoDeleteButton(): void
    {
        $this->dispatch($this->uri);

        $body = (string)$this->getResponse()->getBody();
        $this->assertStringContainsString('data-name="synonyms"', $body);
        $this->assertStringNotContainsString('Delete Synonym Group', $body);
    }
}
