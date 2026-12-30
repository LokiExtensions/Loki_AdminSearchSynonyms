<?php declare(strict_types=1);

namespace Loki\AdminSearchSynonyms\Test\Integration\Controller\Adminhtml\Index;

use Laminas\Http\Headers;
use Laminas\Stdlib\Parameters;
use Loki\Components\Util\Security\AjaxSignature;
use Magento\Framework\Acl\Builder;
use Magento\Framework\AuthorizationInterface;
use Magento\Framework\Data\Form\FormKey;
use Magento\Search\Api\Data\SynonymGroupInterfaceFactory;
use Magento\Search\Api\SynonymGroupRepositoryInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\TestCase\AbstractBackendController;

#[AppArea('adminhtml')]
class SecurityTest extends AbstractBackendController
{
    private array $groupIds = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->resource = 'Magento_Search::synonyms';
        $this->uri = 'backend/loki_search_synonyms/index/index';
    }

    private function dispatchWithoutFormKey(string $uri): void
    {
        $request = $this->getRequest();
        $params = $request->getParams();
        $post = $request->getPostValue();
        unset($params['form_key'], $post['form_key']);
        $request->clearParams();
        $request->setParams($params);
        $request->setQuery(new Parameters());
        $request->setPost(new Parameters($post));
        $request->setHeaders(new Headers());
        $request->setContent('');
        $cookiePresent = array_key_exists('form_key', $_COOKIE);
        $cookie = $_COOKIE['form_key'] ?? null;
        unset($_COOKIE['form_key']);
        try {
            $this->assertNull($request->getParam('form_key'));
            $this->assertNull($request->getPostValue('form_key'));
            $this->assertNull($request->getQuery('form_key'));
            $this->assertNull($request->getCookie('form_key'));
            $this->assertFalse($request->getHeader('X-Magento-Form-Key'));
            $this->assertSame('', (string)$request->getContent());
            $request->setDispatched(false);
            $request->setRequestUri($uri);
            $this->_getBootstrap()->runApp();
        } finally {
            if ($cookiePresent) {
                $_COOKIE['form_key'] = $cookie;
            } else {
                unset($_COOKIE['form_key']);
            }
        }
    }

    protected function tearDown(): void
    {
        try {
            $repository = $this->_objectManager->get(SynonymGroupRepositoryInterface::class);
            foreach ($this->groupIds as $groupId) {
                $group = $repository->get($groupId);
                if ($group->getGroupId()) {
                    $repository->delete($group);
                }
            }
            $this->_objectManager->get(Builder::class)->getAcl()->allow($this->_auth->getUser()->getRoles());
        } finally {
            parent::tearDown();
        }
    }

    public function testRestrictedRoleCannotReadListing(): void
    {
        $this->restrictRole(false);
        $this->dispatch($this->uri);
        $this->assertSame(403, $this->getResponse()->getHttpResponseCode());
    }

    public function testRestrictedRoleCannotReadExistingForm(): void
    {
        $groupId = $this->createGroup();
        $this->restrictRole(false);
        $this->dispatch('backend/loki_search_synonyms/index/form/group_id/'.$groupId);
        $this->assertSame(403, $this->getResponse()->getHttpResponseCode());
        $this->assertStringNotContainsString('securityoriginal,securityalternate', $this->getResponse()->getBody());
        foreach (['Save Synonym Group', 'Save and Continue Edit', 'Delete Synonym Group'] as $label) {
            $this->assertStringNotContainsString('title="'.$label.'"', $this->getResponse()->getBody());
        }
    }

    public function testSynonymsRoleSeesExistingRecordActions(): void
    {
        $groupId = $this->createGroup();
        $this->restrictRole(true);
        $this->dispatch('backend/loki_search_synonyms/index/form/group_id/'.$groupId);
        $this->assertSame(200, $this->getResponse()->getHttpResponseCode());
        foreach (['Save Synonym Group', 'Save and Continue Edit', 'Delete Synonym Group'] as $label) {
            $this->assertStringContainsString('title="'.$label.'"', $this->getResponse()->getBody());
        }
    }

    public function testParentAclGrantAllowsSynonymListing(): void
    {
        $this->restrictRole(false);
        $acl = $this->_objectManager->get(Builder::class)->getAcl();
        $acl->allow($this->_auth->getUser()->getRoles(), 'Magento_Backend::marketing_seo');
        $this->assertTrue($this->_objectManager->get(AuthorizationInterface::class)->isAllowed($this->resource));
        $this->dispatch($this->uri);
        $this->assertSame(200, $this->getResponse()->getHttpResponseCode());
        $this->assertStringContainsString('New Synonym Group', $this->getResponse()->getBody());
    }

    public function testRestrictedRoleCannotExportCsv(): void
    {
        $this->assertExportDenied('gridToCsv');
    }

    public function testRestrictedRoleCannotExportXml(): void
    {
        $this->assertExportDenied('gridToXml');
    }

    public function testRestrictedRoleCannotReloadListingViaAjax(): void
    {
        $this->assertAjaxAuthorization('grid', false);
    }

    public function testRestrictedRoleCannotReloadFormViaAjax(): void
    {
        $this->assertAjaxAuthorization('form', false);
    }

    public function testSynonymsRoleCanReloadListingViaAjax(): void
    {
        $this->assertAjaxAuthorization('grid', true);
    }

    public function testSynonymsRoleCanReloadFormViaAjax(): void
    {
        $this->assertAjaxAuthorization('form', true);
    }

    public function testInvalidFormKeyCannotReloadListingViaAjax(): void
    {
        $this->assertAjaxAuthorization('grid', true, false);
    }

    public function testInvalidFormKeyCannotReloadFormViaAjax(): void
    {
        $this->assertAjaxAuthorization('form', true, false);
    }

    public function testRestrictedRoleCannotSave(): void
    {
        $this->assertWrite('save', false, true);
    }

    public function testRestrictedRoleCannotDelete(): void
    {
        $this->assertWrite('delete', false, true);
    }

    public function testRestrictedRoleCannotMassDelete(): void
    {
        $this->assertWrite('massDelete', false, true);
    }

    public function testInvalidFormKeyCannotSave(): void
    {
        $this->assertWrite('save', true, false);
    }

    public function testInvalidFormKeyCannotDelete(): void
    {
        $this->assertWrite('delete', true, false);
    }

    public function testInvalidFormKeyCannotMassDelete(): void
    {
        $this->assertWrite('massDelete', true, false);
    }

    public function testMissingFormKeyCannotSave(): void
    {
        $this->assertWrite('save', true, false, true);
    }

    public function testMissingFormKeyCannotDelete(): void
    {
        $this->assertWrite('delete', true, false, true);
    }

    public function testMissingFormKeyCannotMassDelete(): void
    {
        $this->assertWrite('massDelete', true, false, true);
    }

    public function testSynonymsRoleCanSave(): void
    {
        $this->assertWrite('save', true, true);
    }

    public function testSynonymsRoleCanDelete(): void
    {
        $this->assertWrite('delete', true, true);
    }

    public function testSynonymsRoleCanMassDelete(): void
    {
        $this->assertWrite('massDelete', true, true);
    }

    private function restrictRole(bool $allowSynonyms): void
    {
        $role = $this->_auth->getUser()->getRoles();
        $acl = $this->_objectManager->get(Builder::class)->getAcl();
        $acl->deny($role);
        $acl->allow($role, 'Magento_Backend::dashboard');
        $acl->allow($role, 'Loki_Components::index');
        if ($allowSynonyms) {
            $acl->allow($role, $this->resource);
        }
        $authorization = $this->_objectManager->get(AuthorizationInterface::class);
        $this->assertTrue($this->_auth->isLoggedIn());
        $this->assertTrue($authorization->isAllowed('Loki_Components::index'));
        $this->assertTrue($authorization->isAllowed('Magento_Backend::dashboard'));
        $this->assertSame($allowSynonyms, $authorization->isAllowed($this->resource));
    }

    private function createGroup(string $synonyms = 'securityoriginal,securityalternate'): int
    {
        $group = $this->_objectManager->get(SynonymGroupInterfaceFactory::class)->create();
        $group->setSynonymGroup($synonyms);
        $group->setStoreId(0);
        $group->setWebsiteId(0);
        $group = $this->_objectManager->get(SynonymGroupRepositoryInterface::class)->save($group);
        $groupId = (int)$group->getGroupId();
        $this->groupIds[] = $groupId;
        return $groupId;
    }

    private function assertExportDenied(string $action): void
    {
        $this->createGroup();
        $this->restrictRole(false);
        $this->getRequest()->setParams(['namespace' => 'search_synonyms_grid']);
        $this->dispatch('backend/mui/export/'.$action);
        $this->assertSame(403, $this->getResponse()->getHttpResponseCode());
        $this->assertStringNotContainsString('securityoriginal', $this->getResponse()->getBody());
        $this->assertFalse($this->getResponse()->getHeader('Content-Disposition'));
    }

    private function assertWrite(string $action, bool $allowed, bool $validFormKey, bool $omitFormKey = false): void
    {
        $groupId = $this->createGroup();
        $unselectedId = $this->createGroup('securityunselected,securityuntouched');
        $this->restrictRole($allowed);
        $formKey = $validFormKey
            ? $this->_objectManager->get(FormKey::class)->getFormKey()
            : 'invalid-security-form-key';
        $this->getRequest()->setMethod('POST');
        $this->getRequest()->setParams([
            'group_id' => $groupId,
            'namespace' => 'search_synonyms_grid',
            'form_key' => $formKey,
        ]);
        $this->getRequest()->setPostValue([
            'form_key' => $formKey,
            'group_id' => $groupId,
            'scope_id' => '0:0',
            'synonyms' => 'securitychanged,securityreplacement',
            'selected' => [$groupId],
            'excluded' => [],
            'namespace' => 'search_synonyms_grid',
        ]);
        if ($omitFormKey) {
            $this->dispatchWithoutFormKey('backend/search/synonyms/'.$action);
        } else {
            $this->dispatch('backend/search/synonyms/'.$action);
        }
        $repository = $this->_objectManager->get(SynonymGroupRepositoryInterface::class);
        $group = $repository->get($groupId);
        $unselected = $repository->get($unselectedId);
        $this->assertSame($unselectedId, (int)$unselected->getGroupId());
        $this->assertSame('securityunselected,securityuntouched', $unselected->getSynonymGroup());
        if (!$allowed || !$validFormKey) {
            $this->assertSame($groupId, (int)$group->getGroupId());
            $this->assertSame('securityoriginal,securityalternate', $group->getSynonymGroup());
            $this->assertSame($allowed ? 302 : 403, $this->getResponse()->getHttpResponseCode());
            return;
        }

        $this->assertSame(302, $this->getResponse()->getHttpResponseCode());
        if ($action === 'save') {
            $this->assertSame('securitychanged,securityreplacement', $group->getSynonymGroup());
        } else {
            $this->assertFalse((bool)$group->getGroupId());
        }
    }

    private function assertAjaxAuthorization(string $component, bool $allowed, bool $validFormKey = true): void
    {
        $groupId = $this->createGroup();
        $this->restrictRole($allowed);
        $action = $component === 'grid' ? 'index' : 'form';
        $blockName = 'loki_search_synonyms.'.$component;
        $payload = [
            'handles' => ['loki_search_synonyms_index_'.$action],
            'pageHandles' => ['loki_search_synonyms_index_'.$action],
            'request' => [
                'route_name' => 'loki_search_synonyms',
                'module_name' => 'loki_search_synonyms',
                'controller_module' => 'Loki_AdminSearchSynonyms',
                'controller_name' => 'index',
                'action_name' => $action,
                'params' => ['group_id' => $groupId],
            ],
            'updates' => [['blockName' => $blockName]],
            'targets' => [$blockName],
        ];
        $payload['signature'] = $this->_objectManager->get(AjaxSignature::class)->sign([
            'handles' => $payload['handles'],
            'pageHandles' => $payload['pageHandles'],
            'request' => $payload['request'],
        ]);
        $formKey = $validFormKey
            ? $this->_objectManager->get(FormKey::class)->getFormKey()
            : 'invalid-security-form-key';
        $headers = new Headers();
        $headers->addHeaderLine('X-Alpine-Request', '1');
        $headers->addHeaderLine('Content-Type', 'application/json');
        $headers->addHeaderLine('X-Magento-Form-Key', $formKey);
        $this->getRequest()->setHeaders($headers);
        $this->getRequest()->setMethod('POST');
        $this->getRequest()->setParam('form_key', $formKey);
        $this->getRequest()->setPostValue('form_key', $formKey);
        $this->getRequest()->setContent((string)json_encode($payload));
        $this->dispatch('backend/loki_components/index/html');
        if (!$validFormKey) {
            $this->assertContains($this->getResponse()->getHttpResponseCode(), [302, 400]);
            $this->assertStringNotContainsString('securityoriginal', $this->getResponse()->getBody());
            return;
        }

        $this->assertSame($allowed ? 200 : 403, $this->getResponse()->getHttpResponseCode());
        if ($allowed) {
            $this->assertStringContainsString('securityoriginal', $this->getResponse()->getBody());
        } else {
            $this->assertStringNotContainsString('securityoriginal', $this->getResponse()->getBody());
        }
    }
}
