<?php declare(strict_types=1);

namespace Loki\AdminSearchSynonyms\Controller\Adminhtml\Index;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Registry;
use Magento\Framework\View\Result\Page;
use Magento\Search\Api\SynonymGroupRepositoryInterface;
use Magento\Search\Controller\RegistryConstants;

class Form extends Action implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'Magento_Search::synonyms';

    public function __construct(
        Context $context,
        private readonly SynonymGroupRepositoryInterface $synonymGroupRepository,
        private readonly Registry $registry,
    ) {
        parent::__construct($context);
    }

    public function execute(): ResultInterface
    {
        $groupId = (int)$this->getRequest()->getParam('group_id');
        $synonymGroup = $this->synonymGroupRepository->get($groupId);
        if ($groupId > 0 && !$synonymGroup->getGroupId()) {
            $this->messageManager->addErrorMessage(__('This synonyms group no longer exists.'));
            return $this->resultRedirectFactory->create()->setPath('*/*/index');
        }

        $this->registry->register(RegistryConstants::SEARCH_SYNONYMS, $synonymGroup);

        /** @var Page $resultPage */
        $resultPage = $this->resultFactory->create('page');
        $resultPage->setActiveMenu('Loki_AdminSearchSynonyms::search_synonyms');
        $resultPage->getConfig()->getTitle()->prepend((string)__('Synonym Group'));
        $resultPage->getConfig()->getTitle()->prepend(
            $synonymGroup->getGroupId() ? (string)$synonymGroup->getSynonymGroup() : (string)__('New Synonym Group')
        );

        return $resultPage;
    }
}
