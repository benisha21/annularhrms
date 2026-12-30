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

use DateTime;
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
use OrangeHRM\Core\Traits\ORM\EntityManagerHelperTrait;
use OrangeHRM\Entity\PayrollRun;
use OrangeHRM\Entity\User;
use OrangeHRM\Payroll\Api\Model\PayrollRunModel;
use OrangeHRM\Payroll\Dto\PayrollRunSearchFilterParams;
use OrangeHRM\Payroll\Traits\Service\PayrollServiceTrait;

class PayrollRunAPI extends Endpoint implements CrudEndpoint
{
    use PayrollServiceTrait;
    use AuthUserTrait;
    use EntityManagerHelperTrait;

    public const PARAMETER_TITLE = 'title';
    public const PARAMETER_PAY_PERIOD_START = 'payPeriodStart';
    public const PARAMETER_PAY_PERIOD_END = 'payPeriodEnd';
    public const PARAMETER_PAY_DATE = 'payDate';
    public const PARAMETER_CURRENCY_ID = 'currencyId';
    public const PARAMETER_STATUS = 'status';
    public const PARAMETER_ACTION = 'action';

    /**
     * Allowed status changes. A paid payroll run is final.
     */
    public const STATUS_TRANSITIONS = [
        PayrollRun::STATUS_DRAFT => [PayrollRun::STATUS_FINALIZED],
        PayrollRun::STATUS_FINALIZED => [PayrollRun::STATUS_DRAFT, PayrollRun::STATUS_PAID],
        PayrollRun::STATUS_PAID => [],
    ];

    /**
     * @OA\Get(
     *     path="/api/v2/payroll/runs",
     *     tags={"Payroll/Runs"},
     *     summary="List Payroll Runs",
     *     operationId="list-payroll-runs",
     *     @OA\Response(response="200", description="Success")
     * )
     */
    public function getAll(): EndpointResult
    {
        $filterParams = new PayrollRunSearchFilterParams();
        $this->setSortingAndPaginationParams($filterParams);
        $filterParams->setTitle(
            $this->getRequestParams()->getStringOrNull(RequestParams::PARAM_TYPE_QUERY, self::PARAMETER_TITLE)
        );
        $filterParams->setStatus(
            $this->getRequestParams()->getStringOrNull(RequestParams::PARAM_TYPE_QUERY, self::PARAMETER_STATUS)
        );

        $list = $this->getPayrollService()->getPayrollDao()->getPayrollRunList($filterParams);
        $count = $this->getPayrollService()->getPayrollDao()->getPayrollRunCount($filterParams);

        return new EndpointCollectionResult(
            PayrollRunModel::class,
            $list,
            new ParameterBag([CommonParams::PARAMETER_TOTAL => $count])
        );
    }

    public function getValidationRuleForGetAll(): ParamRuleCollection
    {
        return new ParamRuleCollection(
            $this->getValidationDecorator()->notRequiredParamRule(
                new ParamRule(self::PARAMETER_TITLE, new Rule(Rules::STRING_TYPE))
            ),
            $this->getValidationDecorator()->notRequiredParamRule(
                new ParamRule(self::PARAMETER_STATUS, new Rule(Rules::IN, [[PayrollRun::STATUS_DRAFT, PayrollRun::STATUS_FINALIZED, PayrollRun::STATUS_PAID]]))
            ),
            ...$this->getSortingAndPaginationParamsRules(PayrollRunSearchFilterParams::ALLOWED_SORT_FIELDS)
        );
    }

    /**
     * @OA\Post(
     *     path="/api/v2/payroll/runs",
     *     tags={"Payroll/Runs"},
     *     summary="Create Payroll Run",
     *     operationId="create-payroll-run",
     *     @OA\Response(response="200", description="Success")
     * )
     */
    public function create(): EndpointResult
    {
        $title = $this->getRequestParams()->getString(RequestParams::PARAM_TYPE_BODY, self::PARAMETER_TITLE);
        $start = new DateTime($this->getRequestParams()->getString(RequestParams::PARAM_TYPE_BODY, self::PARAMETER_PAY_PERIOD_START));
        $end = new DateTime($this->getRequestParams()->getString(RequestParams::PARAM_TYPE_BODY, self::PARAMETER_PAY_PERIOD_END));
        $payDateStr = $this->getRequestParams()->getStringOrNull(RequestParams::PARAM_TYPE_BODY, self::PARAMETER_PAY_DATE);
        $payDate = $payDateStr ? new DateTime($payDateStr) : null;
        if ($start > $end) {
            throw $this->getInvalidParamException([self::PARAMETER_PAY_PERIOD_END]);
        }
        $currencyId = $this->getRequestParams()->getString(RequestParams::PARAM_TYPE_BODY, self::PARAMETER_CURRENCY_ID, 'USD');

        $userId = $this->getAuthUser()->getUserId();
        /** @var User|null $user */
        $user = $userId ? $this->getReference(User::class, $userId) : null;

        $run = $this->getPayrollService()->createPayrollRun($title, $start, $end, $payDate, $currencyId, $user);
        return new EndpointResourceResult(PayrollRunModel::class, $run);
    }

    public function getValidationRuleForCreate(): ParamRuleCollection
    {
        return new ParamRuleCollection(
            new ParamRule(self::PARAMETER_TITLE, new Rule(Rules::STRING_TYPE), new Rule(Rules::LENGTH, [1, 150])),
            new ParamRule(self::PARAMETER_PAY_PERIOD_START, new Rule(Rules::API_DATE)),
            new ParamRule(self::PARAMETER_PAY_PERIOD_END, new Rule(Rules::API_DATE)),
            $this->getValidationDecorator()->notRequiredParamRule(
                new ParamRule(self::PARAMETER_PAY_DATE, new Rule(Rules::API_DATE))
            ),
            $this->getValidationDecorator()->notRequiredParamRule(
                new ParamRule(self::PARAMETER_CURRENCY_ID, new Rule(Rules::CURRENCY))
            )
        );
    }

    /**
     * @OA\Get(
     *     path="/api/v2/payroll/runs/{id}",
     *     tags={"Payroll/Runs"},
     *     summary="Get Payroll Run",
     *     operationId="get-payroll-run",
     *     @OA\Response(response="200", description="Success")
     * )
     */
    public function getOne(): EndpointResult
    {
        $id = $this->getRequestParams()->getInt(RequestParams::PARAM_TYPE_ATTRIBUTE, CommonParams::PARAMETER_ID);
        $run = $this->getPayrollService()->getPayrollDao()->getPayrollRunById($id);
        if ($run === null) {
            throw $this->getRecordNotFoundException();
        }
        return new EndpointResourceResult(PayrollRunModel::class, $run);
    }

    public function getValidationRuleForGetOne(): ParamRuleCollection
    {
        return new ParamRuleCollection(
            new ParamRule(CommonParams::PARAMETER_ID, new Rule(Rules::POSITIVE))
        );
    }

    /**
     * @OA\Put(
     *     path="/api/v2/payroll/runs/{id}",
     *     tags={"Payroll/Runs"},
     *     summary="Update or Recalculate Payroll Run",
     *     operationId="update-payroll-run",
     *     @OA\Response(response="200", description="Success")
     * )
     */
    public function update(): EndpointResult
    {
        $id = $this->getRequestParams()->getInt(RequestParams::PARAM_TYPE_ATTRIBUTE, CommonParams::PARAMETER_ID);
        $run = $this->getPayrollService()->getPayrollDao()->getPayrollRunById($id);
        if ($run === null) {
            throw $this->getRecordNotFoundException();
        }

        $action = $this->getRequestParams()->getStringOrNull(RequestParams::PARAM_TYPE_BODY, self::PARAMETER_ACTION);
        if ($action === 'RECALCULATE') {
            if ($run->getStatus() !== PayrollRun::STATUS_DRAFT) {
                throw $this->getInvalidParamException(['action']);
            }
            $run = $this->getPayrollService()->generatePayslipsForRun($run);
            return new EndpointResourceResult(PayrollRunModel::class, $run);
        }

        $status = $this->getRequestParams()->getStringOrNull(RequestParams::PARAM_TYPE_BODY, self::PARAMETER_STATUS);
        if ($status !== null && $status !== $run->getStatus()) {
            if (!in_array($status, self::STATUS_TRANSITIONS[$run->getStatus()] ?? [], true)) {
                throw $this->getBadRequestException(
                    "Payroll run cannot be changed from {$run->getStatus()} to $status."
                );
            }
            $run = $this->getPayrollService()->updatePayrollRunStatus($run, $status);
        }

        return new EndpointResourceResult(PayrollRunModel::class, $run);
    }

    public function getValidationRuleForUpdate(): ParamRuleCollection
    {
        return new ParamRuleCollection(
            new ParamRule(CommonParams::PARAMETER_ID, new Rule(Rules::POSITIVE)),
            $this->getValidationDecorator()->notRequiredParamRule(
                new ParamRule(self::PARAMETER_STATUS, new Rule(Rules::IN, [[PayrollRun::STATUS_DRAFT, PayrollRun::STATUS_FINALIZED, PayrollRun::STATUS_PAID]]))
            ),
            $this->getValidationDecorator()->notRequiredParamRule(
                new ParamRule(self::PARAMETER_ACTION, new Rule(Rules::IN, [['RECALCULATE']]))
            )
        );
    }

    /**
     * @OA\Delete(
     *     path="/api/v2/payroll/runs",
     *     tags={"Payroll/Runs"},
     *     summary="Delete Payroll Runs",
     *     operationId="delete-payroll-runs",
     *     @OA\Response(response="200", description="Success")
     * )
     */
    public function delete(): EndpointResult
    {
        $ids = $this->getRequestParams()->getArray(RequestParams::PARAM_TYPE_BODY, CommonParams::PARAMETER_IDS);
        foreach ($ids as $id) {
            $run = $this->getPayrollService()->getPayrollDao()->getPayrollRunById($id);
            if ($run !== null && $run->getStatus() !== PayrollRun::STATUS_DRAFT) {
                throw $this->getBadRequestException('Only draft payroll runs can be deleted.');
            }
        }
        $this->getPayrollService()->getPayrollDao()->deletePayrollRuns($ids);
        return new EndpointResourceResult(ArrayModel::class, $ids);
    }

    public function getValidationRuleForDelete(): ParamRuleCollection
    {
        return new ParamRuleCollection(
            new ParamRule(CommonParams::PARAMETER_IDS, new Rule(Rules::INT_ARRAY))
        );
    }
}
