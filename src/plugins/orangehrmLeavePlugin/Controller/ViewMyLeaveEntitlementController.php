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

namespace OrangeHRM\Leave\Controller;

use OrangeHRM\Core\Traits\Auth\AuthUserTrait;
use OrangeHRM\Core\Vue\Component;
use OrangeHRM\Core\Vue\Prop;
use OrangeHRM\Framework\Http\Request;
use OrangeHRM\I18N\Traits\Service\I18NHelperTrait;
use OrangeHRM\Leave\Controller\Traits\PermissionTrait;
use OrangeHRM\Leave\Traits\Service\LeaveEntitlementServiceTrait;

class ViewMyLeaveEntitlementController extends ViewLeaveEntitlementController
{
    use PermissionTrait;
    use AuthUserTrait;
    use I18NHelperTrait;
    use LeaveEntitlementServiceTrait;

    /**
     * @inheritDoc
     */
    public function preRender(Request $request): void
    {
        $component = new Component('leave-view-my-entitlement');
        $this->addLeaveTypeProp($request, $component);
        $this->addLeavePeriodProp($request, $component);

        $empNumber = $this->getAuthUser()->getEmpNumber();
        if (!is_null($empNumber)) {
            $component->addProp(
                new Prop(
                    'employee-overview',
                    Prop::TYPE_OBJECT,
                    $this->getLeaveEntitlementService()->getEmployeeLeaveOverview($empNumber)
                )
            );
        }
        $component->addProp(
            new Prop(
                'leave-statuses',
                Prop::TYPE_ARRAY,
                array_map(
                    fn (array $leaveStatus) => [
                        'id' => $leaveStatus['id'],
                        'label' => $this->getI18NHelper()->transBySource($leaveStatus['label']),
                    ],
                    LeaveListController::LEAVE_STATUSES
                )
            )
        );

        $this->setComponent($component);
        $this->setPermissionsForEmployee(['leave_entitlements'], $this->getAuthUser()->getEmpNumber());
    }
}
