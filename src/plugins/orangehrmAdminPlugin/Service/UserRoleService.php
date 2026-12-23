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

namespace OrangeHRM\Admin\Service;

use Doctrine\DBAL\Connection;
use OrangeHRM\Core\Traits\ORM\EntityManagerHelperTrait;
use OrangeHRM\Core\Traits\Service\MenuServiceTrait;
use OrangeHRM\Entity\UserRole;
use Throwable;

class UserRoleService
{
    use EntityManagerHelperTrait;
    use MenuServiceTrait;

    public const CONFIGURABLE_MODULES = [
        ['id' => 'admin', 'label' => 'Admin (Users, Job, Organization, Branding)'],
        ['id' => 'pim', 'label' => 'Employee Details (Employees, Salary, Reporting Methods)'],
        ['id' => 'leave', 'label' => 'Leave (Approve, Entitlements, Configure)'],
        ['id' => 'time', 'label' => 'Time & Attendance (Timesheets, Projects, Attendance)'],
        ['id' => 'documents', 'label' => 'Documents (Manage Documents, Approvals)'],
        ['id' => 'punchReport', 'label' => 'Punch Report (Daily Punch Report)'],
    ];

    private const UI_DATA_GROUP_MODULE_MAP = [
        'admin' => ['job_titles', 'locations', 'pay_grades', 'auth_admin_verify'],
        'pim' => [
            'personal_information', 'personal_attachment', 'personal_custom_fields', 'personal_sensitive_information',
            'contact_details', 'contact_attachment', 'contact_custom_fields',
            'emergency_contacts', 'emergency_attachment', 'emergency_custom_fields',
            'dependents', 'dependents_attachment', 'dependents_custom_fields',
            'immigration', 'immigration_attachment', 'immigration_custom_fields',
            'job_details', 'job_attachment', 'job_custom_fields',
            'salary_details', 'salary_attachment', 'salary_custom_fields',
            'tax_exemptions', 'tax_attachment', 'tax_custom_fields',
            'supervisor', 'subordinates', 'report-to_attachment', 'report-to_custom_fields',
            'qualification_work', 'qualification_education', 'qualification_skills',
            'qualification_languages', 'qualification_license', 'qualifications_attachment', 'qualifications_custom_fields',
            'membership', 'membership_attachment', 'membership_custom_fields',
            'photograph', 'pim_reports',
        ],
        'leave' => [
            'holidays', 'work_week', 'leave_period', 'leave_types',
            'leave_entitlements', 'leave_entitlements_usage_report',
            'leave_list', 'leave_list_comments',
            'leave_report_employee_leave_entitlements_and_usage',
            'leave_report_leave_type_leave_entitlements_and_usage',
            'leave_report_my_leave_entitlements_and_usage',
        ],
        'time' => [
            'attendance_configuration', 'attendance_records', 'attendance_summary',
            'time_customers', 'time_projects', 'time_project_activities',
            'time_employee_timesheets', 'time_employee_reports', 'time_project_reports',
        ],
    ];

    public function getAssignableRolesWithDetails(): array
    {
        $conn = $this->getEntityManager()->getConnection();
        $roles = $conn->fetchAllAssociative(
            'SELECT r.id, r.name, r.display_name, r.is_assignable, r.is_predefined,
                    (SELECT COUNT(*) FROM ohrm_user u WHERE u.user_role_id = r.id AND u.deleted = 0) AS user_count
             FROM ohrm_user_role r
             WHERE r.is_assignable = 1
             ORDER BY r.is_predefined DESC, r.id ASC'
        );

        $configurableIds = array_column(self::CONFIGURABLE_MODULES, 'id');
        $result = [];
        foreach ($roles as $row) {
            $roleId = (int)$row['id'];
            $modules = $this->getGrantedModulesForRole($roleId, $configurableIds);
            $result[] = [
                'id' => $roleId,
                'name' => $row['name'],
                'displayName' => $row['display_name'],
                'isAssignable' => (bool)$row['is_assignable'],
                'isPredefined' => (bool)$row['is_predefined'],
                'userCount' => (int)$row['user_count'],
                'modules' => $modules,
            ];
        }
        return $result;
    }

    public function getRoleDetails(int $id): ?array
    {
        $conn = $this->getEntityManager()->getConnection();
        $row = $conn->fetchAssociative(
            'SELECT r.id, r.name, r.display_name, r.is_assignable, r.is_predefined,
                    (SELECT COUNT(*) FROM ohrm_user u WHERE u.user_role_id = r.id AND u.deleted = 0) AS user_count
             FROM ohrm_user_role r
             WHERE r.id = ?',
            [$id]
        );
        if (!$row) {
            return null;
        }
        $configurableIds = array_column(self::CONFIGURABLE_MODULES, 'id');
        return [
            'id' => (int)$row['id'],
            'name' => $row['name'],
            'displayName' => $row['display_name'],
            'isAssignable' => (bool)$row['is_assignable'],
            'isPredefined' => (bool)$row['is_predefined'],
            'userCount' => (int)$row['user_count'],
            'modules' => $this->getGrantedModulesForRole((int)$row['id'], $configurableIds),
        ];
    }

    /**
     * @param string[] $modules
     */
    public function createCustomRole(string $displayName, array $modules): array
    {
        $displayName = trim($displayName);
        $this->beginTransaction();
        try {
            $role = new UserRole();
            $role->setName($displayName);
            $role->setDisplayName($displayName);
            $role->setIsAssignable(true);
            $role->setIsPredefined(false);
            $this->persist($role);

            $this->syncRolePermissions($role->getId(), $modules);
            $this->commitTransaction();
            $this->getMenuService()->invalidateCachedMenuItems();

            return $this->getRoleDetails($role->getId());
        } catch (Throwable $e) {
            $this->rollBackTransaction();
            throw $e;
        }
    }

    /**
     * @param string[] $modules
     */
    public function updateCustomRole(int $roleId, string $displayName, array $modules): ?array
    {
        $role = $this->getEntityManager()->getRepository(UserRole::class)->find($roleId);
        if (!$role instanceof UserRole || $role->isPredefined()) {
            return null;
        }

        $displayName = trim($displayName);
        $this->beginTransaction();
        try {
            $role->setName($displayName);
            $role->setDisplayName($displayName);
            $this->persist($role);

            $this->syncRolePermissions($roleId, $modules);
            $this->commitTransaction();
            $this->getMenuService()->invalidateCachedMenuItems();

            return $this->getRoleDetails($roleId);
        } catch (Throwable $e) {
            $this->rollBackTransaction();
            throw $e;
        }
    }

    /**
     * @param int[] $ids
     * @return int[]
     */
    public function deleteCustomRoles(array $ids): array
    {
        if (empty($ids)) {
            return [];
        }
        $conn = $this->getEntityManager()->getConnection();
        $deletable = $conn->fetchFirstColumn(
            'SELECT r.id FROM ohrm_user_role r
             WHERE r.id IN (?)
               AND r.is_predefined = 0
               AND NOT EXISTS (SELECT 1 FROM ohrm_user u WHERE u.user_role_id = r.id AND u.deleted = 0)',
            [$ids],
            [Connection::PARAM_INT_ARRAY]
        );
        $deletable = array_map('intval', $deletable);
        if (empty($deletable)) {
            return [];
        }

        $this->beginTransaction();
        try {
            $conn->executeStatement(
                'DELETE FROM ohrm_user_role_screen WHERE user_role_id IN (?)',
                [$deletable],
                [Connection::PARAM_INT_ARRAY]
            );
            $conn->executeStatement(
                'DELETE FROM ohrm_user_role_data_group WHERE user_role_id IN (?)',
                [$deletable],
                [Connection::PARAM_INT_ARRAY]
            );
            $conn->executeStatement(
                'DELETE FROM ohrm_module_default_page WHERE user_role_id IN (?)',
                [$deletable],
                [Connection::PARAM_INT_ARRAY]
            );
            $conn->executeStatement(
                'DELETE FROM ohrm_user_role WHERE id IN (?)',
                [$deletable],
                [Connection::PARAM_INT_ARRAY]
            );
            $this->commitTransaction();
            $this->getMenuService()->invalidateCachedMenuItems();
            return $deletable;
        } catch (Throwable $e) {
            $this->rollBackTransaction();
            throw $e;
        }
    }

    public function roleDisplayNameExists(string $displayName, ?int $excludeId = null): bool
    {
        $conn = $this->getEntityManager()->getConnection();
        if ($excludeId !== null) {
            $count = (int)$conn->fetchOne(
                'SELECT COUNT(*) FROM ohrm_user_role WHERE (LOWER(name) = LOWER(?) OR LOWER(display_name) = LOWER(?)) AND id != ?',
                [trim($displayName), trim($displayName), $excludeId]
            );
        } else {
            $count = (int)$conn->fetchOne(
                'SELECT COUNT(*) FROM ohrm_user_role WHERE LOWER(name) = LOWER(?) OR LOWER(display_name) = LOWER(?)',
                [trim($displayName), trim($displayName)]
            );
        }
        return $count > 0;
    }

    /**
     * @param string[] $configurableIds
     * @return string[]
     */
    private function getGrantedModulesForRole(int $roleId, array $configurableIds): array
    {
        $conn = $this->getEntityManager()->getConnection();
        $rows = $conn->fetchFirstColumn(
            'SELECT DISTINCT m.name
             FROM ohrm_user_role_screen urs
             JOIN ohrm_screen s ON s.id = urs.screen_id
             JOIN ohrm_module m ON m.id = s.module_id
             WHERE urs.user_role_id = ? AND urs.can_read = 1',
            [$roleId]
        );
        return array_values(array_intersect($configurableIds, $rows));
    }

    /**
     * @param string[] $selectedModules
     */
    private function syncRolePermissions(int $roleId, array $selectedModules): void
    {
        $conn = $this->getEntityManager()->getConnection();

        $allowedModules = array_unique(array_merge(
            ['core', 'dashboard', 'auth', 'help', 'communication'],
            $selectedModules
        ));
        if (in_array('time', $selectedModules, true)) {
            $allowedModules[] = 'attendance';
        }
        $allowedModules = array_values(array_unique($allowedModules));

        // Clear previous role permissions
        $conn->executeStatement('DELETE FROM ohrm_user_role_screen WHERE user_role_id = ?', [$roleId]);
        $conn->executeStatement('DELETE FROM ohrm_user_role_data_group WHERE user_role_id = ?', [$roleId]);
        $conn->executeStatement('DELETE FROM ohrm_module_default_page WHERE user_role_id = ?', [$roleId]);

        // 1. Copy Admin screen permissions for selected modules (plus core/dashboard)
        $conn->executeStatement(
            'INSERT INTO ohrm_user_role_screen (user_role_id, screen_id, can_read, can_create, can_update, can_delete)
             SELECT ?, urs.screen_id, urs.can_read, urs.can_create, urs.can_update, urs.can_delete
             FROM ohrm_user_role_screen urs
             JOIN ohrm_screen s ON s.id = urs.screen_id
             JOIN ohrm_module m ON m.id = s.module_id
             WHERE urs.user_role_id = 1 AND m.name IN (?)',
            [$roleId, $allowedModules],
            [\PDO::PARAM_INT, Connection::PARAM_STR_ARRAY]
        );

        // 2. Copy Admin API data-group permissions for selected modules
        $conn->executeStatement(
            'INSERT INTO ohrm_user_role_data_group (user_role_id, data_group_id, can_read, can_create, can_update, can_delete, self)
             SELECT ?, urdg.data_group_id, urdg.can_read, urdg.can_create, urdg.can_update, urdg.can_delete, urdg.self
             FROM ohrm_user_role_data_group urdg
             JOIN ohrm_api_permission ap ON ap.data_group_id = urdg.data_group_id
             JOIN ohrm_module m ON m.id = ap.module_id
             WHERE urdg.user_role_id = 1 AND m.name IN (?)',
            [$roleId, $allowedModules],
            [\PDO::PARAM_INT, Connection::PARAM_STR_ARRAY]
        );

        // 3. Copy Admin UI-only data groups matching selected modules + dashboard widgets
        $uiGroupNames = [
            'dashboard_buzz_widget',
            'dashboard_employees_on_leave_today_config',
            'dashboard_leave_widget',
            'dashboard_location_widget',
            'dashboard_subunit_widget',
            'dashboard_time_widget',
        ];
        foreach ($selectedModules as $mod) {
            if (isset(self::UI_DATA_GROUP_MODULE_MAP[$mod])) {
                $uiGroupNames = array_merge($uiGroupNames, self::UI_DATA_GROUP_MODULE_MAP[$mod]);
            }
        }
        $uiGroupNames = array_values(array_unique($uiGroupNames));
        if (!empty($uiGroupNames)) {
            $conn->executeStatement(
                'INSERT INTO ohrm_user_role_data_group (user_role_id, data_group_id, can_read, can_create, can_update, can_delete, self)
                 SELECT ?, urdg.data_group_id, urdg.can_read, urdg.can_create, urdg.can_update, urdg.can_delete, urdg.self
                 FROM ohrm_user_role_data_group urdg
                 JOIN ohrm_data_group dg ON dg.id = urdg.data_group_id
                 WHERE urdg.user_role_id = 1 AND dg.name IN (?)
                   AND NOT EXISTS (
                       SELECT 1 FROM ohrm_user_role_data_group ex
                       WHERE ex.user_role_id = ? AND ex.data_group_id = urdg.data_group_id
                   )',
                [$roleId, $uiGroupNames, $roleId],
                [\PDO::PARAM_INT, Connection::PARAM_STR_ARRAY, \PDO::PARAM_INT]
            );
        }

        // 4. Copy Admin module default pages for selected modules
        $conn->executeStatement(
            'INSERT INTO ohrm_module_default_page (module_id, user_role_id, action, enable_class, priority)
             SELECT mdp.module_id, ?, mdp.action, mdp.enable_class, mdp.priority
             FROM ohrm_module_default_page mdp
             JOIN ohrm_module m ON m.id = mdp.module_id
             WHERE mdp.user_role_id = 1 AND m.name IN (?)',
            [$roleId, $allowedModules],
            [\PDO::PARAM_INT, Connection::PARAM_STR_ARRAY]
        );
    }
}
