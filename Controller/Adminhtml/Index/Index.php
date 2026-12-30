<?php declare(strict_types=1);

namespace Loki\AdminSearchSynonyms\Controller\Adminhtml\Index;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Module\Manager;
use Magento\Framework\View\Result\Page;

class Index extends Action implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'Magento_Search::synonyms';

    public function __construct(
        Context $context,
        private readonly Manager $moduleManager,
    ) {
        parent::__construct($context);
    }

    public function execute(): ResultInterface
    {
        foreach (['Loki_AdminComponents', 'Loki_Components', 'Magento_Search', 'Magento_Ui'] as $module) {
            if (!$this->moduleManager->isEnabled($module)) {
                return $this->resultFactory->create(ResultFactory::TYPE_RAW)->setHttpResponseCode(404);
            }
        }

        /** @var Page $resultPage */
        $resultPage = $this->resultFactory->create('page');
        $resultPage->setActiveMenu('Loki_AdminSearchSynonyms::search_synonyms');
        $resultPage->getConfig()->getTitle()->prepend((string)__('Search Synonyms'));

        return $resultPage;
    }
}
