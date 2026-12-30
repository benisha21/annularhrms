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

namespace OrangeHRM\Payroll\Api;

use OpenApi\Annotations as OA;
use OrangeHRM\Core\Api\CommonParams;
use OrangeHRM\Core\Api\V2\CollectionEndpoint;
use OrangeHRM\Core\Api\V2\Endpoint;
use OrangeHRM\Core\Api\V2\EndpointCollectionResult;
use OrangeHRM\Core\Api\V2\EndpointResult;
use OrangeHRM\Core\Api\V2\ParameterBag;
use OrangeHRM\Core\Api\V2\Validator\ParamRuleCollection;
use OrangeHRM\Core\Traits\Auth\AuthUserTrait;
use OrangeHRM\Payroll\Api\Model\PayslipModel;
use OrangeHRM\Payroll\Dto\PayslipSearchFilterParams;
use OrangeHRM\Payroll\Traits\Service\PayrollServiceTrait;

class MyPayslipAPI extends Endpoint implements CollectionEndpoint
{
    use PayrollServiceTrait;
    use AuthUserTrait;

    /**
     * @OA\Get(
     *     path="/api/v2/payroll/my-payslips",
     *     tags={"Payroll/MyPayslips"},
     *     summary="List Current Employee Payslips",
     *     operationId="list-my-payslips",
     *     @OA\Response(response="200", description="Success")
     * )
     */
    public function getAll(): EndpointResult
    {
        $empNumber = $this->getAuthUser()->getEmpNumber();
        if (is_null($empNumber)) {
            return new EndpointCollectionResult(
                PayslipModel::class,
                [],
                new ParameterBag([CommonParams::PARAMETER_TOTAL => 0])
            );
        }
        $filterParams = new PayslipSearchFilterParams();
        $this->setSortingAndPaginationParams($filterParams);
        $filterParams->setEmpNumber($empNumber);
        $filterParams->setExcludeDraft(true);

        $list = $this->getPayrollService()->getPayrollDao()->getPayslipList($filterParams);
        $count = $this->getPayrollService()->getPayrollDao()->getPayslipCount($filterParams);

        return new EndpointCollectionResult(
            PayslipModel::class,
            $list,
            new ParameterBag([CommonParams::PARAMETER_TOTAL => $count])
        );
    }

    public function getValidationRuleForGetAll(): ParamRuleCollection
    {
        return new ParamRuleCollection(
            ...$this->getSortingAndPaginationParamsRules(PayslipSearchFilterParams::ALLOWED_SORT_FIELDS)
        );
    }

    public function create(): EndpointResult
    {
        throw $this->getNotImplementedException();
    }

    public function getValidationRuleForCreate(): ParamRuleCollection
    {
        throw $this->getNotImplementedException();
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
