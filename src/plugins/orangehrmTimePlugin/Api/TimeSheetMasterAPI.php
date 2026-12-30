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

namespace OrangeHRM\Time\Api;

use DateTimeImmutable;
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
use OrangeHRM\Core\Traits\Auth\AuthUserTrait;
use OrangeHRM\Core\Traits\ORM\EntityManagerHelperTrait;
use OrangeHRM\Core\Traits\UserRoleManagerTrait;
use OrangeHRM\Entity\Employee;
use OrangeHRM\Entity\WorkflowStateMachine;
use OrangeHRM\Pim\Dto\EmployeeSearchFilterParams;
use OrangeHRM\Pim\Traits\Service\EmployeeServiceTrait;
use OrangeHRM\Time\Traits\Service\TimesheetServiceTrait;

class TimeSheetMasterAPI extends Endpoint implements CollectionEndpoint
{
    use EntityManagerHelperTrait;
    use UserRoleManagerTrait;
    use EmployeeServiceTrait;
    use TimesheetServiceTrait;
    use AuthUserTrait;

    /**
     * @OA\Get(
     *     path="/api/v2/time/master-list",
     *     tags={"Time/Employee Timesheet"},
     *     summary="Get Unified Time Sheet & Attendance Master List for All Employees",
     *     operationId="get-time-sheet-master-list",
     *     @OA\Response(response="200", description="Success")
     * )
     */
    public function getAll(): EndpointResult
    {
        $today = new DateTimeImmutable('today');
        $defaultFrom = $today->modify('monday this week')->format('Y-m-d');
        $defaultTo = $today->modify('sunday this week')->format('Y-m-d');

        $fromDateObj = $this->getRequestParams()->getDateTimeOrNull(RequestParams::PARAM_TYPE_QUERY, 'fromDate');
        $toDateObj = $this->getRequestParams()->getDateTimeOrNull(RequestParams::PARAM_TYPE_QUERY, 'toDate');
        $fromDate = $fromDateObj ? $fromDateObj->format('Y-m-d') : $defaultFrom;
        $toDate = $toDateObj ? $toDateObj->format('Y-m-d') : $defaultTo;
        if ($fromDate > $toDate) {
            [$fromDate, $toDate] = [$toDate, $fromDate];
        }

        $empNumberFilter = $this->getRequestParams()->getIntOrNull(RequestParams::PARAM_TYPE_QUERY, 'empNumber');
        $stateFilter = $this->getRequestParams()->getStringOrNull(RequestParams::PARAM_TYPE_QUERY, 'state');

        $accessibleEmpNumbers = $this->getUserRoleManager()->getAccessibleEntityIds(Employee::class);
        if ($empNumberFilter !== null) {
            $accessibleEmpNumbers = in_array($empNumberFilter, $accessibleEmpNumbers, true)
                ? [$empNumberFilter]
                : [];
        }

        $empSearch = new EmployeeSearchFilterParams();
        $empSearch->setLimit(0);
        $empSearch->setIncludeEmployees(EmployeeSearchFilterParams::INCLUDE_EMPLOYEES_ONLY_CURRENT);
        $empSearch->setEmployeeNumbers($accessibleEmpNumbers);

        $employees = empty($accessibleEmpNumbers)
            ? []
            : $this->getEmployeeService()->getEmployeeDao()->getEmployeeList($empSearch);

        $empIds = array_map(fn ($e) => $e->getEmpNumber(), $employees);

        $timesheetByEmp = [];
        $itemSecondsByTimesheet = [];
        $attendanceByEmp = [];

        if (!empty($empIds)) {
            $conn = $this->getEntityManager()->getConnection();
            $tsRows = $conn->fetchAllAssociative(
                'SELECT timesheet_id, employee_id, state, start_date, end_date
                 FROM ohrm_timesheet
                 WHERE employee_id IN (?)
                   AND start_date <= ?
                   AND end_date >= ?
                 ORDER BY start_date DESC, timesheet_id DESC',
                [$empIds, $toDate, $fromDate],
                [\Doctrine\DBAL\Connection::PARAM_INT_ARRAY, \PDO::PARAM_STR, \PDO::PARAM_STR]
            );
            $tsIds = [];
            foreach ($tsRows as $tsRow) {
                $eid = (int)$tsRow['employee_id'];
                if (!isset($timesheetByEmp[$eid])) {
                    $timesheetByEmp[$eid] = $tsRow;
                    $tsIds[] = (int)$tsRow['timesheet_id'];
                }
            }

            if (!empty($tsIds)) {
                $durRows = $conn->fetchAllAssociative(
                    'SELECT timesheet_id, COALESCE(SUM(duration), 0) AS total_seconds
                     FROM ohrm_timesheet_item
                     WHERE timesheet_id IN (?)
                     GROUP BY timesheet_id',
                    [$tsIds],
                    [\Doctrine\DBAL\Connection::PARAM_INT_ARRAY]
                );
                foreach ($durRows as $dr) {
                    $itemSecondsByTimesheet[(int)$dr['timesheet_id']] = (int)$dr['total_seconds'];
                }
            }

            $attRows = $conn->fetchAllAssociative(
                'SELECT employee_id,
                        COUNT(*) AS punch_count,
                        COALESCE(SUM(CASE WHEN punch_out_utc_time IS NOT NULL AND punch_in_utc_time IS NOT NULL
                                          THEN TIMESTAMPDIFF(SECOND, punch_in_utc_time, punch_out_utc_time)
                                          ELSE 0 END), 0) AS att_seconds,
                        MAX(CASE WHEN state = "PUNCHED IN" THEN 1 ELSE 0 END) AS is_punched_in
                 FROM ohrm_attendance_record
                 WHERE employee_id IN (?)
                   AND punch_in_user_time >= ?
                   AND punch_in_user_time <= ?
                 GROUP BY employee_id',
                [$empIds, $fromDate . ' 00:00:00', $toDate . ' 23:59:59'],
                [\Doctrine\DBAL\Connection::PARAM_INT_ARRAY, \PDO::PARAM_STR, \PDO::PARAM_STR]
            );
            foreach ($attRows as $ar) {
                $attendanceByEmp[(int)$ar['employee_id']] = $ar;
            }
        }

        $authEmpNumber = $this->getAuthUser()->getEmpNumber();
        $rows = [];
        $summary = [
            'totalEmployees' => 0,
            'submitted' => 0,
            'approved' => 0,
            'rejected' => 0,
            'notSubmitted' => 0,
            'notCreated' => 0,
            'totalTimesheetSeconds' => 0,
            'totalAttendanceSeconds' => 0,
        ];

        foreach ($employees as $employee) {
            $eid = $employee->getEmpNumber();
            $ts = $timesheetByEmp[$eid] ?? null;
            $tsId = $ts ? (int)$ts['timesheet_id'] : null;
            $state = $ts ? (string)$ts['state'] : 'NOT CREATED';
            $tsSeconds = $tsId ? ($itemSecondsByTimesheet[$tsId] ?? 0) : 0;

            $att = $attendanceByEmp[$eid] ?? null;
            $attSeconds = $att ? (int)$att['att_seconds'] : 0;
            $punchCount = $att ? (int)$att['punch_count'] : 0;
            $isPunchedIn = $att ? ((int)$att['is_punched_in'] === 1) : false;

            $canApprove = false;
            $canReject = false;
            if ($ts && $state === 'SUBMITTED' && $eid !== $authEmpNumber) {
                $canApprove = $this->getUserRoleManager()->isActionAllowed(
                    WorkflowStateMachine::FLOW_TIME_TIMESHEET,
                    'SUBMITTED',
                    WorkflowStateMachine::TIMESHEET_ACTION_APPROVE,
                    [Employee::class => $eid]
                );
                $canReject = $this->getUserRoleManager()->isActionAllowed(
                    WorkflowStateMachine::FLOW_TIME_TIMESHEET,
                    'SUBMITTED',
                    WorkflowStateMachine::TIMESHEET_ACTION_REJECT,
                    [Employee::class => $eid]
                );
            }

            $summary['totalEmployees']++;
            if ($state === 'SUBMITTED') {
                $summary['submitted']++;
            } elseif ($state === 'APPROVED') {
                $summary['approved']++;
            } elseif ($state === 'REJECTED') {
                $summary['rejected']++;
            } elseif ($state === 'NOT SUBMITTED') {
                $summary['notSubmitted']++;
            } else {
                $summary['notCreated']++;
            }
            $summary['totalTimesheetSeconds'] += $tsSeconds;
            $summary['totalAttendanceSeconds'] += $attSeconds;

            if ($stateFilter !== null && $stateFilter !== '' && $stateFilter !== 'ALL' && $state !== $stateFilter) {
                continue;
            }

            $fullName = trim(
                preg_replace(
                    '/\s+/',
                    ' ',
                    $employee->getFirstName() . ' ' . $employee->getMiddleName() . ' ' . $employee->getLastName()
                )
            );
            $userAccount = $employee->getPrimaryUserInfo();

            $rows[] = [
                'empNumber' => $eid,
                'employeeId' => $employee->getEmployeeId() ?? '',
                'name' => $fullName,
                'jobTitle' => $employee->getJobTitle() ? $employee->getJobTitle()->getJobTitleName() : '',
                'userRole' => $userAccount['userRole']['displayName'] ?? '',
                'timesheetId' => $tsId,
                'startDate' => $ts ? $ts['start_date'] : $fromDate,
                'endDate' => $ts ? $ts['end_date'] : $toDate,
                'state' => $state,
                'timesheetSeconds' => $tsSeconds,
                'timesheetHours' => $this->formatSeconds($tsSeconds),
                'attendanceSeconds' => $attSeconds,
                'attendanceHours' => $this->formatSeconds($attSeconds),
                'punchCount' => $punchCount,
                'isPunchedIn' => $isPunchedIn,
                'canApprove' => $canApprove,
                'canReject' => $canReject,
            ];
        }

        return new EndpointCollectionResult(
            ArrayModel::class,
            $rows,
            new ParameterBag([
                CommonParams::PARAMETER_TOTAL => count($rows),
                'fromDate' => $fromDate,
                'toDate' => $toDate,
                'summary' => [
                    'totalEmployees' => $summary['totalEmployees'],
                    'submitted' => $summary['submitted'],
                    'approved' => $summary['approved'],
                    'rejected' => $summary['rejected'],
                    'notSubmitted' => $summary['notSubmitted'],
                    'notCreated' => $summary['notCreated'],
                    'totalTimesheetHours' => $this->formatSeconds($summary['totalTimesheetSeconds']),
                    'totalAttendanceHours' => $this->formatSeconds($summary['totalAttendanceSeconds']),
                ],
            ])
        );
    }

    private function formatSeconds(int $seconds): string
    {
        $hrs = intdiv(max(0, $seconds), 3600);
        $mins = intdiv(max(0, $seconds) % 3600, 60);
        return sprintf('%02d:%02d', $hrs, $mins);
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
                new ParamRule('empNumber', new Rule(Rules::POSITIVE))
            ),
            $this->getValidationDecorator()->notRequiredParamRule(
                new ParamRule(
                    'state',
                    new Rule(Rules::IN, [['ALL', 'NOT CREATED', 'NOT SUBMITTED', 'SUBMITTED', 'APPROVED', 'REJECTED']])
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
