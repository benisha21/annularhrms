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
use OrangeHRM\Core\Api\V2\Model\ArrayModel;
use OrangeHRM\Core\Api\V2\ParameterBag;
use OrangeHRM\Core\Api\V2\RequestParams;
use OrangeHRM\Core\Api\V2\Validator\ParamRule;
use OrangeHRM\Core\Api\V2\Validator\ParamRuleCollection;
use OrangeHRM\Core\Api\V2\Validator\Rule;
use OrangeHRM\Core\Api\V2\Validator\Rules;
use OrangeHRM\Core\Traits\UserRoleManagerTrait;
use OrangeHRM\Entity\Employee;
use OrangeHRM\Entity\Leave;
use OrangeHRM\Leave\Traits\Service\LeaveEntitlementServiceTrait;
use OrangeHRM\Leave\Traits\Service\LeavePeriodServiceTrait;
use OrangeHRM\Leave\Traits\Service\LeaveRequestServiceTrait;
use OrangeHRM\Pim\Dto\EmployeeSearchFilterParams;
use OrangeHRM\Pim\Traits\Service\EmployeeServiceTrait;

class LeaveDashboardAPI extends Endpoint implements CollectionEndpoint
{
    use LeaveEntitlementServiceTrait;
    use LeavePeriodServiceTrait;
    use LeaveRequestServiceTrait;
    use EmployeeServiceTrait;
    use UserRoleManagerTrait;

    /**
     * @OA\Get(
     *     path="/api/v2/leave/dashboard",
     *     tags={"Leave/Reports"},
     *     summary="Get Leave Dashboard Master & Individual Employee Summary",
     *     operationId="get-leave-dashboard-summary",
     *     @OA\Response(response="200", description="Success")
     * )
     */
    public function getAll(): EndpointResult
    {
        $period = $this->getLeavePeriodService()->getCurrentLeavePeriod();
        if (is_null($period)) {
            throw $this->getBadRequestException('Leave period is not defined. Please configure the leave period first.');
        }
        $fromDate = $this->getRequestParams()->getDateTimeOrNull(RequestParams::PARAM_TYPE_QUERY, 'fromDate')
            ?? $period->getStartDate();
        $toDate = $this->getRequestParams()->getDateTimeOrNull(RequestParams::PARAM_TYPE_QUERY, 'toDate')
            ?? $period->getEndDate();
        if ($fromDate > $toDate) {
            throw $this->getInvalidParamException(['toDate']);
        }
        $leaveTypeIdFilter = $this->getRequestParams()->getIntOrNull(RequestParams::PARAM_TYPE_QUERY, 'leaveTypeId');
        $locationId = $this->getRequestParams()->getIntOrNull(RequestParams::PARAM_TYPE_QUERY, 'locationId');
        $jobTitleId = $this->getRequestParams()->getIntOrNull(RequestParams::PARAM_TYPE_QUERY, 'jobTitleId');
        $empNumberFilter = $this->getRequestParams()->getIntOrNull(RequestParams::PARAM_TYPE_QUERY, 'empNumber');
        $includeEmployees = $this->getRequestParams()->getString(
            RequestParams::PARAM_TYPE_QUERY,
            'includeEmployees',
            EmployeeSearchFilterParams::INCLUDE_EMPLOYEES_ONLY_CURRENT
        );

        $accessibleEmpNumbers = $this->getUserRoleManager()->getAccessibleEntityIds(Employee::class);
        if ($empNumberFilter !== null) {
            $accessibleEmpNumbers = in_array($empNumberFilter, $accessibleEmpNumbers, true)
                ? [$empNumberFilter]
                : [];
        }

        $empSearch = new EmployeeSearchFilterParams();
        $empSearch->setLimit(0);
        $empSearch->setIncludeEmployees($includeEmployees);
        if ($locationId !== null) {
            $empSearch->setLocationId($locationId);
        }
        if ($jobTitleId !== null) {
            $empSearch->setJobTitleId($jobTitleId);
        }
        $empSearch->setEmployeeNumbers($accessibleEmpNumbers);

        $employees = empty($accessibleEmpNumbers)
            ? []
            : $this->getEmployeeService()->getEmployeeDao()->getEmployeeList($empSearch);

        $activeLeaveTypes = $this->getLeaveEntitlementService()->getLeaveEntitlementDao()->getActiveLeaveTypes();
        $leaveTypesMeta = [];
        $filteredLeaveTypes = [];
        foreach ($activeLeaveTypes as $lt) {
            $leaveTypesMeta[] = [
                'id' => $lt->getId(),
                'name' => $lt->getName(),
                'isLop' => $lt->isLop(),
            ];
            if ($leaveTypeIdFilter === null || $lt->getId() === $leaveTypeIdFilter) {
                $filteredLeaveTypes[] = $lt;
            }
        }

        $rejectedLeaveDays = $this->getLeaveRequestService()->getLeaveRequestDao()->getLeaveDaysByStatus(
            array_map(fn (Employee $employee) => $employee->getEmpNumber(), $employees),
            Leave::LEAVE_STATUS_LEAVE_REJECTED,
            $fromDate,
            $toDate
        );

        $rows = [];
        $summary = [
            'employeesCount' => 0,
            'allocatedTotal' => 0.0,
            'pendingTotal' => 0.0,
            'approvedTotal' => 0.0,
            'takenTotal' => 0.0,
            'notApprovedTotal' => 0.0,
            'balanceTotal' => 0.0,
            'lopTotal' => 0.0,
        ];

        foreach ($employees as $employee) {
            $empNum = $employee->getEmpNumber();
            $managers = [];
            foreach ($employee->getSupervisors() as $sup) {
                $supName = trim($sup->getFirstName() . ' ' . $sup->getLastName());
                if ($supName !== '') {
                    $managers[] = $supName;
                }
            }
            $locationNames = [];
            foreach ($employee->getLocations() as $loc) {
                $locationNames[] = $loc->getName();
            }

            $allocated = 0.0;
            $pending = 0.0;
            $approved = 0.0;
            $taken = 0.0;
            $balance = 0.0;
            $notApproved = 0.0;
            $lopDays = 0.0;
            $byType = [];

            foreach ($filteredLeaveTypes as $lt) {
                $b = $this->getLeaveEntitlementService()->getLeaveBalance(
                    $empNum,
                    $lt->getId(),
                    $fromDate,
                    $toDate
                );
                $isLop = $lt->isLop();
                $ltAlloc = round($b->getEntitled(), 2);
                $ltPend = round($b->getPending(), 2);
                $ltSched = round($b->getScheduled(), 2);
                $ltTaken = round($b->getTaken(), 2);
                $ltRejected = round($rejectedLeaveDays[$empNum][$lt->getId()] ?? 0.0, 2);
                // LOP, Maternity, Paternity, etc. can be taken without an entitlement, hence there is no balance
                $noEntitlementLimit = $isLop || ($lt->isAllowedWithoutEntitlement() && $ltAlloc == 0.0);
                $ltBal = $noEntitlementLimit ? 0.0 : round($b->getBalance(), 2);

                $byType[] = [
                    'leaveTypeId' => $lt->getId(),
                    'leaveTypeName' => $lt->getName(),
                    'isLop' => $isLop,
                    'noEntitlementLimit' => $noEntitlementLimit,
                    'allocated' => $ltAlloc,
                    'pending' => $ltPend,
                    'approved' => $ltSched,
                    'taken' => $ltTaken,
                    'notApproved' => $ltRejected,
                    'used' => round($ltPend + $ltSched + $ltTaken, 2),
                    'balance' => $ltBal,
                ];

                if ($isLop) {
                    $lopDays = round($lopDays + $ltPend + $ltSched + $ltTaken, 2);
                } else {
                    $allocated = round($allocated + $ltAlloc, 2);
                    $balance = round($balance + $ltBal, 2);
                    // Leave taken beyond the entitlement is loss of pay
                    $lopDays = round($lopDays + max(0.0, -$ltBal), 2);
                }
                $pending = round($pending + $ltPend, 2);
                $approved = round($approved + $ltSched, 2);
                $taken = round($taken + $ltTaken, 2);
                $notApproved = round($notApproved + $ltRejected, 2);
            }

            $fullName = trim(
                preg_replace(
                    '/\s+/',
                    ' ',
                    $employee->getFirstName() . ' ' . $employee->getMiddleName() . ' ' . $employee->getLastName()
                )
            );

            $rows[] = [
                'empNumber' => $empNum,
                'employeeId' => $employee->getEmployeeId() ?? '',
                'name' => $fullName,
                'jobTitle' => $employee->getJobTitle() ? $employee->getJobTitle()->getJobTitleName() : '',
                'employmentStatus' => $employee->getEmpStatus() ? $employee->getEmpStatus()->getName() : '',
                'isPastEmployee' => !is_null($employee->getEmployeeTerminationRecord()),
                'location' => implode(', ', $locationNames),
                'reportingManagers' => implode(', ', $managers),
                'allocated' => $allocated,
                'pending' => $pending,
                'approved' => $approved,
                'taken' => $taken,
                'notApproved' => $notApproved,
                'totalLeaves' => round($pending + $approved + $taken + $notApproved, 2),
                'balance' => $balance,
                'lopDays' => $lopDays,
                'byType' => $byType,
            ];

            $summary['employeesCount']++;
            $summary['allocatedTotal'] = round($summary['allocatedTotal'] + $allocated, 2);
            $summary['pendingTotal'] = round($summary['pendingTotal'] + $pending, 2);
            $summary['approvedTotal'] = round($summary['approvedTotal'] + $approved, 2);
            $summary['takenTotal'] = round($summary['takenTotal'] + $taken, 2);
            $summary['notApprovedTotal'] = round($summary['notApprovedTotal'] + $notApproved, 2);
            $summary['balanceTotal'] = round($summary['balanceTotal'] + $balance, 2);
            $summary['lopTotal'] = round($summary['lopTotal'] + $lopDays, 2);
        }

        return new EndpointCollectionResult(
            ArrayModel::class,
            $rows,
            new ParameterBag([
                CommonParams::PARAMETER_TOTAL => count($rows),
                'summary' => $summary,
                'leaveTypes' => $leaveTypesMeta,
            ])
        );
    }

    public function getValidationRuleForGetAll(): ParamRuleCollection
    {
        return new ParamRuleCollection(
            $this->getValidationDecorator()->notRequiredParamRule(
                new ParamRule('fromDate', new Rule(Rules::API_DATE))
            ),
            $this->getValidationDecorator()->notRequiredParamRule(
                new ParamRule('toDate', new Rule(Rules::API_DATE))
            ),
            $this->getValidationDecorator()->notRequiredParamRule(
                new ParamRule('leaveTypeId', new Rule(Rules::POSITIVE))
            ),
            $this->getValidationDecorator()->notRequiredParamRule(
                new ParamRule('locationId', new Rule(Rules::POSITIVE))
            ),
            $this->getValidationDecorator()->notRequiredParamRule(
                new ParamRule('jobTitleId', new Rule(Rules::POSITIVE))
            ),
            $this->getValidationDecorator()->notRequiredParamRule(
                new ParamRule('empNumber', new Rule(Rules::POSITIVE))
            ),
            $this->getValidationDecorator()->notRequiredParamRule(
                new ParamRule(
                    'includeEmployees',
                    new Rule(Rules::IN, [[
                        EmployeeSearchFilterParams::INCLUDE_EMPLOYEES_ONLY_CURRENT,
                        EmployeeSearchFilterParams::INCLUDE_EMPLOYEES_CURRENT_AND_PAST,
                    ]])
                )
            ),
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
