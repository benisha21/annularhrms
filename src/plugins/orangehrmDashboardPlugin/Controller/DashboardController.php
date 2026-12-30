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

namespace OrangeHRM\Dashboard\Controller;

use OrangeHRM\Core\Authorization\Dto\DataGroupPermissionFilterParams;
use OrangeHRM\Core\Controller\AbstractVueController;
use OrangeHRM\Core\Helper\VueControllerHelper;
use OrangeHRM\Core\Traits\Auth\AuthUserTrait;
use OrangeHRM\Core\Traits\ServiceContainerTrait;
use OrangeHRM\Core\Traits\UserRoleManagerTrait;
use OrangeHRM\Core\Vue\Component;
use OrangeHRM\Core\Vue\Prop;
use OrangeHRM\Framework\Http\Request;
use OrangeHRM\Leave\Traits\Service\LeaveEntitlementServiceTrait;

class DashboardController extends AbstractVueController
{
    use AuthUserTrait;
    use ServiceContainerTrait;
    use UserRoleManagerTrait;
    use LeaveEntitlementServiceTrait;

    public function preRender(Request $request): void
    {
        $component = new Component('view-dashboard');

        $dataGroups = [
            'dashboard_subunit_widget',
            'dashboard_location_widget',
            'dashboard_leave_widget',
            'dashboard_time_widget',
            'dashboard_buzz_widget',
            'dashboard_employees_on_leave_today_config',
            'dashboard_admin_attendance_monitor',
        ];

        // The attendance monitor data group is linked to an API, and those are left out by default
        $permissionFilterParams = new DataGroupPermissionFilterParams();
        $permissionFilterParams->setDataGroups($dataGroups);
        $permissionFilterParams->setWithApiDataGroups(true);
        $permissions = $this->getUserRoleManager()->getDataGroupPermissionCollection($permissionFilterParams);

        $urm = $this->getUserRoleManager();
        $canAccessLeave = $urm->getScreenPermissions('leave', 'viewMyLeaveList')->canRead()
            || $urm->getScreenPermissions('leave', 'applyLeave')->canRead()
            || $urm->getScreenPermissions('leave', 'viewLeaveList')->canRead();
        $canAccessPunch = $urm->getScreenPermissions('attendance', 'punchIn')->canRead()
            || $urm->getScreenPermissions('attendance', 'viewMyAttendanceRecord')->canRead()
            || $urm->getScreenPermissions('attendance', 'viewAttendanceRecord')->canRead();
        $canAccessMyDocuments = $urm->getScreenPermissions('documents', 'myDocuments')->canRead();
        $canAccessAdminDocuments = $urm->getScreenPermissions('documents', 'viewDocuments')->canRead();
        $canAccessDocuments = $canAccessMyDocuments || $canAccessAdminDocuments;
        $canAccessAdmin = $urm->getScreenPermissions('admin', 'viewAdminModule')->canRead()
            || $urm->getScreenPermissions('admin', 'viewSystemUsers')->canRead();
        $canAccessPim = $urm->getScreenPermissions('pim', 'viewEmployeeList')->canRead()
            || $urm->getScreenPermissions('pim', 'viewPimModule')->canRead();

        $adminDefaultPath = $urm->getModuleDefaultPage('admin') ?? 'admin/viewSystemUsers';
        $pimDefaultPath = $urm->getModuleDefaultPage('pim') ?? 'pim/viewEmployeeList';

        $component->addProp(new Prop('can-access-leave', Prop::TYPE_BOOLEAN, $canAccessLeave));
        $component->addProp(new Prop('can-access-punch', Prop::TYPE_BOOLEAN, $canAccessPunch));
        $component->addProp(new Prop('can-access-documents', Prop::TYPE_BOOLEAN, $canAccessDocuments));
        $component->addProp(new Prop('can-access-my-documents', Prop::TYPE_BOOLEAN, $canAccessMyDocuments));
        $component->addProp(new Prop('can-access-admin-documents', Prop::TYPE_BOOLEAN, $canAccessAdminDocuments));
        $component->addProp(new Prop('can-access-admin', Prop::TYPE_BOOLEAN, $canAccessAdmin));
        $component->addProp(new Prop('can-access-pim', Prop::TYPE_BOOLEAN, $canAccessPim));
        $component->addProp(new Prop('admin-default-path', Prop::TYPE_STRING, '/' . ltrim($adminDefaultPath, '/')));
        $component->addProp(new Prop('pim-default-path', Prop::TYPE_STRING, '/' . ltrim($pimDefaultPath, '/')));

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

        $this->setComponent($component);

        $this->getContext()->set(
            VueControllerHelper::PERMISSIONS,
            $permissions->toArray()
        );
    }
}
