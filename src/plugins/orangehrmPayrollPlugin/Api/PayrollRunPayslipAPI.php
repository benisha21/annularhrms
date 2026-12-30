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
use OrangeHRM\Core\Api\V2\CrudEndpoint;
use OrangeHRM\Core\Api\V2\Endpoint;
use OrangeHRM\Core\Api\V2\EndpointCollectionResult;
use OrangeHRM\Core\Api\V2\EndpointResourceResult;
use OrangeHRM\Core\Api\V2\EndpointResult;
use OrangeHRM\Core\Api\V2\ParameterBag;
use OrangeHRM\Core\Api\V2\RequestParams;
use OrangeHRM\Core\Api\V2\Validator\ParamRule;
use OrangeHRM\Core\Api\V2\Validator\ParamRuleCollection;
use OrangeHRM\Core\Api\V2\Validator\Rule;
use OrangeHRM\Core\Api\V2\Validator\Rules;
use OrangeHRM\Entity\PayrollRun;
use OrangeHRM\Payroll\Api\Model\PayslipModel;
use OrangeHRM\Payroll\Dto\PayslipSearchFilterParams;
use OrangeHRM\Payroll\Traits\Service\PayrollServiceTrait;

class PayrollRunPayslipAPI extends Endpoint implements CrudEndpoint
{
    use PayrollServiceTrait;

    public const PARAMETER_RUN_ID = 'runId';
    public const PARAMETER_BASIC_SALARY = 'basicSalary';
    public const PARAMETER_BREAKDOWN = 'breakdown';
    public const PARAMETER_NOTES = 'notes';

    /**
     * @OA\Get(
     *     path="/api/v2/payroll/runs/{runId}/payslips",
     *     tags={"Payroll/Payslips"},
     *     summary="List Payslips in a Payroll Run",
     *     operationId="list-payroll-run-payslips",
     *     @OA\Response(response="200", description="Success")
     * )
     */
    public function getAll(): EndpointResult
    {
        $runId = $this->getRequestParams()->getInt(RequestParams::PARAM_TYPE_ATTRIBUTE, self::PARAMETER_RUN_ID);
        $run = $this->getPayrollService()->getPayrollDao()->getPayrollRunById($runId);
        if ($run === null) {
            throw $this->getRecordNotFoundException();
        }

        $filterParams = new PayslipSearchFilterParams();
        $this->setSortingAndPaginationParams($filterParams);
        $filterParams->setPayrollRunId($runId);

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
            new ParamRule(self::PARAMETER_RUN_ID, new Rule(Rules::POSITIVE)),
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

    /**
     * @OA\Get(
     *     path="/api/v2/payroll/runs/{runId}/payslips/{id}",
     *     tags={"Payroll/Payslips"},
     *     summary="Get a Payslip in a Payroll Run",
     *     operationId="get-payroll-run-payslip",
     *     @OA\Response(response="200", description="Success")
     * )
     */
    public function getOne(): EndpointResult
    {
        $runId = $this->getRequestParams()->getInt(RequestParams::PARAM_TYPE_ATTRIBUTE, self::PARAMETER_RUN_ID);
        $id = $this->getRequestParams()->getInt(RequestParams::PARAM_TYPE_ATTRIBUTE, CommonParams::PARAMETER_ID);
        $payslip = $this->getPayrollService()->getPayrollDao()->getPayslipById($id);
        if ($payslip === null || $payslip->getPayrollRun()->getId() !== $runId) {
            throw $this->getRecordNotFoundException();
        }
        return new EndpointResourceResult(PayslipModel::class, $payslip);
    }

    public function getValidationRuleForGetOne(): ParamRuleCollection
    {
        return new ParamRuleCollection(
            new ParamRule(self::PARAMETER_RUN_ID, new Rule(Rules::POSITIVE)),
            new ParamRule(CommonParams::PARAMETER_ID, new Rule(Rules::POSITIVE))
        );
    }

    /**
     * @OA\Put(
     *     path="/api/v2/payroll/runs/{runId}/payslips/{id}",
     *     tags={"Payroll/Payslips"},
     *     summary="Adjust a Payslip",
     *     operationId="update-payroll-run-payslip",
     *     @OA\Response(response="200", description="Success")
     * )
     */
    public function update(): EndpointResult
    {
        $runId = $this->getRequestParams()->getInt(RequestParams::PARAM_TYPE_ATTRIBUTE, self::PARAMETER_RUN_ID);
        $id = $this->getRequestParams()->getInt(RequestParams::PARAM_TYPE_ATTRIBUTE, CommonParams::PARAMETER_ID);
        $payslip = $this->getPayrollService()->getPayrollDao()->getPayslipById($id);
        if ($payslip === null || $payslip->getPayrollRun()->getId() !== $runId) {
            throw $this->getRecordNotFoundException();
        }

        if ($payslip->getPayrollRun()->getStatus() !== PayrollRun::STATUS_DRAFT) {
            throw $this->getBadRequestException('Only payslips of a draft payroll run can be changed.');
        }

        $basicSalary = (float)$this->getRequestParams()->getFloat(RequestParams::PARAM_TYPE_BODY, self::PARAMETER_BASIC_SALARY);
        $breakdown = $this->getRequestParams()->getArray(RequestParams::PARAM_TYPE_BODY, self::PARAMETER_BREAKDOWN, []);
        foreach ($breakdown as $item) {
            if (!is_array($item) || !is_numeric($item['amount'] ?? null) || $item['amount'] < 0) {
                throw $this->getInvalidParamException([self::PARAMETER_BREAKDOWN]);
            }
        }
        $notes = $this->getRequestParams()->getStringOrNull(RequestParams::PARAM_TYPE_BODY, self::PARAMETER_NOTES);

        $payslip = $this->getPayrollService()->updatePayslip($payslip, $basicSalary, $breakdown, $notes);
        return new EndpointResourceResult(PayslipModel::class, $payslip);
    }

    public function getValidationRuleForUpdate(): ParamRuleCollection
    {
        return new ParamRuleCollection(
            new ParamRule(self::PARAMETER_RUN_ID, new Rule(Rules::POSITIVE)),
            new ParamRule(CommonParams::PARAMETER_ID, new Rule(Rules::POSITIVE)),
            new ParamRule(self::PARAMETER_BASIC_SALARY, new Rule(Rules::ZERO_OR_POSITIVE)),
            $this->getValidationDecorator()->notRequiredParamRule(
                new ParamRule(self::PARAMETER_BREAKDOWN, new Rule(Rules::ARRAY_TYPE))
            ),
            $this->getValidationDecorator()->notRequiredParamRule(
                new ParamRule(self::PARAMETER_NOTES, new Rule(Rules::STRING_TYPE), new Rule(Rules::LENGTH, [0, 500]))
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
