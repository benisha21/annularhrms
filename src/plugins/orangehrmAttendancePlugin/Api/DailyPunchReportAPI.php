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

namespace OrangeHRM\Attendance\Api;

use DateInterval;
use DateTimeImmutable;
use DateTimeZone;
use OpenApi\Annotations as OA;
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
use OrangeHRM\Core\Traits\ORM\EntityManagerHelperTrait;
use OrangeHRM\Core\Traits\UserRoleManagerTrait;
use OrangeHRM\Entity\AttendanceRecord;
use OrangeHRM\Entity\Employee;
use OrangeHRM\Entity\Holiday;
use OrangeHRM\Entity\Leave;
use OrangeHRM\Entity\User;
use OrangeHRM\Entity\WorkWeek;

class DailyPunchReportAPI extends Endpoint implements CollectionEndpoint
{
    use EntityManagerHelperTrait;
    use UserRoleManagerTrait;

    public const PARAMETER_FROM_DATE = 'fromDate';
    public const PARAMETER_TO_DATE = 'toDate';
    public const PARAMETER_EMP_NUMBER = 'empNumber';
    public const PARAMETER_STATUS = 'status';
    public const PARAMETER_TIMEZONE_OFFSET = 'timezoneOffset';

    public const ALLOWED_STATUSES = [
        'ALL',
        'PUNCHED_IN',
        'PUNCHED_OUT',
        'ON_LEAVE',
        'NOT_PUNCHED',
    ];

    /**
     * @OA\Get(
     *     path="/api/v2/attendance/daily-punch-report",
     *     tags={"Attendance/Punch Report"},
     *     summary="Get Daily Employee Punch Report",
     *     operationId="get-daily-punch-report",
     *     @OA\Response(response="200", description="Success")
     * )
     */
    public function getAll(): EndpointResult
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

        $todayYmd = $nowUtc->setTimezone($userTz)->format('Y-m-d');
        $fromDateStr = $this->getRequestParams()->getString(
            RequestParams::PARAM_TYPE_QUERY,
            self::PARAMETER_FROM_DATE,
            $todayYmd
        );
        $toDateStr = $this->getRequestParams()->getString(
            RequestParams::PARAM_TYPE_QUERY,
            self::PARAMETER_TO_DATE,
            $fromDateStr
        );

        $fromLocal = new DateTimeImmutable($fromDateStr . ' 00:00:00', $userTz);
        $toLocal = new DateTimeImmutable($toDateStr . ' 00:00:00', $userTz);
        if ($toLocal < $fromLocal) {
            [$fromLocal, $toLocal] = [$toLocal, $fromLocal];
        }

        // Cap range to 62 days to avoid overly large report payloads
        $maxEnd = $fromLocal->add(new DateInterval('P61D'));
        if ($toLocal > $maxEnd) {
            $toLocal = $maxEnd;
        }

        $empNumberFilter = $this->getRequestParams()->getIntOrNull(
            RequestParams::PARAM_TYPE_QUERY,
            self::PARAMETER_EMP_NUMBER
        );
        $statusFilter = $this->getRequestParams()->getString(
            RequestParams::PARAM_TYPE_QUERY,
            self::PARAMETER_STATUS,
            'ALL'
        );

        $employees = $this->getActiveEmployees($empNumberFilter);
        $rangeStartUtc = $fromLocal->setTimezone($utcTz);
        $rangeEndUtc = $toLocal->add(new DateInterval('P1D'))->setTimezone($utcTz);

        $attendanceRecords = $this->getAttendanceRecordsInRange($rangeStartUtc, $rangeEndUtc, $empNumberFilter);
        $leaveMap = $this->getLeaveMapInRange($fromLocal, $toLocal, $empNumberFilter);
        $holidays = $this->getEntityManager()->getRepository(Holiday::class)->findAll();
        $workWeek = $this->getFirstWorkWeek();

        // Build dates descending (newest date first)
        $dates = [];
        for ($d = $toLocal; $d >= $fromLocal; $d = $d->sub(new DateInterval('P1D'))) {
            $dates[] = $d;
        }

        $rows = [];
        $punchedInCount = 0;
        $punchedOutCount = 0;
        $onLeaveCount = 0;
        $notPunchedCount = 0;
        $totalWorkedSeconds = 0;

        foreach ($dates as $dayLocal) {
            $ymd = $dayLocal->format('Y-m-d');
            $dayStartUtc = $dayLocal->setTimezone($utcTz);
            $dayEndUtc = $dayLocal->add(new DateInterval('P1D'))->setTimezone($utcTz);

            $holidayName = $this->findHolidayName($holidays, $ymd);
            $isWeekend = $this->isWeekendDay($workWeek, $dayLocal);
            $dayContext = 'Working Day';
            if ($holidayName !== null) {
                $dayContext = 'Holiday: ' . $holidayName;
            } elseif ($isWeekend) {
                $dayContext = 'Weekend';
            }

            foreach ($employees as $employee) {
                $empNumber = $employee->getEmpNumber();
                $fullName = implode(' ', array_filter([
                    $employee->getFirstName(),
                    $employee->getMiddleName(),
                    $employee->getLastName(),
                ], static fn (?string $s): bool => $s !== null && trim($s) !== ''));

                $onLeave = isset($leaveMap[$ymd][$empNumber]);
                $empRecs = $attendanceRecords[$empNumber] ?? [];

                $daySeconds = 0;
                $punchCount = 0;
                $isLive = false;
                $earliestInLocal = null;
                $latestOutLocal = null;
                $notes = [];

                foreach ($empRecs as $rec) {
                    $inUtc = new DateTimeImmutable($rec->getPunchInUtcTime()->format('Y-m-d H:i:s'), $utcTz);
                    if ($rec->getState() === AttendanceRecord::STATE_PUNCHED_IN) {
                        $recLocalYmd = $inUtc->setTimezone($userTz)->format('Y-m-d');
                        if ($recLocalYmd === $ymd || ($inUtc < $dayEndUtc && $ymd === $todayYmd)) {
                            $punchCount++;
                            $isLive = true;
                            $inLocal = $inUtc->setTimezone($userTz);
                            if ($earliestInLocal === null || $inLocal < $earliestInLocal) {
                                $earliestInLocal = $inLocal;
                            }
                            $effectiveStart = $inUtc < $dayStartUtc ? $dayStartUtc : $inUtc;
                            $effectiveEnd = $nowUtc > $dayEndUtc ? $dayEndUtc : $nowUtc;
                            if ($effectiveEnd > $effectiveStart) {
                                $daySeconds += $effectiveEnd->getTimestamp() - $effectiveStart->getTimestamp();
                            }
                            if ($rec->getPunchInNote()) {
                                $notes[] = $rec->getPunchInNote();
                            }
                        }
                    } elseif ($rec->getState() === AttendanceRecord::STATE_PUNCHED_OUT && $rec->getPunchOutUtcTime() !== null) {
                        $outUtc = new DateTimeImmutable($rec->getPunchOutUtcTime()->format('Y-m-d H:i:s'), $utcTz);
                        if ($outUtc <= $dayStartUtc || $inUtc >= $dayEndUtc) {
                            continue;
                        }
                        $punchCount++;
                        $inLocal = $inUtc->setTimezone($userTz);
                        $outLocal = $outUtc->setTimezone($userTz);
                        if ($earliestInLocal === null || $inLocal < $earliestInLocal) {
                            $earliestInLocal = $inLocal;
                        }
                        if ($latestOutLocal === null || $outLocal > $latestOutLocal) {
                            $latestOutLocal = $outLocal;
                        }
                        $effectiveStart = $inUtc < $dayStartUtc ? $dayStartUtc : $inUtc;
                        $effectiveEnd = $outUtc > $dayEndUtc ? $dayEndUtc : $outUtc;
                        if ($effectiveEnd > $effectiveStart) {
                            $daySeconds += $effectiveEnd->getTimestamp() - $effectiveStart->getTimestamp();
                        }
                        if ($rec->getPunchInNote()) {
                            $notes[] = $rec->getPunchInNote();
                        }
                        if ($rec->getPunchOutNote()) {
                            $notes[] = $rec->getPunchOutNote();
                        }
                    }
                }

                if ($isLive) {
                    $punchStatus = 'PUNCHED_IN';
                    $statusLabel = 'Punched In (Live)';
                } elseif ($punchCount > 0) {
                    $punchStatus = 'PUNCHED_OUT';
                    $statusLabel = 'Punched Out';
                } elseif ($onLeave) {
                    $punchStatus = 'ON_LEAVE';
                    $statusLabel = 'On Approved Leave';
                } else {
                    $punchStatus = 'NOT_PUNCHED';
                    $statusLabel = $holidayName !== null
                        ? 'Holiday'
                        : ($isWeekend ? 'Weekend' : 'No Punch');
                }

                if ($statusFilter !== 'ALL' && $punchStatus !== $statusFilter) {
                    continue;
                }

                if ($punchStatus === 'PUNCHED_IN') {
                    $punchedInCount++;
                } elseif ($punchStatus === 'PUNCHED_OUT') {
                    $punchedOutCount++;
                } elseif ($punchStatus === 'ON_LEAVE') {
                    $onLeaveCount++;
                } else {
                    $notPunchedCount++;
                }

                $totalWorkedSeconds += $daySeconds;

                $rows[] = [
                    'date' => $ymd,
                    'dayName' => $dayLocal->format('D'),
                    'dayContext' => $dayContext,
                    'empNumber' => $empNumber,
                    'employeeId' => $employee->getEmployeeId() ?? '',
                    'employeeName' => $fullName,
                    'jobTitle' => $employee->getJobTitle() ? $employee->getJobTitle()->getJobTitleName() : '',
                    'subUnit' => $employee->getSubDivision() ? $employee->getSubDivision()->getName() : '',
                    'punchStatus' => $punchStatus,
                    'statusLabel' => $statusLabel,
                    'punchInTime' => $earliestInLocal ? $earliestInLocal->format('h:i A') : '-',
                    'punchOutTime' => $isLive
                        ? 'Working Now'
                        : ($latestOutLocal ? $latestOutLocal->format('h:i A') : '-'),
                    'punchCount' => $punchCount,
                    'workedSeconds' => $daySeconds,
                    'isLive' => $isLive,
                    'note' => !empty($notes) ? implode('; ', array_unique($notes)) : '-',
                ];
            }
        }

        return new EndpointCollectionResult(
            ArrayModel::class,
            $rows,
            new ParameterBag([
                CommonParams::PARAMETER_TOTAL => count($rows),
                'summary' => [
                    'fromDate' => $fromLocal->format('Y-m-d'),
                    'toDate' => $toLocal->format('Y-m-d'),
                    'totalRows' => count($rows),
                    'punchedInCount' => $punchedInCount,
                    'punchedOutCount' => $punchedOutCount,
                    'onLeaveCount' => $onLeaveCount,
                    'notPunchedCount' => $notPunchedCount,
                    'totalWorkedSeconds' => $totalWorkedSeconds,
                ],
            ])
        );
    }

    public function getValidationRuleForGetAll(): ParamRuleCollection
    {
        return new ParamRuleCollection(
            $this->getValidationDecorator()->notRequiredParamRule(
                new ParamRule(self::PARAMETER_FROM_DATE, new Rule(Rules::API_DATE))
            ),
            $this->getValidationDecorator()->notRequiredParamRule(
                new ParamRule(self::PARAMETER_TO_DATE, new Rule(Rules::API_DATE))
            ),
            $this->getValidationDecorator()->notRequiredParamRule(
                new ParamRule(
                    self::PARAMETER_EMP_NUMBER,
                    new Rule(Rules::POSITIVE),
                    new Rule(Rules::IN_ACCESSIBLE_EMP_NUMBERS)
                )
            ),
            $this->getValidationDecorator()->notRequiredParamRule(
                new ParamRule(self::PARAMETER_STATUS, new Rule(Rules::IN, [self::ALLOWED_STATUSES]))
            ),
            $this->getValidationDecorator()->notRequiredParamRule(
                new ParamRule(self::PARAMETER_TIMEZONE_OFFSET, new Rule(Rules::TIMEZONE_OFFSET))
            ),
            ...$this->getSortingAndPaginationParamsRules()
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

    /**
     * @return Employee[]
     */
    private function getActiveEmployees(?int $empNumber): array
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

        $accessibleEmpNumbers = $this->getUserRoleManager()->getAccessibleEntityIds(Employee::class);

        $q = $this->getEntityManager()->createQueryBuilder()
            ->select('e')
            ->from(Employee::class, 'e')
            ->leftJoin('e.jobTitle', 'jt')
            ->leftJoin('e.subDivision', 'sd')
            ->andWhere('e.employeeTerminationRecord IS NULL')
            ->orderBy('e.empNumber', 'ASC');

        if ($empNumber !== null) {
            $q->andWhere('e.empNumber = :empNumber')
                ->setParameter('empNumber', $empNumber);
        } else {
            if (empty($accessibleEmpNumbers)) {
                return [];
            }
            $q->andWhere($q->expr()->in('e.empNumber', ':accessibleEmpNumbers'))
                ->setParameter('accessibleEmpNumbers', array_map('intval', $accessibleEmpNumbers));
            if (!empty($adminEmpNumbers)) {
                $q->andWhere($q->expr()->notIn('e.empNumber', ':adminEmpNumbers'))
                    ->setParameter('adminEmpNumbers', array_map('intval', $adminEmpNumbers));
            }
        }

        return $q->getQuery()->execute();
    }

    /**
     * @return array<int, AttendanceRecord[]>
     */
    private function getAttendanceRecordsInRange(
        DateTimeImmutable $startUtc,
        DateTimeImmutable $endUtc,
        ?int $empNumber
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

        if ($empNumber !== null) {
            $q->andWhere('ar.employee = :empNumber')
                ->setParameter('empNumber', $empNumber);
        }

        $grouped = [];
        /** @var AttendanceRecord $rec */
        foreach ($q->getQuery()->execute() as $rec) {
            $grouped[$rec->getEmployee()->getEmpNumber()][] = $rec;
        }
        return $grouped;
    }

    /**
     * @return array<string, array<int, bool>>
     */
    private function getLeaveMapInRange(
        DateTimeImmutable $fromLocal,
        DateTimeImmutable $toLocal,
        ?int $empNumber
    ): array {
        $q = $this->getEntityManager()->createQueryBuilder()
            ->select('l.date AS leaveDate, IDENTITY(l.employee) AS empNumber')
            ->from(Leave::class, 'l')
            ->andWhere('l.date >= :fromDate')
            ->andWhere('l.date <= :toDate')
            ->andWhere('l.status IN (:statuses)')
            ->setParameter('fromDate', new DateTimeImmutable($fromLocal->format('Y-m-d')))
            ->setParameter('toDate', new DateTimeImmutable($toLocal->format('Y-m-d')))
            ->setParameter('statuses', [
                Leave::LEAVE_STATUS_LEAVE_APPROVED,
                Leave::LEAVE_STATUS_LEAVE_TAKEN,
            ]);

        if ($empNumber !== null) {
            $q->andWhere('l.employee = :empNumber')
                ->setParameter('empNumber', $empNumber);
        }

        $map = [];
        foreach ($q->getQuery()->getArrayResult() as $row) {
            $d = $row['leaveDate'] instanceof \DateTimeInterface
                ? $row['leaveDate']->format('Y-m-d')
                : (string)$row['leaveDate'];
            $map[$d][(int)$row['empNumber']] = true;
        }
        return $map;
    }

    /**
     * @param Holiday[] $holidays
     */
    private function findHolidayName(array $holidays, string $ymd): ?string
    {
        $monthDay = substr($ymd, 5);
        foreach ($holidays as $holiday) {
            $hDate = $holiday->getDate()->format('Y-m-d');
            if ($hDate === $ymd || ($holiday->isRecurring() && substr($hDate, 5) === $monthDay)) {
                return $holiday->getName() ?: 'Holiday';
            }
        }
        return null;
    }

    private function getFirstWorkWeek(): ?WorkWeek
    {
        $list = $this->getEntityManager()->getRepository(WorkWeek::class)->findBy([], ['id' => 'ASC'], 1);
        return !empty($list) && $list[0] instanceof WorkWeek ? $list[0] : null;
    }

    private function isWeekendDay(?WorkWeek $ww, DateTimeImmutable $dayLocal): bool
    {
        if (!$ww instanceof WorkWeek) {
            return false;
        }
        $dow = (int)$dayLocal->format('N');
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
}
