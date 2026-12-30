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

namespace OrangeHRM\Pim\Api;

use OpenApi\Annotations as OA;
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
use OrangeHRM\Core\Traits\Auth\AuthUserTrait;
use OrangeHRM\Entity\EmpProfileUpdateRequest;
use OrangeHRM\Pim\Service\ProfileUpdateRequestService;

class ProfileUpdateRequestAPI extends Endpoint implements CrudEndpoint
{
    use AuthUserTrait;

    public const PARAMETER_EMP_NUMBER = 'empNumber';
    public const PARAMETER_STATUS = 'status';
    public const PARAMETER_SECTION = 'section';
    public const PARAMETER_ACTION = 'action';
    public const PARAMETER_COMMENT = 'comment';

    private ?ProfileUpdateRequestService $profileUpdateRequestService = null;

    protected function getProfileUpdateRequestService(): ProfileUpdateRequestService
    {
        return $this->profileUpdateRequestService ??= new ProfileUpdateRequestService();
    }

    /**
     * @OA\Get(
     *     path="/api/v2/pim/profile-update-requests",
     *     tags={"PIM/Profile Update Requests"},
     *     summary="List Profile Update Requests",
     *     operationId="list-profile-update-requests",
     *     @OA\Response(response="200", description="Success")
     * )
     */
    public function getAll(): EndpointResult
    {
        $service = $this->getProfileUpdateRequestService();
        $isAdmin = $service->isAdminUser();

        $empNumber = $this->getRequestParams()->getIntOrNull(RequestParams::PARAM_TYPE_QUERY, self::PARAMETER_EMP_NUMBER);
        $status = $this->getRequestParams()->getStringOrNull(RequestParams::PARAM_TYPE_QUERY, self::PARAMETER_STATUS);
        $section = $this->getRequestParams()->getStringOrNull(RequestParams::PARAM_TYPE_QUERY, self::PARAMETER_SECTION);

        if (!$isAdmin) {
            $empNumber = $this->getAuthUser()->getEmpNumber();
            if ($empNumber === null) {
                return new EndpointCollectionResult(ArrayModel::class, [], new ParameterBag([
                    CommonParams::PARAMETER_TOTAL => 0,
                    'pendingCount' => 0,
                ]));
            }
        }

        $items = $service->getRequests($status, $empNumber, $section);
        $pendingCount = $isAdmin
            ? $service->getPendingCount()
            : count(array_filter($items, static fn (array $r) => $r['status'] === EmpProfileUpdateRequest::STATUS_PENDING));

        return new EndpointCollectionResult(
            ArrayModel::class,
            $items,
            new ParameterBag([
                CommonParams::PARAMETER_TOTAL => count($items),
                'pendingCount' => $pendingCount,
            ])
        );
    }

    public function getValidationRuleForGetAll(): ParamRuleCollection
    {
        return new ParamRuleCollection(
            $this->getValidationDecorator()->notRequiredParamRule(
                new ParamRule(self::PARAMETER_EMP_NUMBER, new Rule(Rules::POSITIVE))
            ),
            $this->getValidationDecorator()->notRequiredParamRule(
                new ParamRule(self::PARAMETER_STATUS, new Rule(Rules::IN, [['PENDING', 'APPROVED', 'REJECTED', 'ALL']]))
            ),
            $this->getValidationDecorator()->notRequiredParamRule(
                new ParamRule(self::PARAMETER_SECTION, new Rule(Rules::IN, [[
                    EmpProfileUpdateRequest::SECTION_PERSONAL,
                    EmpProfileUpdateRequest::SECTION_CONTACT,
                ]]))
            ),
            ...$this->getSortingAndPaginationParamsRules()
        );
    }

    public function getOne(): EndpointResult
    {
        throw $this->getNotImplementedException();
    }

    public function getValidationRuleForGetOne(): ParamRuleCollection
    {
        throw $this->getNotImplementedException();
    }

    public function create(): EndpointResult
    {
        throw $this->getNotImplementedException();
    }

    public function getValidationRuleForCreate(): ParamRuleCollection
    {
        throw $this->getNotImplementedException();
    }

    /**
     * @OA\Put(
     *     path="/api/v2/pim/profile-update-requests/{id}",
     *     tags={"PIM/Profile Update Requests"},
     *     summary="Approve or Reject an Employee Profile Update Request",
     *     operationId="review-profile-update-request",
     *     @OA\Response(response="200", description="Success")
     * )
     */
    public function update(): EndpointResult
    {
        $service = $this->getProfileUpdateRequestService();
        if (!$service->isAdminUser()) {
            throw $this->getForbiddenException('Only Admin can approve or reject employee profile updates.');
        }

        $id = $this->getRequestParams()->getInt(RequestParams::PARAM_TYPE_ATTRIBUTE, CommonParams::PARAMETER_ID);
        $action = $this->getRequestParams()->getString(RequestParams::PARAM_TYPE_BODY, self::PARAMETER_ACTION);
        $comment = $this->getRequestParams()->getStringOrNull(RequestParams::PARAM_TYPE_BODY, self::PARAMETER_COMMENT);

        $reviewerUserId = (int)$this->getAuthUser()->getUserId();
        $updated = $service->reviewRequest($id, $action, $reviewerUserId, $comment);

        return new EndpointResourceResult(ArrayModel::class, $updated);
    }

    public function getValidationRuleForUpdate(): ParamRuleCollection
    {
        return new ParamRuleCollection(
            new ParamRule(CommonParams::PARAMETER_ID, new Rule(Rules::POSITIVE)),
            $this->getValidationDecorator()->requiredParamRule(
                new ParamRule(self::PARAMETER_ACTION, new Rule(Rules::IN, [['APPROVE', 'REJECT']]))
            ),
            $this->getValidationDecorator()->notRequiredParamRule(
                new ParamRule(self::PARAMETER_COMMENT, new Rule(Rules::STRING_TYPE), new Rule(Rules::LENGTH, [null, 500])),
                true
            )
        );
    }

    public function delete(): EndpointResult
    {
        throw $this->getNotImplementedException();
    }

    public function getValidationRuleForDelete(): ParamRuleCollection
    {
        throw $this->getNotImplementedException();
    }
}
