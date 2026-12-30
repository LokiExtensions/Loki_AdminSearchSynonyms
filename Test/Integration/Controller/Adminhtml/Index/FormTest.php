<?php declare(strict_types=1);

namespace Loki\AdminSearchSynonyms\Test\Integration\Controller\Adminhtml\Index;

use Magento\Backend\Model\Session;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Message\ManagerInterface;
use Magento\Framework\Message\MessageInterface;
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

    #[DbIsolation(true)]
    public function testMissingGroupRedirectsToTheListingEvenWithPendingRetryData(): void
    {
        $om = Bootstrap::getObjectManager();
        $om->get(Session::class)->setData('form_data', [
            'group_id' => 999999,
            'synonyms' => 'pending,retry',
            'scope_id' => '0:0',
            'website_id' => '0',
            'store_id' => '0',
        ]);

        $this->dispatch($this->uri.'/group_id/999999');

        $this->assertRedirect($this->stringContains('loki_search_synonyms/index/index'));
        $this->assertStringNotContainsString('LokiAdminUiFormComponent', (string)$this->getResponse()->getBody());
        $messages = $om->get(ManagerInterface::class)->getMessages(false)->getItemsByType(MessageInterface::TYPE_ERROR);
        $this->assertCount(1, $messages);
        $this->assertSame('This synonyms group no longer exists.', current($messages)->getText());
    }

    #[DbIsolation(true)]
    public function testSavingAfterTheGroupWasDeletedCreatesNoGroup(): void
    {
        $this->getRequest()->setMethod('POST');
        $this->getRequest()->setPostValue([
            'group_id' => '999999',
            'synonyms' => 'deletedsubmit,deletedsubmitalt',
            'scope_id' => '0:0',
        ]);

        $this->dispatch('backend/search/synonyms/save');

        $connection = Bootstrap::getObjectManager()->get(ResourceConnection::class)->getConnection();
        $table = $connection->getTableName('search_synonyms');
        $this->assertSame(
            '0',
            (string)$connection->fetchOne("SELECT COUNT(*) FROM $table WHERE synonyms LIKE 'deletedsubmit%'")
        );
        $this->assertSame(
            '0',
            (string)$connection->fetchOne("SELECT COUNT(*) FROM $table WHERE group_id = 999999")
        );
    }
}
