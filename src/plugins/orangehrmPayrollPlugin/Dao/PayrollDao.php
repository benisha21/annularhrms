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

namespace OrangeHRM\Payroll\Dao;

use OrangeHRM\Core\Dao\BaseDao;
use OrangeHRM\Entity\Employee;
use OrangeHRM\Entity\EmployeeSalary;
use OrangeHRM\Entity\PayrollComponent;
use OrangeHRM\Entity\PayrollRun;
use OrangeHRM\Entity\Payslip;
use OrangeHRM\ORM\Paginator;
use OrangeHRM\Payroll\Dto\PayrollComponentSearchFilterParams;
use OrangeHRM\Payroll\Dto\PayrollRunSearchFilterParams;
use OrangeHRM\Payroll\Dto\PayslipSearchFilterParams;

class PayrollDao extends BaseDao
{
    public function savePayrollComponent(PayrollComponent $component): PayrollComponent
    {
        $this->persist($component);
        return $component;
    }

    public function isPayrollComponentNameTaken(string $name, ?int $exceptId = null): bool
    {
        $q = $this->createQueryBuilder(PayrollComponent::class, 'component');
        $q->select('COUNT(component.id)')
            ->andWhere('component.name = :name')
            ->setParameter('name', $name);
        if ($exceptId !== null) {
            $q->andWhere('component.id != :exceptId')
                ->setParameter('exceptId', $exceptId);
        }
        return (int)$q->getQuery()->getSingleScalarResult() > 0;
    }

    public function getPayrollComponentById(int $id): ?PayrollComponent
    {
        return $this->getRepository(PayrollComponent::class)->find($id);
    }

    /**
     * @return PayrollComponent[]
     */
    public function getActivePayrollComponents(): array
    {
        return $this->getRepository(PayrollComponent::class)->findBy(['isActive' => true], ['id' => 'ASC']);
    }

    /**
     * @param PayrollComponentSearchFilterParams $filterParams
     * @return PayrollComponent[]
     */
    public function getPayrollComponentList(PayrollComponentSearchFilterParams $filterParams): array
    {
        return $this->getPayrollComponentPaginator($filterParams)->getQuery()->execute();
    }

    public function getPayrollComponentCount(PayrollComponentSearchFilterParams $filterParams): int
    {
        return $this->getPayrollComponentPaginator($filterParams)->count();
    }

    protected function getPayrollComponentPaginator(PayrollComponentSearchFilterParams $filterParams): Paginator
    {
        $q = $this->createQueryBuilder(PayrollComponent::class, 'component');
        $this->setSortingAndPaginationParams($q, $filterParams);

        if (!is_null($filterParams->getName())) {
            $q->andWhere($q->expr()->like('component.name', ':name'))
                ->setParameter('name', '%' . $filterParams->getName() . '%');
        }
        if (!is_null($filterParams->getType())) {
            $q->andWhere('component.type = :type')
                ->setParameter('type', $filterParams->getType());
        }
        if (!is_null($filterParams->getIsActive())) {
            $q->andWhere('component.isActive = :isActive')
                ->setParameter('isActive', $filterParams->getIsActive());
        }

        return $this->getPaginator($q);
    }

    /**
     * @param int[] $ids
     */
    public function deletePayrollComponents(array $ids): int
    {
        $q = $this->createQueryBuilder(PayrollComponent::class, 'component');
        $q->delete()->where($q->expr()->in('component.id', ':ids'))->setParameter('ids', $ids);
        return $q->getQuery()->execute();
    }

    public function savePayrollRun(PayrollRun $run): PayrollRun
    {
        $this->persist($run);
        return $run;
    }

    public function getPayrollRunById(int $id): ?PayrollRun
    {
        return $this->getRepository(PayrollRun::class)->find($id);
    }

    /**
     * @param PayrollRunSearchFilterParams $filterParams
     * @return PayrollRun[]
     */
    public function getPayrollRunList(PayrollRunSearchFilterParams $filterParams): array
    {
        return $this->getPayrollRunPaginator($filterParams)->getQuery()->execute();
    }

    public function getPayrollRunCount(PayrollRunSearchFilterParams $filterParams): int
    {
        return $this->getPayrollRunPaginator($filterParams)->count();
    }

    protected function getPayrollRunPaginator(PayrollRunSearchFilterParams $filterParams): Paginator
    {
        $q = $this->createQueryBuilder(PayrollRun::class, 'run');
        $this->setSortingAndPaginationParams($q, $filterParams);

        if (!is_null($filterParams->getTitle())) {
            $q->andWhere($q->expr()->like('run.title', ':title'))
                ->setParameter('title', '%' . $filterParams->getTitle() . '%');
        }
        if (!is_null($filterParams->getStatus())) {
            $q->andWhere('run.status = :status')
                ->setParameter('status', $filterParams->getStatus());
        }

        return $this->getPaginator($q);
    }

    /**
     * @param int[] $ids
     */
    public function deletePayrollRuns(array $ids): int
    {
        $q = $this->createQueryBuilder(PayrollRun::class, 'run');
        $q->delete()->where($q->expr()->in('run.id', ':ids'))->setParameter('ids', $ids);
        return $q->getQuery()->execute();
    }

    public function savePayslip(Payslip $payslip): Payslip
    {
        $this->persist($payslip);
        return $payslip;
    }

    public function getPayslipById(int $id): ?Payslip
    {
        $q = $this->createQueryBuilder(Payslip::class, 'payslip');
        $q->leftJoin('payslip.employee', 'employee')
            ->leftJoin('payslip.payrollRun', 'run')
            ->andWhere('payslip.id = :id')
            ->setParameter('id', $id);
        return $this->fetchOne($q);
    }

    /**
     * @return Payslip[]
     */
    public function getPayslipsByPayrollRunId(int $runId): array
    {
        return $this->getRepository(Payslip::class)->findBy(['payrollRun' => $runId], ['id' => 'ASC']);
    }

    /**
     * @param PayslipSearchFilterParams $filterParams
     * @return Payslip[]
     */
    public function getPayslipList(PayslipSearchFilterParams $filterParams): array
    {
        return $this->getPayslipPaginator($filterParams)->getQuery()->execute();
    }

    public function getPayslipCount(PayslipSearchFilterParams $filterParams): int
    {
        return $this->getPayslipPaginator($filterParams)->count();
    }

    protected function getPayslipPaginator(PayslipSearchFilterParams $filterParams): Paginator
    {
        $q = $this->createQueryBuilder(Payslip::class, 'payslip');
        $q->leftJoin('payslip.employee', 'employee')
            ->leftJoin('payslip.payrollRun', 'run');
        $this->setSortingAndPaginationParams($q, $filterParams);

        if (!is_null($filterParams->getPayrollRunId())) {
            $q->andWhere('run.id = :runId')
                ->setParameter('runId', $filterParams->getPayrollRunId());
        }
        if (!is_null($filterParams->getEmpNumber())) {
            $q->andWhere('employee.empNumber = :empNumber')
                ->setParameter('empNumber', $filterParams->getEmpNumber());
        }
        if (!is_null($filterParams->getStatus())) {
            $q->andWhere('payslip.status = :status')
                ->setParameter('status', $filterParams->getStatus());
        }
        if ($filterParams->isExcludeDraft()) {
            $q->andWhere('payslip.status != :draftStatus')
                ->setParameter('draftStatus', PayrollRun::STATUS_DRAFT);
        }

        return $this->getPaginator($q);
    }

    /**
     * @return Employee[]
     */
    public function getActiveEmployees(): array
    {
        $q = $this->createQueryBuilder(Employee::class, 'e');
        $q->andWhere($q->expr()->isNull('e.employeeTerminationRecord'))
            ->orderBy('e.empNumber', 'ASC');
        return $q->getQuery()->execute();
    }

    /**
     * @param int $empNumber
     * @return EmployeeSalary[]
     */
    public function getEmployeeSalaries(int $empNumber): array
    {
        $q = $this->createQueryBuilder(EmployeeSalary::class, 'es');
        $q->leftJoin('es.currencyType', 'ct')
            ->andWhere('es.employee = :empNumber')
            ->setParameter('empNumber', $empNumber)
            ->orderBy('es.id', 'ASC');
        return $q->getQuery()->execute();
    }
}
