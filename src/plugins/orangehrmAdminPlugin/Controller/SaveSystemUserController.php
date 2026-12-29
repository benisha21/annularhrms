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

namespace OrangeHRM\Admin\Controller;

use OrangeHRM\Admin\Service\UserRoleService;
use OrangeHRM\Admin\Traits\Service\UserServiceTrait;
use OrangeHRM\Core\Controller\AbstractVueController;
use OrangeHRM\Core\Vue\Component;
use OrangeHRM\Core\Vue\Prop;
use OrangeHRM\Entity\UserRole;
use OrangeHRM\Framework\Http\Request;
use OrangeHRM\OpenidAuthentication\Traits\Service\SocialMediaAuthenticationServiceTrait;

class SaveSystemUserController extends AbstractVueController
{
    use SocialMediaAuthenticationServiceTrait;
    use UserServiceTrait;

    public function preRender(Request $request): void
    {
        $isPasswordRequired = !$this->getSocialMediaAuthenticationService()->isSocialMediaAuthEnable();
        $assignableRoles = array_values(
            array_filter(
                $this->getUserService()->geUserDao()->getAssignableUserRoles(),
                static fn (UserRole $role) => !($role->isPredefined() && $role->getName() === 'ESS')
            )
        );
        $userRoles = array_map(
            static fn (UserRole $role) => [
                'id' => $role->getId(),
                'label' => $role->isPredefined()
                    ? $role->getDisplayName() . ' (System)'
                    : $role->getDisplayName(),
            ],
            $assignableRoles
        );

        if ($request->attributes->has('id')) {
            $component = new Component('system-user-edit');
            $component->addProp(new Prop('system-user-id', Prop::TYPE_NUMBER, $request->attributes->getInt('id')));
        } else {
            $component = new Component('system-user-save');
        }
        $component->addProp(new Prop('is-password-required', Prop::TYPE_BOOLEAN, $isPasswordRequired));
        $component->addProp(new Prop('user-roles', Prop::TYPE_ARRAY, $userRoles));
        $userRoleService = new UserRoleService();
        $roleDetails = array_values(
            array_filter(
                $userRoleService->getAssignableRolesWithDetails(),
                static fn (array $role) => !(!empty($role['isPredefined']) && ($role['name'] ?? '') === 'ESS')
            )
        );
        $component->addProp(new Prop('role-details', Prop::TYPE_ARRAY, $roleDetails));
        $component->addProp(new Prop('permission-tree', Prop::TYPE_ARRAY, $userRoleService->getConfigurablePermissionTree()));
        $this->setComponent($component);
    }
}
