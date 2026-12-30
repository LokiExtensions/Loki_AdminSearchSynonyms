<?php declare(strict_types=1);

namespace Loki\AdminSearchSynonyms\Plugin;

use Loki\AdminComponents\UiComponent\FormDefinitionProvider;
use Magento\Backend\Model\Session;
use Magento\Framework\Module\Manager;
use WeakMap;

class RecoverFormData
{
    private readonly WeakMap $recovered;

    public function __construct(
        private readonly Session $session,
        private readonly Manager $moduleManager,
    ) {
        $this->recovered = new WeakMap();
    }

    public function afterGetData(
        FormDefinitionProvider $subject,
        array $result,
        string $namespace,
        string|int|null $identifier,
        string $routeBase
    ): array {
        if ($namespace !== 'search_synonyms_form' || $routeBase !== 'search/synonyms') {
            return $result;
        }

        foreach (['Loki_AdminComponents', 'Loki_Components', 'Magento_Search', 'Magento_Ui'] as $module) {
            if (!$this->moduleManager->isEnabled($module)) {
                return $result;
            }
        }

        $key = $identifier === 0 || $identifier === '0' ? '' : (string)$identifier;
        $recovered = $this->recovered[$subject] ?? [];
        if (isset($recovered[$key])) {
            return array_replace($result, $recovered[$key]);
        }

        $data = $this->session->getData('form_data');
        if (!is_array($data) || !array_key_exists('group_id', $data)) {
            return $result;
        }

        foreach (['synonyms', 'scope_id', 'website_id', 'store_id'] as $field) {
            if (!isset($data[$field]) || !is_scalar($data[$field])) {
                return $result;
            }
        }

        if ((!is_scalar($data['group_id']) && $data['group_id'] !== null) || (string)$data['group_id'] !== $key) {
            return $result;
        }

        $recovered[$key] = array_intersect_key($data, array_flip([
            'group_id', 'synonyms', 'scope_id', 'website_id', 'store_id', 'mergeOnConflict',
        ]));
        $this->recovered[$subject] = $recovered;
        $this->session->unsetData('form_data');

        return array_replace($result, $recovered[$key]);
    }
}
