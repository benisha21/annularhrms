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

namespace OrangeHRM\Admin\Api;

use OpenApi\Annotations as OA;
use OrangeHRM\Admin\Service\UserRoleService;
use OrangeHRM\Core\Api\CommonParams;
use OrangeHRM\Core\Api\V2\CrudEndpoint;
use OrangeHRM\Core\Api\V2\Endpoint;
use OrangeHRM\Core\Api\V2\EndpointCollectionResult;
use OrangeHRM\Core\Api\V2\EndpointResourceResult;
use OrangeHRM\Core\Api\V2\EndpointResult;
use OrangeHRM\Core\Api\V2\Model\ArrayModel;
use OrangeHRM\Core\Api\V2\ParameterBag;
use OrangeHRM\Core\Api\V2\RequestParams;
use OrangeHRM\Core\Api\V2\Validator\ParamRule;
use OrangeHRM\Core\Api\V2\Validator\ParamRuleCollection;
use OrangeHRM\Core\Api\V2\Validator\Rule;
use OrangeHRM\Core\Api\V2\Validator\Rules;

class UserRoleAPI extends Endpoint implements CrudEndpoint
{
    public const PARAMETER_DISPLAY_NAME = 'displayName';
    public const PARAMETER_MODULES = 'modules';
    public const PARAMETER_SCREENS = 'screens';
    public const PARAMETER_EMPLOYEE_SCOPE = 'employeeScope';

    private ?UserRoleService $userRoleService = null;

    protected function getUserRoleService(): UserRoleService
    {
        return $this->userRoleService ??= new UserRoleService();
    }

    /**
     * @OA\Get(
     *     path="/api/v2/admin/user-roles",
     *     tags={"Admin/User Roles"},
     *     summary="List Assignable User Roles",
     *     operationId="list-assignable-user-roles",
     *     @OA\Response(response="200", description="Success")
     * )
     */
    public function getAll(): EndpointResult
    {
        $roles = $this->getUserRoleService()->getAssignableRolesWithDetails(true);
        return new EndpointCollectionResult(
            ArrayModel::class,
            $roles,
            new ParameterBag([CommonParams::PARAMETER_TOTAL => count($roles)])
        );
    }

    public function getValidationRuleForGetAll(): ParamRuleCollection
    {
        return new ParamRuleCollection(
            ...$this->getSortingAndPaginationParamsRules()
        );
    }

    /**
     * @OA\Post(
     *     path="/api/v2/admin/user-roles",
     *     tags={"Admin/User Roles"},
     *     summary="Create Custom User Role",
     *     operationId="create-custom-user-role",
     *     @OA\Response(response="200", description="Success")
     * )
     */
    public function create(): EndpointResult
    {
        $displayName = $this->getRequestParams()->getString(RequestParams::PARAM_TYPE_BODY, self::PARAMETER_DISPLAY_NAME);
        if ($this->getUserRoleService()->roleDisplayNameExists($displayName)) {
            throw $this->getInvalidParamException([self::PARAMETER_DISPLAY_NAME]);
        }
        $modules = $this->filterValidModules(
            $this->getRequestParams()->getArray(RequestParams::PARAM_TYPE_BODY, self::PARAMETER_MODULES, [])
        );
        $screens = $this->filterValidScreens(
            $this->getRequestParams()->getArray(RequestParams::PARAM_TYPE_BODY, self::PARAMETER_SCREENS, [])
        );
        if (empty($modules) && empty($screens)) {
            throw $this->getInvalidParamException([self::PARAMETER_SCREENS]);
        }
        $employeeScope = $this->getRequestParams()->getStringOrNull(
            RequestParams::PARAM_TYPE_BODY,
            self::PARAMETER_EMPLOYEE_SCOPE
        );
        if ($employeeScope === null) {
            $employeeScope = (in_array('admin:users', $screens, true) || in_array('admin:user_roles', $screens, true))
                ? 'all'
                : 'team';
        }

        $role = $this->getUserRoleService()->createCustomRole($displayName, $modules, $screens, $employeeScope);
        return new EndpointResourceResult(ArrayModel::class, $role);
    }

    public function getValidationRuleForCreate(): ParamRuleCollection
    {
        return new ParamRuleCollection(
            new ParamRule(self::PARAMETER_DISPLAY_NAME, new Rule(Rules::STRING_TYPE), new Rule(Rules::LENGTH, [1, 100])),
            $this->getValidationDecorator()->notRequiredParamRule(
                new ParamRule(self::PARAMETER_MODULES, new Rule(Rules::ARRAY_TYPE))
            ),
            $this->getValidationDecorator()->notRequiredParamRule(
                new ParamRule(self::PARAMETER_SCREENS, new Rule(Rules::ARRAY_TYPE))
            ),
            $this->getValidationDecorator()->notRequiredParamRule(
                new ParamRule(self::PARAMETER_EMPLOYEE_SCOPE, new Rule(Rules::IN, [['team', 'all']]))
            )
        );
    }

    /**
     * @OA\Get(
     *     path="/api/v2/admin/user-roles/{id}",
     *     tags={"Admin/User Roles"},
     *     summary="Get a User Role",
     *     operationId="get-user-role",
     *     @OA\Response(response="200", description="Success")
     * )
     */
    public function getOne(): EndpointResult
    {
        $id = $this->getRequestParams()->getInt(RequestParams::PARAM_TYPE_ATTRIBUTE, CommonParams::PARAMETER_ID);
        $role = $this->getUserRoleService()->getRoleDetails($id);
        if ($role === null) {
            throw $this->getRecordNotFoundException();
        }
        return new EndpointResourceResult(ArrayModel::class, $role);
    }

    public function getValidationRuleForGetOne(): ParamRuleCollection
    {
        return new ParamRuleCollection(
            new ParamRule(CommonParams::PARAMETER_ID, new Rule(Rules::POSITIVE))
        );
    }

    /**
     * @OA\Put(
     *     path="/api/v2/admin/user-roles/{id}",
     *     tags={"Admin/User Roles"},
     *     summary="Update a Custom User Role",
     *     operationId="update-user-role",
     *     @OA\Response(response="200", description="Success")
     * )
     */
    public function update(): EndpointResult
    {
        $id = $this->getRequestParams()->getInt(RequestParams::PARAM_TYPE_ATTRIBUTE, CommonParams::PARAMETER_ID);
        $displayName = $this->getRequestParams()->getString(RequestParams::PARAM_TYPE_BODY, self::PARAMETER_DISPLAY_NAME);
        if ($this->getUserRoleService()->roleDisplayNameExists($displayName, $id)) {
            throw $this->getInvalidParamException([self::PARAMETER_DISPLAY_NAME]);
        }
        $modules = $this->filterValidModules(
            $this->getRequestParams()->getArray(RequestParams::PARAM_TYPE_BODY, self::PARAMETER_MODULES, [])
        );
        $screens = $this->filterValidScreens(
            $this->getRequestParams()->getArray(RequestParams::PARAM_TYPE_BODY, self::PARAMETER_SCREENS, [])
        );
        if (empty($modules) && empty($screens)) {
            throw $this->getInvalidParamException([self::PARAMETER_SCREENS]);
        }
        $employeeScope = $this->getRequestParams()->getStringOrNull(
            RequestParams::PARAM_TYPE_BODY,
            self::PARAMETER_EMPLOYEE_SCOPE
        );
        if ($employeeScope === null) {
            $employeeScope = (in_array('admin:users', $screens, true) || in_array('admin:user_roles', $screens, true))
                ? 'all'
                : 'team';
        }

        $role = $this->getUserRoleService()->updateCustomRole($id, $displayName, $modules, $screens, $employeeScope);
        if ($role === null) {
            throw $this->getBadRequestException('Predefined roles cannot be modified.');
        }
        return new EndpointResourceResult(ArrayModel::class, $role);
    }

    public function getValidationRuleForUpdate(): ParamRuleCollection
    {
        return new ParamRuleCollection(
            new ParamRule(CommonParams::PARAMETER_ID, new Rule(Rules::POSITIVE)),
            new ParamRule(self::PARAMETER_DISPLAY_NAME, new Rule(Rules::STRING_TYPE), new Rule(Rules::LENGTH, [1, 100])),
            $this->getValidationDecorator()->notRequiredParamRule(
                new ParamRule(self::PARAMETER_MODULES, new Rule(Rules::ARRAY_TYPE))
            ),
            $this->getValidationDecorator()->notRequiredParamRule(
                new ParamRule(self::PARAMETER_SCREENS, new Rule(Rules::ARRAY_TYPE))
            ),
            $this->getValidationDecorator()->notRequiredParamRule(
                new ParamRule(self::PARAMETER_EMPLOYEE_SCOPE, new Rule(Rules::IN, [['team', 'all']]))
            )
        );
    }

    /**
     * @OA\Delete(
     *     path="/api/v2/admin/user-roles",
     *     tags={"Admin/User Roles"},
     *     summary="Delete Custom User Roles",
     *     operationId="delete-user-roles",
     *     @OA\Response(response="200", description="Success")
     * )
     */
    public function delete(): EndpointResult
    {
        $ids = $this->getRequestParams()->getArray(RequestParams::PARAM_TYPE_BODY, CommonParams::PARAMETER_IDS);
        $reassignRoleId = $this->getRequestParams()->getIntOrNull(
            RequestParams::PARAM_TYPE_BODY,
            'reassignRoleId'
        );
        if ($reassignRoleId !== null) {
            $reassignRole = $this->getUserRoleService()->getRoleDetails($reassignRoleId);
            if ($reassignRole === null || $reassignRole['name'] === 'Admin') {
                throw $this->getInvalidParamException(['reassignRoleId']);
            }
        }
        $deleted = $this->getUserRoleService()->deleteCustomRoles($ids, $reassignRoleId);
        return new EndpointResourceResult(ArrayModel::class, $deleted);
    }

    public function getValidationRuleForDelete(): ParamRuleCollection
    {
        return new ParamRuleCollection(
            new ParamRule(CommonParams::PARAMETER_IDS, new Rule(Rules::INT_ARRAY)),
            $this->getValidationDecorator()->notRequiredParamRule(
                new ParamRule('reassignRoleId', new Rule(Rules::POSITIVE))
            )
        );
    }

    /**
     * @param mixed[] $modules
     * @return string[]
     */
    private function filterValidModules(array $modules): array
    {
        $valid = array_column(UserRoleService::CONFIGURABLE_MODULES, 'id');
        return array_values(array_intersect($valid, array_map('strval', $modules)));
    }

    /**
     * @param mixed[] $screens
     * @return string[]
     */
    private function filterValidScreens(array $screens): array
    {
        $valid = array_keys(UserRoleService::CONFIGURABLE_SCREENS);
        return array_values(array_intersect($valid, array_map('strval', $screens)));
    }
}
