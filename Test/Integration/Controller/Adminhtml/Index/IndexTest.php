<?php declare(strict_types=1);

namespace Loki\AdminSearchSynonyms\Test\Integration\Controller\Adminhtml\Index;

use Magento\TestFramework\TestCase\AbstractBackendController;

/**
 * @magentoAppArea adminhtml
 */
class IndexTest extends AbstractBackendController
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->resource = 'Magento_Search::synonyms';
        $this->uri = 'backend/loki_search_synonyms/index/index';
    }

    public function testGridRendersTheCoreListing(): void
    {
        $this->dispatch($this->uri);

        $this->assertSame(200, $this->getResponse()->getHttpResponseCode());
        $body = (string)$this->getResponse()->getBody();
        $this->assertStringContainsString('New Synonym Group', $body);
        $this->assertStringContainsString('search/synonyms/massDelete', $body);
        $this->assertStringContainsString('mui/export/gridToCsv', $body);
        $this->assertStringContainsString('id="grid-search"', $body);
    }
}
