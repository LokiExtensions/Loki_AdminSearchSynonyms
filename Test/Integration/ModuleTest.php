<?php declare(strict_types=1);

namespace Loki\AdminSearchSynonyms\Test\Integration;

use Magento\Framework\Module\ModuleList;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

class ModuleTest extends TestCase
{
    public function testIfModuleIsEnabled(): void
    {
        $this->assertTrue(Bootstrap::getObjectManager()->get(ModuleList::class)->has('Loki_AdminSearchSynonyms'));
    }
}
