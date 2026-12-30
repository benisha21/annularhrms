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

namespace OrangeHRM\Leave\Api;

use OrangeHRM\Core\Api\CommonParams;
use OrangeHRM\Core\Api\V2\CollectionEndpoint;
use OrangeHRM\Core\Api\V2\Endpoint;
use OrangeHRM\Core\Api\V2\EndpointCollectionResult;
use OrangeHRM\Core\Api\V2\EndpointResult;
use OrangeHRM\Core\Api\V2\ParameterBag;
use OrangeHRM\Core\Api\V2\RequestParams;
use OrangeHRM\Core\Api\V2\Validator\ParamRule;
use OrangeHRM\Core\Api\V2\Validator\ParamRuleCollection;
use OrangeHRM\Core\Api\V2\Validator\Rule;
use OrangeHRM\Core\Api\V2\Validator\Rules;
use OrangeHRM\Core\Traits\Auth\AuthUserTrait;
use OrangeHRM\Leave\Api\Model\LeaveTypeModel;
use OrangeHRM\Leave\Traits\Service\LeaveEntitlementServiceTrait;
use OrangeHRM\Leave\Traits\Service\LeavePeriodServiceTrait;
use OrangeHRM\Leave\Traits\Service\LeaveTypeServiceTrait;

class EligibleLeaveTypeAPI extends Endpoint implements CollectionEndpoint
{
    use LeaveTypeServiceTrait;
    use LeaveEntitlementServiceTrait;
    use LeavePeriodServiceTrait;
    use AuthUserTrait;

    public const PARAMETER_INCLUDE_ALLOCATED = 'includeAllocated';

    /**
     * @OA\Get(
     *     path="/api/v2/leave/leave-types/eligible",
     *     tags={"Leave/Leave Type"},
     *     summary="Get My Eligible Leave Types",
     *     operationId="get-my-eligible-leave-types",
     *     @OA\Parameter(
     *         name="empNumber",
     *         in="query",
     *         required=false,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Parameter(
     *         name="includeAllocated",
     *         in="query",
     *         required=false,
     *         @OA\Schema(type="boolean", default="false")
     *     ),
     *     @OA\Response(
     *         response="200",
     *         description="Success",
     *         @OA\JsonContent(
     *             @OA\Property(
     *                 property="data",
     *                 ref="#/components/schemas/Leave-LeaveTypeModel"
     *             ),
     *             @OA\Property(property="meta",
     *                 type="object",
     *                 @OA\Property(property="empNumber", type="integer")
     *             )
     *         )
     *     ),
     * )
     *
     * @inheritDoc
     */
    public function getAll(): EndpointResult
    {
        $empNumber = $this->getRequestParams()->getInt(
            RequestParams::PARAM_TYPE_QUERY,
            CommonParams::PARAMETER_EMP_NUMBER,
            $this->getAuthUser()->getEmpNumber()
        );
        $includeAllocated = $this->getRequestParams()->getBoolean(
            RequestParams::PARAM_TYPE_QUERY,
            self::PARAMETER_INCLUDE_ALLOCATED,
            false
        );
        $currentPeriod = $this->getLeavePeriodService()->getCurrentLeavePeriod();
        if (is_null($currentPeriod)) {
            // Leave cannot be applied until the leave period is configured
            return new EndpointCollectionResult(
                LeaveTypeModel::class,
                [],
                new ParameterBag([CommonParams::PARAMETER_TOTAL => 0])
            );
        }
        $leaveTypes = $this->getLeaveTypeService()->getEligibleLeaveTypesByEmpNumber($empNumber, $includeAllocated);

        // Also include leave types with monthly/custom-period entitlements active in current/upcoming period
        $availableIds = $this->getLeaveEntitlementService()
            ->getLeaveEntitlementDao()
            ->getAvailableLeaveTypeIdsForEmployeeFromDate($empNumber, $currentPeriod->getStartDate());

        if (!empty($availableIds)) {
            $existingIds = array_map(fn ($lt) => $lt->getId(), $leaveTypes);
            $missingIds = array_diff($availableIds, $existingIds);
            if (!empty($missingIds)) {
                foreach ($this->getLeaveTypeService()->getLeaveTypeDao()->getLeaveTypeList() as $candidateType) {
                    if (in_array($candidateType->getId(), $missingIds, true)) {
                        $leaveTypes[] = $candidateType;
                    }
                }
            }
        }

        // Include all active special / uncounted leave types (LOP, Maternity, Paternity, Comp Off)
        // as well as any active company leave types so employees see all eligible types.
        $existingIds = array_map(fn ($lt) => $lt->getId(), $leaveTypes);
        foreach ($this->getLeaveTypeService()->getLeaveTypeDao()->getLeaveTypeList() as $candidateType) {
            if (!in_array($candidateType->getId(), $existingIds, true)) {
                $leaveTypes[] = $candidateType;
            }
        }

        return new EndpointCollectionResult(
            LeaveTypeModel::class,
            $leaveTypes,
            new ParameterBag([CommonParams::PARAMETER_EMP_NUMBER => $empNumber])
        );
    }

    /**
     * @inheritDoc
     */
    public function getValidationRuleForGetAll(): ParamRuleCollection
    {
        return new ParamRuleCollection(
            $this->getValidationDecorator()->notRequiredParamRule(
                new ParamRule(
                    CommonParams::PARAMETER_EMP_NUMBER,
                    new Rule(Rules::IN_ACCESSIBLE_EMP_NUMBERS)
                )
            ),
            new ParamRule(
                self::PARAMETER_INCLUDE_ALLOCATED,
                new Rule(Rules::BOOL_VAL)
            )
        );
    }

    /**
     * @inheritDoc
     */
    public function create(): EndpointResult
    {
        throw $this->getNotImplementedException();
    }

    /**
     * @inheritDoc
     */
    public function getValidationRuleForCreate(): ParamRuleCollection
    {
        throw $this->getNotImplementedException();
    }

    /**
     * @inheritDoc
     */
    public function delete(): EndpointResult
    {
        throw $this->getNotImplementedException();
    }

    /**
     * @inheritDoc
     */
    public function getValidationRuleForDelete(): ParamRuleCollection
    {
        throw $this->getNotImplementedException();
    }
}
