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

namespace OrangeHRM\Dashboard\Api;

use DateInterval;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use OpenApi\Annotations as OA;
use OrangeHRM\Core\Api\CommonParams;
use OrangeHRM\Core\Api\V2\Endpoint;
use OrangeHRM\Core\Api\V2\EndpointResourceResult;
use OrangeHRM\Core\Api\V2\EndpointResult;
use OrangeHRM\Core\Api\V2\Model\ArrayModel;
use OrangeHRM\Core\Api\V2\RequestParams;
use OrangeHRM\Core\Api\V2\ResourceEndpoint;
use OrangeHRM\Core\Api\V2\Validator\ParamRule;
use OrangeHRM\Core\Api\V2\Validator\ParamRuleCollection;
use OrangeHRM\Core\Api\V2\Validator\Rule;
use OrangeHRM\Core\Api\V2\Validator\Rules;
use OrangeHRM\Core\Traits\ORM\EntityManagerHelperTrait;
use OrangeHRM\Core\Traits\Service\DateTimeHelperTrait;
use OrangeHRM\Entity\AttendanceRecord;
use OrangeHRM\Entity\CompanyDocument;
use OrangeHRM\Entity\DocumentApproval;
use OrangeHRM\Entity\Employee;
use OrangeHRM\Entity\Holiday;
use OrangeHRM\Entity\Leave;
use OrangeHRM\Entity\User;
use OrangeHRM\Entity\WorkWeek;

class AdminAttendanceMonitorAPI extends Endpoint implements ResourceEndpoint
{
    use EntityManagerHelperTrait;
    use DateTimeHelperTrait;

    public const PARAMETER_CURRENT_DATE = 'currentDate';
    public const PARAMETER_TIMEZONE_OFFSET = 'timezoneOffset';

    /**
     * @OA\Get(
     *     path="/api/v2/dashboard/admin/attendance-monitor",
     *     tags={"Dashboard/Admin"},
     *     summary="Get Admin Live Attendance Monitor and Missing Punch Alerts",
     *     operationId="get-admin-attendance-monitor",
     *     @OA\Response(response="200", description="Success")
     * )
     */
    public function getOne(): EndpointResult
    {
        $utcTz = new DateTimeZone('UTC');
        $nowUtc = new DateTimeImmutable('now', $utcTz);

        $offsetHours = $this->getRequestParams()->getFloat(
            RequestParams::PARAM_TYPE_QUERY,
            self::PARAMETER_TIMEZONE_OFFSET,
            5.5
        );
        $offsetMinutes = (int)round($offsetHours * 60);
        $sign = $offsetMinutes >= 0 ? '+' : '-';
        $absMinutes = abs($offsetMinutes);
        $tzString = sprintf('%s%02d:%02d', $sign, intdiv($absMinutes, 60), $absMinutes % 60);
        $userTz = new DateTimeZone($tzString);

        $defaultDate = $nowUtc->setTimezone($userTz)->format('Y-m-d');
        $currentDate = $this->getRequestParams()->getString(
            RequestParams::PARAM_TYPE_QUERY,
            self::PARAMETER_CURRENT_DATE,
            $defaultDate
        );

        $startLocal = new DateTimeImmutable($currentDate . ' 00:00:00', $userTz);
        $endLocal = $startLocal->add(new DateInterval('P1D'));
        $startUtc = $startLocal->setTimezone($utcTz);
        $endUtc = $endLocal->setTimezone($utcTz);

        // 1. Check Holiday & WorkWeek for $currentDate
        $holidayName = $this->getHolidayNameForDate($currentDate);
        $isHoliday = $holidayName !== null;
        $isWeekend = $this->isWeekendDate($startLocal);
        $isWorkingDay = !$isHoliday && !$isWeekend;

        $dayContext = 'Working Day';
        if ($isHoliday) {
            $dayContext = 'Holiday: ' . $holidayName;
        } elseif ($isWeekend) {
            $dayContext = 'Weekend';
        }

        // 2. Active employees
        $employees = $this->getActiveEmployees();
        $empCount = count($employees);

        // 3. Employees on approved/taken leave today
        $onLeaveEmpNumbers = $this->getOnLeaveEmployeeNumbers($currentDate);

        // 4. Today's attendance records + any currently open PUNCHED IN records
        $recordsByEmp = $this->getTodayAndOpenAttendanceRecords($startUtc, $endUtc);

        $punchedInEmployees = [];
        $punchedOutEmployees = [];
        $notPunchedEmployees = [];
        $workingDayMissingCount = 0;

        foreach ($employees as $employee) {
            $empNumber = $employee->getEmpNumber();
            $fullName = implode(' ', array_filter([
                $employee->getFirstName(),
                $employee->getMiddleName(),
                $employee->getLastName(),
            ], static fn (?string $s): bool => $s !== null && trim($s) !== ''));
            $employeeId = $employee->getEmployeeId() ?? '';
            $onLeave = isset($onLeaveEmpNumbers[$empNumber]);
            $empRecords = $recordsByEmp[$empNumber] ?? [];

            $completedSeconds = 0;
            $activePunch = null;
            $latestOutRecord = null;
            $earliestInLocal = null;

            foreach ($empRecords as $record) {
                $inUtc = new DateTimeImmutable($record->getPunchInUtcTime()->format('Y-m-d H:i:s'), $utcTz);
                $inLocal = $inUtc->setTimezone($userTz);

                if ($record->getState() === AttendanceRecord::STATE_PUNCHED_IN) {
                    $activePunch = $record;
                    if ($earliestInLocal === null || $inLocal < $earliestInLocal) {
                        $earliestInLocal = $inLocal;
                    }
                } elseif ($record->getState() === AttendanceRecord::STATE_PUNCHED_OUT && $record->getPunchOutUtcTime() !== null) {
                    $outUtc = new DateTimeImmutable($record->getPunchOutUtcTime()->format('Y-m-d H:i:s'), $utcTz);
                    $effectiveStart = $inUtc < $startUtc ? $startUtc : $inUtc;
                    $effectiveEnd = $outUtc > $endUtc ? $endUtc : $outUtc;
                    if ($effectiveEnd > $effectiveStart) {
                        $completedSeconds += $effectiveEnd->getTimestamp() - $effectiveStart->getTimestamp();
                    }
                    if ($earliestInLocal === null || $inLocal < $earliestInLocal) {
                        $earliestInLocal = $inLocal;
                    }
                    if ($latestOutRecord === null || $outUtc > new DateTimeImmutable($latestOutRecord->getPunchOutUtcTime()->format('Y-m-d H:i:s'), $utcTz)) {
                        $latestOutRecord = $record;
                    }
                }
            }

            if ($activePunch instanceof AttendanceRecord) {
                $activeInUtc = new DateTimeImmutable($activePunch->getPunchInUtcTime()->format('Y-m-d H:i:s'), $utcTz);
                $activeSeconds = max(0, $nowUtc->getTimestamp() - $activeInUtc->getTimestamp());
                $punchedInEmployees[] = [
                    'empNumber' => $empNumber,
                    'employeeId' => $employeeId,
                    'employeeName' => $fullName,
                    'punchStatus' => 'PUNCHED_IN',
                    'punchInTime' => $activeInUtc->setTimezone($userTz)->format('h:i A'),
                    'punchInUtcIso' => $activeInUtc->format(DateTimeImmutable::ATOM),
                    'completedSecondsToday' => $completedSeconds,
                    'activeSeconds' => $activeSeconds,
                    'totalSecondsToday' => $completedSeconds + $activeSeconds,
                    'note' => $activePunch->getPunchInNote(),
                ];
            } elseif ($completedSeconds > 0 || $latestOutRecord instanceof AttendanceRecord) {
                $outLocal = $latestOutRecord && $latestOutRecord->getPunchOutUtcTime()
                    ? (new DateTimeImmutable($latestOutRecord->getPunchOutUtcTime()->format('Y-m-d H:i:s'), $utcTz))
                        ->setTimezone($userTz)
                        ->format('h:i A')
                    : null;
                $punchedOutEmployees[] = [
                    'empNumber' => $empNumber,
                    'employeeId' => $employeeId,
                    'employeeName' => $fullName,
                    'punchStatus' => 'PUNCHED_OUT',
                    'punchInTime' => $earliestInLocal ? $earliestInLocal->format('h:i A') : null,
                    'punchOutTime' => $outLocal,
                    'completedSecondsToday' => $completedSeconds,
                    'activeSeconds' => 0,
                    'totalSecondsToday' => $completedSeconds,
                ];
            } else {
                $reason = 'No Punch Today';
                $alertLevel = 'warning';
                if ($onLeave) {
                    $reason = 'On Approved Leave';
                    $alertLevel = 'info';
                } elseif ($isHoliday) {
                    $reason = 'Holiday (' . $holidayName . ')';
                    $alertLevel = 'muted';
                } elseif ($isWeekend) {
                    $reason = 'Weekend';
                    $alertLevel = 'muted';
                } else {
                    $workingDayMissingCount++;
                    $alertLevel = 'danger';
                }

                $notPunchedEmployees[] = [
                    'empNumber' => $empNumber,
                    'employeeId' => $employeeId,
                    'employeeName' => $fullName,
                    'punchStatus' => $onLeave ? 'ON_LEAVE' : 'NOT_PUNCHED',
                    'onLeave' => $onLeave,
                    'reason' => $reason,
                    'alertLevel' => $alertLevel,
                ];
            }
        }

        // 5. Pending Document Approvals summary across active documents
        $docSummary = $this->getPendingDocumentSummary($empCount);

        // 6. Pending Leave Approval requests summary
        $leaveSummary = $this->getPendingLeaveSummary();

        return new EndpointResourceResult(ArrayModel::class, [
            'currentDate' => $currentDate,
            'dayContext' => $dayContext,
            'isWorkingDay' => $isWorkingDay,
            'serverUtcIso' => $nowUtc->format(DateTimeImmutable::ATOM),
            'summary' => [
                'totalEmployees' => $empCount,
                'punchedInCount' => count($punchedInEmployees),
                'punchedOutCount' => count($punchedOutEmployees),
                'notPunchedCount' => count($notPunchedEmployees),
                'workingDayMissingCount' => $workingDayMissingCount,
            ],
            'punchedInEmployees' => $punchedInEmployees,
            'punchedOutEmployees' => $punchedOutEmployees,
            'notPunchedEmployees' => $notPunchedEmployees,
            'documentsSummary' => $docSummary,
            'leaveSummary' => $leaveSummary,
        ]);
    }

    public function getValidationRuleForGetOne(): ParamRuleCollection
    {
        $paramRules = new ParamRuleCollection(
            $this->getValidationDecorator()->notRequiredParamRule(
                new ParamRule(self::PARAMETER_CURRENT_DATE, new Rule(Rules::API_DATE))
            ),
            $this->getValidationDecorator()->notRequiredParamRule(
                new ParamRule(self::PARAMETER_TIMEZONE_OFFSET, new Rule(Rules::TIMEZONE_OFFSET))
            )
        );
        $paramRules->addExcludedParamKey(CommonParams::PARAMETER_ID);
        return $paramRules;
    }

    public function update(): EndpointResult
    {
        throw $this->getNotImplementedException();
    }

    public function getValidationRuleForUpdate(): ParamRuleCollection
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

    /**
     * @return Employee[]
     */
    private function getActiveEmployees(): array
    {
        $adminEmpNumbers = $this->getEntityManager()->createQueryBuilder()
            ->select('IDENTITY(u.employee)')
            ->from(User::class, 'u')
            ->join('u.userRole', 'ur')
            ->andWhere('ur.name = :adminRole')
            ->andWhere('u.employee IS NOT NULL')
            ->andWhere('u.deleted = :deleted')
            ->setParameter('adminRole', 'Admin')
            ->setParameter('deleted', false)
            ->getQuery()
            ->getSingleColumnResult();

        $q = $this->getEntityManager()->createQueryBuilder()
            ->select('e')
            ->from(Employee::class, 'e')
            ->andWhere('e.employeeTerminationRecord IS NULL')
            ->orderBy('e.empNumber', 'ASC');
        if (!empty($adminEmpNumbers)) {
            $q->andWhere($q->expr()->notIn('e.empNumber', ':adminEmpNumbers'))
                ->setParameter('adminEmpNumbers', array_map('intval', $adminEmpNumbers));
        }
        return $q->getQuery()->execute();
    }

    private function getHolidayNameForDate(string $ymd): ?string
    {
        $holidays = $this->getEntityManager()->getRepository(Holiday::class)->findAll();
        $monthDay = substr($ymd, 5);
        /** @var Holiday $holiday */
        foreach ($holidays as $holiday) {
            if ($holiday->getDate() === null) {
                continue;
            }
            $hDate = $holiday->getDate()->format('Y-m-d');
            if ($hDate === $ymd || ($holiday->isRecurring() && substr($hDate, 5) === $monthDay)) {
                return $holiday->getName() ?: 'Holiday';
            }
        }
        return null;
    }

    private function isWeekendDate(DateTimeImmutable $localDate): bool
    {
        $workWeeks = $this->getEntityManager()->getRepository(WorkWeek::class)->findBy(
            [],
            ['id' => 'ASC'],
            1
        );
        if (empty($workWeeks) || !$workWeeks[0] instanceof WorkWeek) {
            return false;
        }
        $ww = $workWeeks[0];
        $dow = (int)$localDate->format('N'); // 1=Mon .. 7=Sun
        $len = match ($dow) {
            1 => $ww->getMonday(),
            2 => $ww->getTuesday(),
            3 => $ww->getWednesday(),
            4 => $ww->getThursday(),
            5 => $ww->getFriday(),
            6 => $ww->getSaturday(),
            7 => $ww->getSunday(),
            default => 0,
        };
        return $len === WorkWeek::WORKWEEK_LENGTH_NON_WORKING_DAY;
    }

    /**
     * @return array<int, bool>
     */
    private function getOnLeaveEmployeeNumbers(string $ymd): array
    {
        $dateObj = new DateTimeImmutable($ymd);
        $q = $this->getEntityManager()->createQueryBuilder()
            ->select('IDENTITY(l.employee) AS empNumber')
            ->from(Leave::class, 'l')
            ->andWhere('l.date = :date')
            ->andWhere('l.status IN (:statuses)')
            ->setParameter('date', $dateObj)
            ->setParameter('statuses', [
                Leave::LEAVE_STATUS_LEAVE_APPROVED,
                Leave::LEAVE_STATUS_LEAVE_TAKEN,
            ]);

        $map = [];
        foreach ($q->getQuery()->getArrayResult() as $row) {
            $map[(int)$row['empNumber']] = true;
        }
        return $map;
    }

    /**
     * @return array<int, AttendanceRecord[]>
     */
    private function getTodayAndOpenAttendanceRecords(
        DateTimeImmutable $startUtc,
        DateTimeImmutable $endUtc
    ): array {
        $q = $this->getEntityManager()->createQueryBuilder()
            ->select('ar')
            ->from(AttendanceRecord::class, 'ar');
        $q->andWhere(
            $q->expr()->orX(
                'ar.state = :openState',
                $q->expr()->between('ar.punchInUtcTime', ':start', ':end'),
                $q->expr()->between('ar.punchOutUtcTime', ':start', ':end')
            )
        )
            ->setParameter('openState', AttendanceRecord::STATE_PUNCHED_IN)
            ->setParameter('start', $startUtc)
            ->setParameter('end', $endUtc);

        $grouped = [];
        /** @var AttendanceRecord $rec */
        foreach ($q->getQuery()->execute() as $rec) {
            $grouped[$rec->getEmployee()->getEmpNumber()][] = $rec;
        }
        return $grouped;
    }

    private function getPendingDocumentSummary(int $activeEmployeeCount): array
    {
        $docs = $this->getEntityManager()->getRepository(CompanyDocument::class)->findBy(['isActive' => true]);
        $totalDocs = count($docs);
        if ($totalDocs === 0 || $activeEmployeeCount === 0) {
            return [
                'totalDocuments' => $totalDocs,
                'documentsWithPending' => 0,
                'pendingDocuments' => [],
            ];
        }

        $adminEmpNumbers = $this->getEntityManager()->createQueryBuilder()
            ->select('IDENTITY(u.employee)')
            ->from(User::class, 'u')
            ->join('u.userRole', 'ur')
            ->andWhere('ur.name = :adminRole')
            ->andWhere('u.employee IS NOT NULL')
            ->andWhere('u.deleted = :deleted')
            ->setParameter('adminRole', 'Admin')
            ->setParameter('deleted', false)
            ->getQuery()
            ->getSingleColumnResult();

        $docIds = array_map(static fn (CompanyDocument $d) => $d->getId(), $docs);
        $q = $this->getEntityManager()->createQueryBuilder()
            ->select('IDENTITY(da.document) AS docId, COUNT(da.id) AS cnt')
            ->from(DocumentApproval::class, 'da')
            ->innerJoin('da.employee', 'e')
            ->andWhere('da.document IN (:docIds)')
            ->andWhere('da.status IN (:statuses)')
            ->andWhere('e.employeeTerminationRecord IS NULL')
            ->setParameter('docIds', $docIds)
            ->setParameter('statuses', [DocumentApproval::STATUS_ACCEPTED, DocumentApproval::STATUS_APPROVED])
            ->groupBy('da.document');

        if (!empty($adminEmpNumbers)) {
            $q->andWhere($q->expr()->notIn('e.empNumber', ':adminEmpNumbers'))
                ->setParameter('adminEmpNumbers', array_map('intval', $adminEmpNumbers));
        }

        $counts = [];
        foreach ($q->getQuery()->getArrayResult() as $row) {
            $counts[(int)$row['docId']] = (int)$row['cnt'];
        }

        $withPending = 0;
        $pendingDocuments = [];
        foreach ($docs as $doc) {
            $done = $counts[$doc->getId()] ?? 0;
            if ($done < $activeEmployeeCount) {
                $withPending++;
                $pendingDocuments[] = [
                    'id' => $doc->getId(),
                    'title' => $doc->getTitle(),
                    'pendingCount' => $activeEmployeeCount - $done,
                ];
            }
        }

        return [
            'totalDocuments' => $totalDocs,
            'documentsWithPending' => $withPending,
            'pendingDocuments' => $pendingDocuments,
        ];
    }

    private function getPendingLeaveSummary(): array
    {
        $q = $this->getEntityManager()->createQueryBuilder()
            ->select(
                'lr.id AS id',
                'e.empNumber AS empNumber',
                'e.firstName AS firstName',
                'e.middleName AS middleName',
                'e.lastName AS lastName',
                'lt.name AS leaveType',
                'MIN(l.date) AS fromDate',
                'MAX(l.date) AS toDate',
                'SUM(l.lengthDays) AS noOfDays',
                'lr.dateApplied AS dateApplied'
            )
            ->from(Leave::class, 'l')
            ->innerJoin('l.leaveRequest', 'lr')
            ->innerJoin('lr.employee', 'e')
            ->innerJoin('lr.leaveType', 'lt')
            ->andWhere('l.status = :pendingStatus')
            ->andWhere('e.employeeTerminationRecord IS NULL')
            ->andWhere('e.purgedAt IS NULL')
            ->setParameter('pendingStatus', Leave::LEAVE_STATUS_LEAVE_PENDING_APPROVAL)
            ->groupBy('lr.id, e.empNumber, e.firstName, e.middleName, e.lastName, lt.name, lr.dateApplied')
            ->orderBy('fromDate', 'ASC')
            ->addOrderBy('lr.id', 'DESC');

        $pendingLeaves = [];
        foreach ($q->getQuery()->getArrayResult() as $row) {
            $fullName = implode(' ', array_filter([
                $row['firstName'] ?? null,
                $row['middleName'] ?? null,
                $row['lastName'] ?? null,
            ], static fn (?string $s): bool => $s !== null && trim($s) !== ''));

            $fromDate = $row['fromDate'] instanceof DateTimeInterface
                ? $row['fromDate']->format('Y-m-d')
                : substr((string)$row['fromDate'], 0, 10);
            $toDate = $row['toDate'] instanceof DateTimeInterface
                ? $row['toDate']->format('Y-m-d')
                : substr((string)$row['toDate'], 0, 10);
            $dateApplied = $row['dateApplied'] instanceof DateTimeInterface
                ? $row['dateApplied']->format('Y-m-d')
                : substr((string)$row['dateApplied'], 0, 10);

            $pendingLeaves[] = [
                'id' => (int)$row['id'],
                'empNumber' => (int)$row['empNumber'],
                'employeeName' => $fullName,
                'leaveType' => (string)$row['leaveType'],
                'fromDate' => $fromDate,
                'toDate' => $toDate,
                'noOfDays' => round((float)$row['noOfDays'], 2),
                'dateApplied' => $dateApplied,
            ];
        }

        return [
            'pendingApprovalCount' => count($pendingLeaves),
            'pendingLeaves' => $pendingLeaves,
        ];
    }
}
