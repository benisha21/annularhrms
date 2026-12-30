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
use OrangeHRM\Core\Api\V2\Model\ArrayModel;
use OrangeHRM\Core\Api\V2\ParameterBag;
use OrangeHRM\Core\Api\V2\RequestParams;
use OrangeHRM\Core\Api\V2\Validator\ParamRule;
use OrangeHRM\Core\Api\V2\Validator\ParamRuleCollection;
use OrangeHRM\Core\Api\V2\Validator\Rule;
use OrangeHRM\Core\Api\V2\Validator\Rules;
use OrangeHRM\Entity\PayrollComponent;
use OrangeHRM\Payroll\Api\Model\PayrollComponentModel;
use OrangeHRM\Payroll\Dto\PayrollComponentSearchFilterParams;
use OrangeHRM\Payroll\Traits\Service\PayrollServiceTrait;

class PayrollComponentAPI extends Endpoint implements CrudEndpoint
{
    use PayrollServiceTrait;

    public const PARAMETER_NAME = 'name';
    public const PARAMETER_TYPE = 'type';
    public const PARAMETER_CALCULATION_TYPE = 'calculationType';
    public const PARAMETER_DEFAULT_VALUE = 'defaultValue';
    public const PARAMETER_IS_ACTIVE = 'isActive';

    /**
     * @OA\Get(
     *     path="/api/v2/payroll/components",
     *     tags={"Payroll/Components"},
     *     summary="List Payroll Components",
     *     operationId="list-payroll-components",
     *     @OA\Response(response="200", description="Success")
     * )
     */
    public function getAll(): EndpointResult
    {
        $filterParams = new PayrollComponentSearchFilterParams();
        $this->setSortingAndPaginationParams($filterParams);
        $filterParams->setName(
            $this->getRequestParams()->getStringOrNull(RequestParams::PARAM_TYPE_QUERY, self::PARAMETER_NAME)
        );
        $filterParams->setType(
            $this->getRequestParams()->getStringOrNull(RequestParams::PARAM_TYPE_QUERY, self::PARAMETER_TYPE)
        );
        $filterParams->setIsActive(
            $this->getRequestParams()->getBooleanOrNull(RequestParams::PARAM_TYPE_QUERY, self::PARAMETER_IS_ACTIVE)
        );

        $list = $this->getPayrollService()->getPayrollDao()->getPayrollComponentList($filterParams);
        $count = $this->getPayrollService()->getPayrollDao()->getPayrollComponentCount($filterParams);

        return new EndpointCollectionResult(
            PayrollComponentModel::class,
            $list,
            new ParameterBag([CommonParams::PARAMETER_TOTAL => $count])
        );
    }

    public function getValidationRuleForGetAll(): ParamRuleCollection
    {
        return new ParamRuleCollection(
            $this->getValidationDecorator()->notRequiredParamRule(
                new ParamRule(self::PARAMETER_NAME, new Rule(Rules::STRING_TYPE))
            ),
            $this->getValidationDecorator()->notRequiredParamRule(
                new ParamRule(self::PARAMETER_TYPE, new Rule(Rules::IN, [[PayrollComponent::TYPE_EARNING, PayrollComponent::TYPE_DEDUCTION]]))
            ),
            new ParamRule(self::PARAMETER_IS_ACTIVE, new Rule(Rules::BOOL_VAL)),
            ...$this->getSortingAndPaginationParamsRules(PayrollComponentSearchFilterParams::ALLOWED_SORT_FIELDS)
        );
    }

    /**
     * @OA\Post(
     *     path="/api/v2/payroll/components",
     *     tags={"Payroll/Components"},
     *     summary="Create Payroll Component",
     *     operationId="create-payroll-component",
     *     @OA\Response(response="200", description="Success")
     * )
     */
    public function create(): EndpointResult
    {
        $this->validateComponent();
        $component = new PayrollComponent();
        $this->hydrateComponent($component);
        $this->getPayrollService()->getPayrollDao()->savePayrollComponent($component);
        return new EndpointResourceResult(PayrollComponentModel::class, $component);
    }

    public function getValidationRuleForCreate(): ParamRuleCollection
    {
        return $this->getSaveValidationRules();
    }

    /**
     * @OA\Get(
     *     path="/api/v2/payroll/components/{id}",
     *     tags={"Payroll/Components"},
     *     summary="Get Payroll Component",
     *     operationId="get-payroll-component",
     *     @OA\Response(response="200", description="Success")
     * )
     */
    public function getOne(): EndpointResult
    {
        $id = $this->getRequestParams()->getInt(RequestParams::PARAM_TYPE_ATTRIBUTE, CommonParams::PARAMETER_ID);
        $component = $this->getPayrollService()->getPayrollDao()->getPayrollComponentById($id);
        if ($component === null) {
            throw $this->getRecordNotFoundException();
        }
        return new EndpointResourceResult(PayrollComponentModel::class, $component);
    }

    public function getValidationRuleForGetOne(): ParamRuleCollection
    {
        return new ParamRuleCollection(
            new ParamRule(CommonParams::PARAMETER_ID, new Rule(Rules::POSITIVE))
        );
    }

    /**
     * @OA\Put(
     *     path="/api/v2/payroll/components/{id}",
     *     tags={"Payroll/Components"},
     *     summary="Update Payroll Component",
     *     operationId="update-payroll-component",
     *     @OA\Response(response="200", description="Success")
     * )
     */
    public function update(): EndpointResult
    {
        $id = $this->getRequestParams()->getInt(RequestParams::PARAM_TYPE_ATTRIBUTE, CommonParams::PARAMETER_ID);
        $component = $this->getPayrollService()->getPayrollDao()->getPayrollComponentById($id);
        if ($component === null) {
            throw $this->getRecordNotFoundException();
        }
        $this->validateComponent($id);
        $this->hydrateComponent($component);
        $this->getPayrollService()->getPayrollDao()->savePayrollComponent($component);
        return new EndpointResourceResult(PayrollComponentModel::class, $component);
    }

    public function getValidationRuleForUpdate(): ParamRuleCollection
    {
        $rules = $this->getSaveValidationRules();
        $rules->addParamValidation(new ParamRule(CommonParams::PARAMETER_ID, new Rule(Rules::POSITIVE)));
        return $rules;
    }

    /**
     * @OA\Delete(
     *     path="/api/v2/payroll/components",
     *     tags={"Payroll/Components"},
     *     summary="Delete Payroll Components",
     *     operationId="delete-payroll-components",
     *     @OA\Response(response="200", description="Success")
     * )
     */
    public function delete(): EndpointResult
    {
        $ids = $this->getRequestParams()->getArray(RequestParams::PARAM_TYPE_BODY, CommonParams::PARAMETER_IDS);
        $this->getPayrollService()->getPayrollDao()->deletePayrollComponents($ids);
        return new EndpointResourceResult(ArrayModel::class, $ids);
    }

    public function getValidationRuleForDelete(): ParamRuleCollection
    {
        return new ParamRuleCollection(
            new ParamRule(CommonParams::PARAMETER_IDS, new Rule(Rules::INT_ARRAY))
        );
    }

    private function getSaveValidationRules(): ParamRuleCollection
    {
        return new ParamRuleCollection(
            new ParamRule(self::PARAMETER_NAME, new Rule(Rules::STRING_TYPE), new Rule(Rules::LENGTH, [1, 100])),
            new ParamRule(self::PARAMETER_TYPE, new Rule(Rules::IN, [[PayrollComponent::TYPE_EARNING, PayrollComponent::TYPE_DEDUCTION]])),
            new ParamRule(self::PARAMETER_CALCULATION_TYPE, new Rule(Rules::IN, [[PayrollComponent::CALC_FIXED, PayrollComponent::CALC_PERCENTAGE]])),
            new ParamRule(self::PARAMETER_DEFAULT_VALUE, new Rule(Rules::ZERO_OR_POSITIVE)),
            $this->getValidationDecorator()->notRequiredParamRule(
                new ParamRule(self::PARAMETER_IS_ACTIVE, new Rule(Rules::BOOL_TYPE))
            )
        );
    }

    /**
     * Component names are unique and a percentage cannot be more than 100
     */
    private function validateComponent(?int $id = null): void
    {
        $calculationType = $this->getRequestParams()->getString(RequestParams::PARAM_TYPE_BODY, self::PARAMETER_CALCULATION_TYPE);
        $defaultValue = $this->getRequestParams()->getFloat(RequestParams::PARAM_TYPE_BODY, self::PARAMETER_DEFAULT_VALUE);
        if ($calculationType === PayrollComponent::CALC_PERCENTAGE && $defaultValue > 100) {
            throw $this->getBadRequestException('Percentage should not be more than 100.');
        }

        $name = trim($this->getRequestParams()->getString(RequestParams::PARAM_TYPE_BODY, self::PARAMETER_NAME));
        if ($this->getPayrollService()->getPayrollDao()->isPayrollComponentNameTaken($name, $id)) {
            throw $this->getBadRequestException('A salary component with this name already exists.');
        }
    }

    private function hydrateComponent(PayrollComponent $component): void
    {
        $component->setName($this->getRequestParams()->getString(RequestParams::PARAM_TYPE_BODY, self::PARAMETER_NAME));
        $component->setType($this->getRequestParams()->getString(RequestParams::PARAM_TYPE_BODY, self::PARAMETER_TYPE));
        $component->setCalculationType($this->getRequestParams()->getString(RequestParams::PARAM_TYPE_BODY, self::PARAMETER_CALCULATION_TYPE));
        $component->setDefaultValue((float)$this->getRequestParams()->getFloat(RequestParams::PARAM_TYPE_BODY, self::PARAMETER_DEFAULT_VALUE));
        $component->setIsActive($this->getRequestParams()->getBoolean(RequestParams::PARAM_TYPE_BODY, self::PARAMETER_IS_ACTIVE, true));
    }
}
