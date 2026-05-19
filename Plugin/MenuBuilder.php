<?php
declare(strict_types=1);

namespace Thinkbeat\Logviewer\Plugin;

use Magento\Backend\Model\Menu;
use Magento\Backend\Model\Menu\Builder;
use Magento\Backend\Model\Menu\Item\Factory;

use Magento\Framework\App\Config\ScopeConfigInterface;

class MenuBuilder
{
    /**
     * @var Factory
     */
    private $menuItemFactory;

    /**
     * @var ScopeConfigInterface
     */
    private $scopeConfig;

    /**
     * @param Factory $menuItemFactory
     * @param ScopeConfigInterface $scopeConfig
     */
    public function __construct(
        Factory $menuItemFactory,
        ScopeConfigInterface $scopeConfig
    ) {
        $this->menuItemFactory = $menuItemFactory;
        $this->scopeConfig = $scopeConfig;
    }

    /**
     * After Get Result Plugin
     *
     * @param Builder $subject
     * @param Menu $menu
     * @return Menu
     */
    public function afterGetResult(Builder $subject, Menu $menu)
    {
        $parentId = 'Thinkbeat::thinkbeat';
        $myMenuId = 'Thinkbeat_Logviewer::logviewer';

        if (!$menu->get($parentId)) {
            $parent = $this->menuItemFactory->create([
                'id' => $parentId,
                'title' => 'Thinkbeat',
                'module' => 'Thinkbeat_Logviewer',
                'sortOrder' => 50,
                'resource' => 'Magento_Backend::admin'
            ]);
            $menu->add($parent, null, 50);
        }

        if (!$this->scopeConfig->getValue('thinkbeat_logviewer/general/enabled')) {
            $menu->remove('Thinkbeat_Logviewer::files');
        }

        if ($menu->get($myMenuId)) {
            $menu->move($myMenuId, $parentId, 20);
        }

        return $menu;
    }
}
