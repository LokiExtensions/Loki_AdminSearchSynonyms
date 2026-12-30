<?php declare(strict_types=1);

namespace Loki\AdminSearchSynonyms\Test\Unit\Traits;

use Loki\AdminSearchSynonyms\Plugin\RecoverFormData;
use Magento\Backend\Model\Session;
use Magento\Framework\Module\Manager;

trait CreatesRecoveryPlugin
{
    private function createRecoveryPlugin(?array &$data, bool $enabled = true): RecoverFormData
    {
        $session = $this->createStub(Session::class);
        $session->method('getData')->willReturnCallback(static function () use (&$data): ?array {
            return $data;
        });
        $session->method('__call')->willReturnCallback(static function (string $method) use (&$data, $session): Session {
            if ($method === 'unsetData') {
                $data = null;
            }
            return $session;
        });
        $manager = $this->createStub(Manager::class);
        $manager->method('isEnabled')->willReturn($enabled);

        return new RecoverFormData($session, $manager);
    }

    private function retryData(?int $identifier, string $synonyms = 'rejected,words'): array
    {
        return [
            'group_id' => $identifier,
            'synonyms' => $synonyms,
            'scope_id' => '1:2',
            'website_id' => '1',
            'store_id' => '2',
            'mergeOnConflict' => 'false',
        ];
    }
}
