<?php

/**
 * OrangeHRM is a comprehensive Human Resource Management (HRM) System that captures
 * all the essential functionalities required for any enterprise.
 * Copyright (C) 2006 OrangeHRM Inc., http://www.orangehrm.com
 *
 * OrangeHRM is free software: you can redistribute it and/or modify it under the terms of
 * the GNU General Public License as published by the Free Software Foundation, either
 * version 3 of the License, or (at your option) any later version.
 *
 * OrangeHRM is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY;
 * without even the implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 * See the GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License along with OrangeHRM.
 * If not, see <https://www.gnu.org/licenses/>.
 */

namespace OrangeHRM\Core\Service;

use LogicException;
use OrangeHRM\Core\Authorization\Service\ScreenPermissionService;
use OrangeHRM\Core\Dao\MenuDao;
use OrangeHRM\Core\Dto\ModuleScreen;
use OrangeHRM\Core\Menu\DetailedMenuItem;
use OrangeHRM\Core\Menu\MenuConfigurator;
use OrangeHRM\Core\Traits\Auth\AuthUserTrait;
use OrangeHRM\Core\Traits\ModuleScreenHelperTrait;
use OrangeHRM\Core\Traits\UserRoleManagerTrait;
use OrangeHRM\Entity\MenuItem;
use OrangeHRM\Entity\Screen;
use OrangeHRM\I18N\Traits\Service\I18NHelperTrait;

class MenuService
{
    use UserRoleManagerTrait;
    use ModuleScreenHelperTrait;
    use AuthUserTrait;
    use I18NHelperTrait;

    public const CORE_MENU_SIDE_PANEL_CACHE_KEY = 'core.menu.side_panel';
    public const CORE_MENU_TOP_RIBBON_CACHE_KEY = 'core.menu.top_ribbon';
    public const CORE_MENU_TOP_RIBBON_KEYS_CACHE_KEY = 'core.menu.top_ribbon_keys';

    /**
     * @var MenuDao|null
     */
    protected ?MenuDao $menuDao = null;
    /**
     * @var ScreenPermissionService|null
     */
    protected ?ScreenPermissionService $screenPermissionService = null;

    /**
     * @return MenuDao
     */
    public function getMenuDao(): MenuDao
    {
        if (is_null($this->menuDao)) {
            $this->menuDao = new MenuDao();
        }

        return $this->menuDao;
    }

    /**
     * @return ScreenPermissionService
     */
    public function getScreenPermissionService(): ScreenPermissionService
    {
        if (!$this->screenPermissionService instanceof ScreenPermissionService) {
            $this->screenPermissionService = new ScreenPermissionService();
        }
        return $this->screenPermissionService;
    }

    /**
     * @param string $moduleName
     * @param array $menuTitles
     * @return int
     */
    public function enableModuleMenuItems(string $moduleName, array $menuTitles = []): int
    {
        $this->getAuthUser()->removeAttribute(self::CORE_MENU_SIDE_PANEL_CACHE_KEY);
        foreach ($this->getAuthUser()->getAttribute(self::CORE_MENU_TOP_RIBBON_KEYS_CACHE_KEY, []) as $topRibbonKey) {
            $cacheKey = $this->generateCacheKeyForTopMenuItem($topRibbonKey);
            $this->getAuthUser()->removeAttribute($cacheKey);
        }
        $this->getAuthUser()->removeAttribute(self::CORE_MENU_TOP_RIBBON_KEYS_CACHE_KEY);

        return $this->getMenuDao()->enableModuleMenuItems($moduleName, $menuTitles);
    }

    public function invalidateCachedMenuItems(): void
    {
        $this->getAuthUser()->removeAttribute(self::CORE_MENU_SIDE_PANEL_CACHE_KEY);
        foreach ($this->getAuthUser()->getAttribute(self::CORE_MENU_TOP_RIBBON_KEYS_CACHE_KEY, []) as $topRibbonKey) {
            $cacheKey = $this->generateCacheKeyForTopMenuItem($topRibbonKey);
            $this->getAuthUser()->removeAttribute($cacheKey);
        }
        $this->getAuthUser()->removeAttribute(self::CORE_MENU_TOP_RIBBON_KEYS_CACHE_KEY);
    }

    /**
     * @return DetailedMenuItem[]
     */
    private function getDetailedSidePanelMenuItemsAlongWithCache(): array
    {
        if (!$this->getAuthUser()->hasAttribute(self::CORE_MENU_SIDE_PANEL_CACHE_KEY)) {
            $userRoles = $this->getUserRoleManager()->getUserRolesForAuthUser();
            $sidePanelMenuItems = $this->getMenuDao()->getSidePanelMenuItems($userRoles);

            $detailedSidePanelMenuItems = [];
            foreach ($sidePanelMenuItems as $sidePanelMenuItem) {
                $screen = $sidePanelMenuItem->getScreen();
                if (is_null($screen)) {
                    throw new LogicException('Side panel menu item should have screen assigned');
                }
                $detailedSidePanelMenuItems[] = DetailedMenuItem::createFromMenuItem($sidePanelMenuItem);
            }

            if ($this->getUserRoleManager()->isCustomRoleSupervisor()) {
                $leaveSideItem = $this->getMenuDao()->getMenuItemByModuleAndScreen('leave', 'viewLeaveModule');
                if ($leaveSideItem instanceof MenuItem) {
                    $hasLeave = false;
                    foreach ($detailedSidePanelMenuItems as $existing) {
                        if ($existing->getId() === $leaveSideItem->getId()) {
                            $hasLeave = true;
                            break;
                        }
                    }
                    if (!$hasLeave) {
                        $detailedSidePanelMenuItems[] = DetailedMenuItem::createFromMenuItem($leaveSideItem);
                    }
                }
            }

            $this->getAuthUser()->setAttribute(self::CORE_MENU_SIDE_PANEL_CACHE_KEY, $detailedSidePanelMenuItems);
        }

        return $this->getAuthUser()->getAttribute(self::CORE_MENU_SIDE_PANEL_CACHE_KEY);
    }

    /**
     * @param int $sidePanelMenuItemId
     * @return DetailedMenuItem[]
     */
    private function getTopMenuItemsAlongWithCache(int $sidePanelMenuItemId): array
    {
        $cacheKey = $this->generateCacheKeyForTopMenuItem($sidePanelMenuItemId);
        $userRoles = $this->getUserRoleManager()->getUserRolesForAuthUser();
        if (!$this->getAuthUser()->hasAttribute($cacheKey)) {
            $topMenuItems = $this->getMenuDao()->getTopMenuItems($userRoles, $sidePanelMenuItemId);

            if ($this->getUserRoleManager()->isCustomRoleSupervisor()) {
                $leaveSideItem = $this->getMenuDao()->getMenuItemByModuleAndScreen('leave', 'viewLeaveModule');
                $leaveListItem = $this->getMenuDao()->getMenuItemByModuleAndScreen('leave', 'viewLeaveList');
                $leaveReportItem = $this->getMenuDao()->getMenuItemByModuleAndScreen('leave', 'viewLeaveBalanceReport');
                if ($leaveSideItem instanceof MenuItem && $leaveSideItem->getId() === $sidePanelMenuItemId) {
                    if ($leaveListItem instanceof MenuItem) {
                        if (!$this->hasMenuItemForScreen($topMenuItems, 'leave', 'viewLeaveList')) {
                            $topMenuItems[] = DetailedMenuItem::createFromMenuItem($leaveListItem);
                        }
                    }
                    if ($leaveReportItem instanceof MenuItem) {
                        if (!$this->hasMenuItemForScreen($topMenuItems, 'leave', 'viewLeaveBalanceReport')) {
                            $topMenuItems[] = DetailedMenuItem::createFromMenuItem($leaveReportItem);
                        }
                    }
                }
            }

            $this->getAuthUser()->setAttribute($cacheKey, $topMenuItems);

            $topRibbonKeys = $this->getAuthUser()->getAttribute(self::CORE_MENU_TOP_RIBBON_KEYS_CACHE_KEY, []);
            $topRibbonKeys[] = $sidePanelMenuItemId;
            $this->getAuthUser()->setAttribute(self::CORE_MENU_TOP_RIBBON_KEYS_CACHE_KEY, $topRibbonKeys);
        }

        return $this->getAuthUser()->getAttribute($cacheKey);
    }

    /**
     * Looks at the given items and their sub menu items
     *
     * @param DetailedMenuItem[] $menuItems
     * @param string $module
     * @param string $screen
     * @return bool
     */
    private function hasMenuItemForScreen(array $menuItems, string $module, string $screen): bool
    {
        foreach ($menuItems as $menuItem) {
            if ($menuItem->getModule() === $module && $menuItem->getScreen() === $screen) {
                return true;
            }
            if ($this->hasMenuItemForScreen($menuItem->getChildMenuItems(), $module, $screen)) {
                return true;
            }
        }
        return false;
    }

    /**
     * @param int $sidePanelMenuItemId
     * @return string
     */
    private function generateCacheKeyForTopMenuItem(int $sidePanelMenuItemId): string
    {
        return self::CORE_MENU_TOP_RIBBON_CACHE_KEY . ".$sidePanelMenuItemId";
    }

    /**
     * @param string $baseUrl
     * @return array
     */
    public function getMenuItems(string $baseUrl): array
    {
        $currentModuleAndScreen = $this->getCurrentModuleAndScreen();

        $configuratorMenuItems = [];
        $screen = $this->getScreenPermissionService()
            ->getScreenDao()
            ->getScreen($currentModuleAndScreen->getModule(), $currentModuleAndScreen->getScreen());
        if ($screen instanceof Screen && !is_null($screen->getMenuConfigurator())) {
            $configuratorClass = $screen->getMenuConfigurator();
            $configurator = new $configuratorClass();
            if (!$configurator instanceof MenuConfigurator) {
                throw new LogicException("Invalid configurator class: $configuratorClass");
            }
            $configuratorMenuItems = $this->getMenuItemChainForMenuItem($configurator->configure($screen));
        }

        $detailedSidePanelMenuItems = $this->getDetailedSidePanelMenuItemsAlongWithCache();
        $normalizedSidePanelMenuItems = [];
        $selectedSidePanelMenuId = null;

        $isAdmin = $this->isAdminUser();
        foreach ($detailedSidePanelMenuItems as $detailedSidePanelMenuItem) {
            if (
                $isAdmin &&
                $detailedSidePanelMenuItem->getModule() === 'pim' &&
                $detailedSidePanelMenuItem->getScreen() === 'viewMyDetails'
            ) {
                continue;
            }
            $active = false;
            if (is_null($selectedSidePanelMenuId) && $active = $this->isActiveSidePanelMenuItem(
                $detailedSidePanelMenuItem,
                $currentModuleAndScreen,
                $configuratorMenuItems
            )) {
                $selectedSidePanelMenuId = $detailedSidePanelMenuItem->getId();
            }
            $normalizedSide = $this->normalizeMenuItem($detailedSidePanelMenuItem, $baseUrl, $active);
            $normalizedSide['subItems'] = $this->collectSearchableSubItems(
                $detailedSidePanelMenuItem->getId(),
                $baseUrl,
                $configuratorMenuItems,
                $currentModuleAndScreen
            );
            $normalizedSidePanelMenuItems[] = $normalizedSide;
        }

        $hideTopMenuForEmployeeProfile = $screen instanceof Screen
            && $screen->getMenuConfigurator() === 'OrangeHRM\\Pim\\Menu\\PIMLeftMenuItemConfigurator';

        $normalizedTopMenuItems = [];
        if (!is_null($selectedSidePanelMenuId) && !$hideTopMenuForEmployeeProfile) {
            $topMenuItems = $this->getTopMenuItemsAlongWithCache($selectedSidePanelMenuId);
            foreach ($topMenuItems as $topMenuItem) {
                $normalizedTopMenuItem = $this->normalizeTopMenuItem(
                    $topMenuItem,
                    $baseUrl,
                    $configuratorMenuItems,
                    $currentModuleAndScreen
                );
                is_null($normalizedTopMenuItem) ?: $normalizedTopMenuItems[] = $normalizedTopMenuItem;
            }
        }

        return [
            $normalizedSidePanelMenuItems,
            $normalizedTopMenuItems,
        ];
    }

    /**
     * @param MenuItem|null $menuItem
     * @return array<int, MenuItem>
     */
    private function getMenuItemChainForMenuItem(?MenuItem $menuItem): array
    {
        if (is_null($menuItem)) {
            return [];
        }
        $chain[$menuItem->getId()] = $menuItem;
        while (!is_null($menuItem->getParent())) {
            $menuItem = $menuItem->getParent();
            $chain[$menuItem->getId()] = $menuItem;
        }
        return $chain;
    }

    /**
     * @param DetailedMenuItem $sidePanelMenuItem
     * @param ModuleScreen $currentModuleScreen
     * @param array<int, MenuItem> $configuratorMenuItems
     * @return bool
     */
    private function isActiveSidePanelMenuItem(
        DetailedMenuItem $sidePanelMenuItem,
        ModuleScreen $currentModuleScreen,
        array $configuratorMenuItems = []
    ): bool {
        if (!empty($configuratorMenuItems)) {
            return isset($configuratorMenuItems[$sidePanelMenuItem->getId()]);
        }
        return $sidePanelMenuItem->getModule() === $currentModuleScreen->getOverriddenModule();
    }

    /**
     * @param DetailedMenuItem $menuItem
     * @param ModuleScreen $currentModuleScreen
     * @param array<int, MenuItem> $configuratorMenuItems
     * @return bool
     */
    private function isActiveTopMenuItem(
        DetailedMenuItem $menuItem,
        ModuleScreen $currentModuleScreen,
        array $configuratorMenuItems = []
    ): bool {
        if (!empty($configuratorMenuItems)) {
            return isset($configuratorMenuItems[$menuItem->getId()]);
        }
        return $menuItem->getScreen() === $currentModuleScreen->getOverriddenScreen();
    }

    /**
     * @param DetailedMenuItem $detailedMenuItem
     * @param string $baseUrl
     * @param bool $active
     * @return array
     */
    private function normalizeMenuItem(
        DetailedMenuItem $detailedMenuItem,
        string $baseUrl,
        bool $active = false
    ): array {
        $url = '#';
        if (!empty($detailedMenuItem->getScreen()) && !empty($detailedMenuItem->getModule())) {
            $url = $baseUrl . '/' . $detailedMenuItem->getModule() . '/' . $detailedMenuItem->getScreen();
        }
        $menuTitle = $detailedMenuItem->getMenuTitle();
        $displayTitle = $this->getI18NHelper()->transBySource($menuTitle);
        if ($detailedMenuItem->getModule() === 'admin' && $detailedMenuItem->getScreen() === 'viewAdminModule') {
            $displayTitle = 'Admin & Config';
        } elseif ($detailedMenuItem->getModule() === 'time' && $detailedMenuItem->getScreen() === 'viewTimeModule') {
            $displayTitle = 'Time sheet';
        } elseif ($detailedMenuItem->getModule() === 'leave' && $detailedMenuItem->getScreen() === 'viewLeaveBalanceReport') {
            $displayTitle = 'Leave Dashboard';
        } elseif ($detailedMenuItem->getModule() === 'leave' && $detailedMenuItem->getScreen() === 'viewMyLeaveEntitlements') {
            $displayTitle = 'My Leave & Entitlements';
        } elseif ($detailedMenuItem->getModule() === 'time' && $detailedMenuItem->getScreen() === 'viewEmployeeTimesheet') {
            $displayTitle = 'Master List';
        } elseif ($detailedMenuItem->getModule() === 'time' && $detailedMenuItem->getScreen() === 'viewMyTimesheet') {
            $displayTitle = 'My Time sheet';
        }

        $menuItem = [
            'id' => $detailedMenuItem->getId(),
            'name' => $displayTitle,
            'url' => $url,
        ];

        if (!is_null($detailedMenuItem->getAdditionalParams()) &&
            isset($detailedMenuItem->getAdditionalParams()['icon'])) {
            $menuItem = array_merge($menuItem, $detailedMenuItem->getAdditionalParams());
        }

        if ($active) {
            $menuItem['active'] = true;
        }
        return $menuItem;
    }

    private const ADMIN_HIDDEN_LEAVE_SCREENS = [
        'applyLeave',
        'viewMyLeaveList',
        'viewMyLeaveEntitlements',
        'viewMyLeaveBalanceReport',
        'viewLeaveList',
    ];

    private const REMOVED_ADMIN_SCREENS = [
        'viewSystemUsers',
        'viewPayGrades',
        'jobCategory',
        'workShift',
    ];

    private const ADMIN_HIDDEN_QUALIFICATION_SCREENS = [
        'viewSkills',
        'viewEducation',
        'viewLicenses',
        'viewLanguages',
        'membership',
    ];

    private const ADMIN_HIDDEN_TIME_SCREENS = [
        'viewMyTimesheet',
        'displayEmployeeReportCriteria',
        'displayAttendanceSummaryReportCriteria',
    ];

    private const ADMIN_HIDDEN_ATTENDANCE_SCREENS = [
        'viewMyAttendanceRecord',
        'punchIn',
        'viewAttendanceRecord',
    ];

    private const ESS_CONSOLIDATED_HIDDEN_LEAVE_SCREENS = [
        'viewMyLeaveList',
        'viewMyLeaveBalanceReport',
    ];

    /**
     * @return bool
     */
    private function isAdminUser(): bool
    {
        foreach ($this->getUserRoleManager()->getUserRolesForAuthUser() as $userRole) {
            if ($userRole->getName() === 'Admin') {
                return true;
            }
        }
        return false;
    }

    /**
     * @return array<int, array{name: string, url: string}>
     */
    private function collectSearchableSubItems(
        int $sidePanelMenuItemId,
        string $baseUrl,
        array $configuratorMenuItems,
        ModuleScreen $currentModuleAndScreen
    ): array {
        $items = [];
        $topMenuItems = $this->getTopMenuItemsAlongWithCache($sidePanelMenuItemId);
        foreach ($topMenuItems as $topMenuItem) {
            $normalized = $this->normalizeTopMenuItem(
                $topMenuItem,
                $baseUrl,
                $configuratorMenuItems,
                $currentModuleAndScreen
            );
            if ($normalized === null) {
                continue;
            }
            if (!empty($normalized['url']) && $normalized['url'] !== '#') {
                $items[] = [
                    'name' => $normalized['name'],
                    'url' => $normalized['url'],
                ];
            }
            if (!empty($normalized['children']) && is_array($normalized['children'])) {
                foreach ($normalized['children'] as $child) {
                    if (!empty($child['url']) && $child['url'] !== '#') {
                        $items[] = [
                            'name' => $child['name'],
                            'url' => $child['url'],
                        ];
                    }
                }
            }
        }
        return $items;
    }

    /**
     * @param DetailedMenuItem $detailedMenuItem
     * @param string $baseUrl
     * @param array<int, MenuItem> $configuratorMenuItems
     * @param ModuleScreen|null $currentModuleAndScreen
     * @return array|null
     */
    private function normalizeTopMenuItem(
        DetailedMenuItem $detailedMenuItem,
        string $baseUrl,
        array $configuratorMenuItems = [],
        ?ModuleScreen $currentModuleAndScreen = null,
        bool $leaf = false
    ): ?array {
        $module = $detailedMenuItem->getModule();
        $screen = $detailedMenuItem->getScreen();
        if (
            $module === 'admin' &&
            in_array($screen, self::REMOVED_ADMIN_SCREENS, true)
        ) {
            return null;
        }
        if (
            $module === 'leave' &&
            in_array($screen, self::ESS_CONSOLIDATED_HIDDEN_LEAVE_SCREENS, true)
        ) {
            return null;
        }
        if (
            $module === 'leave' &&
            $screen === 'viewLeaveList' &&
            $this->getUserRoleManager()->getScreenPermissions('leave', 'viewLeaveBalanceReport')->canRead()
        ) {
            // Leave List is replaced by the Leave Dashboard
            return null;
        }
        if ($this->isAdminUser()) {
            if (
                $module === 'admin' &&
                (in_array($screen, self::ADMIN_HIDDEN_QUALIFICATION_SCREENS, true) ||
                    $detailedMenuItem->getMenuTitle() === 'Qualifications')
            ) {
                return null;
            }
            if (
                $module === 'leave' &&
                in_array($screen, self::ADMIN_HIDDEN_LEAVE_SCREENS, true)
            ) {
                return null;
            }
            if (
                $module === 'time' &&
                in_array($screen, self::ADMIN_HIDDEN_TIME_SCREENS, true)
            ) {
                return null;
            }
            if (
                $module === 'attendance' &&
                in_array($screen, self::ADMIN_HIDDEN_ATTENDANCE_SCREENS, true)
            ) {
                return null;
            }
        }
        $active = $this->isActiveTopMenuItem($detailedMenuItem, $currentModuleAndScreen, $configuratorMenuItems);
        $menuItem = $this->normalizeMenuItem($detailedMenuItem, $baseUrl, $active);
        $leaf ?: $menuItem['children'] = [];

        // if sub menu item exists
        if (!empty($detailedMenuItem->getChildMenuItems())) {
            foreach ($detailedMenuItem->getChildMenuItems() as $subItem) {
                $active = $this->isActiveTopMenuItem(
                    $subItem,
                    $currentModuleAndScreen,
                    $configuratorMenuItems
                );
                if ($active) {
                    $menuItem['active'] = true;
                }
                $normalizedTopMenuItem = $this->normalizeTopMenuItem(
                    $subItem,
                    $baseUrl,
                    $configuratorMenuItems,
                    $currentModuleAndScreen,
                    true
                );
                is_null($normalizedTopMenuItem) ?: $menuItem['children'][] = $normalizedTopMenuItem;
            }
        }

        // Flatten single-child level-2 folders (e.g., Leave Entitlements -> My Leave & Entitlements,
        // Time sheet -> My Time sheet / Master List) so no redundant 1-item dropdown is shown.
        if (
            !$leaf &&
            isset($menuItem['children']) &&
            count($menuItem['children']) === 1 &&
            ($menuItem['url'] === '#' || in_array($menuItem['name'], ['Entitlements', 'Timesheets', 'Time sheet'], true))
        ) {
            $onlyChild = $menuItem['children'][0];
            $menuItem['name'] = $onlyChild['name'];
            $menuItem['url'] = $onlyChild['url'];
            $menuItem['children'] = [];
        }

        /**
         * This is to hide second level menu items which don't have assigned screen &
         * no child menu items assigned. When there is no screen assigned to a menu item
         * no way to derive module or user permission
         */
        if (!$leaf && empty($menuItem['children']) && $menuItem['url'] === '#') {
            return null;
        }
        return $menuItem;
    }
}
