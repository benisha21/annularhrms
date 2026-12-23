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

namespace OrangeHRM\Payroll\Service;

use DateTime;
use OrangeHRM\Core\Traits\ORM\EntityManagerHelperTrait;
use OrangeHRM\Entity\Employee;
use OrangeHRM\Entity\PayrollComponent;
use OrangeHRM\Entity\PayrollRun;
use OrangeHRM\Entity\Payslip;
use OrangeHRM\Entity\User;
use OrangeHRM\Payroll\Dao\PayrollDao;
use Throwable;

class PayrollService
{
    use EntityManagerHelperTrait;

    private ?PayrollDao $payrollDao = null;

    public function getPayrollDao(): PayrollDao
    {
        if (!$this->payrollDao instanceof PayrollDao) {
            $this->payrollDao = new PayrollDao();
        }
        return $this->payrollDao;
    }

    /**
     * Create a payroll run and generate payslips for all active employees from PIM Salary + active components.
     */
    public function createPayrollRun(
        string $title,
        DateTime $payPeriodStart,
        DateTime $payPeriodEnd,
        ?DateTime $payDate,
        string $currencyId,
        ?User $createdBy
    ): PayrollRun {
        $this->beginTransaction();
        try {
            $run = new PayrollRun();
            $run->setTitle($title);
            $run->setPayPeriodStart($payPeriodStart);
            $run->setPayPeriodEnd($payPeriodEnd);
            $run->setPayDate($payDate);
            $run->setCurrencyId($currencyId);
            $run->setStatus(PayrollRun::STATUS_DRAFT);
            $run->setCreatedBy($createdBy);
            $this->getPayrollDao()->savePayrollRun($run);

            $this->generatePayslipsForRun($run);
            $this->commitTransaction();
            return $run;
        } catch (Throwable $e) {
            $this->rollBackTransaction();
            throw $e;
        }
    }

    /**
     * Generate or recalculate draft payslips for a payroll run.
     */
    public function generatePayslipsForRun(PayrollRun $run): PayrollRun
    {
        $employees = $this->getPayrollDao()->getActiveEmployees();
        $components = $this->getPayrollDao()->getActivePayrollComponents();
        $existingByEmp = [];
        foreach ($this->getPayrollDao()->getPayslipsByPayrollRunId($run->getId()) as $existing) {
            $existingByEmp[$existing->getEmployee()->getEmpNumber()] = $existing;
        }

        $totalEmployees = 0;
        $totalGross = 0.0;
        $totalDeductions = 0.0;
        $totalNet = 0.0;

        foreach ($employees as $employee) {
            $payslip = $existingByEmp[$employee->getEmpNumber()] ?? new Payslip();
            $payslip->setPayrollRun($run);
            $payslip->setEmployee($employee);
            $payslip->setStatus($run->getStatus());

            [$basicSalary, $empCurrency] = $this->resolveEmployeeBaseSalary($employee, $run->getCurrencyId());
            $payslip->setCurrencyId($empCurrency);
            $payslip->setBasicSalary($basicSalary);

            $breakdown = $this->buildComponentBreakdown($basicSalary, $components);
            $this->applyTotalsToPayslip($payslip, $basicSalary, $breakdown);
            $payslip->setUpdatedAt(new DateTime());
            $this->getPayrollDao()->savePayslip($payslip);

            $totalEmployees++;
            $totalGross += $payslip->getGrossPay();
            $totalDeductions += $payslip->getTotalDeductions();
            $totalNet += $payslip->getNetPay();
        }

        $run->setTotalEmployees($totalEmployees);
        $run->setTotalGross($totalGross);
        $run->setTotalDeductions($totalDeductions);
        $run->setTotalNet($totalNet);
        $run->setUpdatedAt(new DateTime());
        return $this->getPayrollDao()->savePayrollRun($run);
    }

    public function updatePayslip(Payslip $payslip, float $basicSalary, array $breakdown, ?string $notes): Payslip
    {
        $this->beginTransaction();
        try {
            $payslip->setBasicSalary($basicSalary);
            $payslip->setNotes($notes);
            $this->applyTotalsToPayslip($payslip, $basicSalary, $breakdown);
            $payslip->setUpdatedAt(new DateTime());
            $this->getPayrollDao()->savePayslip($payslip);

            $this->recalculateRunTotals($payslip->getPayrollRun());
            $this->commitTransaction();
            return $payslip;
        } catch (Throwable $e) {
            $this->rollBackTransaction();
            throw $e;
        }
    }

    public function updatePayrollRunStatus(PayrollRun $run, string $status): PayrollRun
    {
        $this->beginTransaction();
        try {
            $run->setStatus($status);
            $run->setUpdatedAt(new DateTime());
            $this->getPayrollDao()->savePayrollRun($run);

            foreach ($this->getPayrollDao()->getPayslipsByPayrollRunId($run->getId()) as $payslip) {
                $payslip->setStatus($status);
                $payslip->setUpdatedAt(new DateTime());
                $this->getPayrollDao()->savePayslip($payslip);
            }

            $this->commitTransaction();
            return $run;
        } catch (Throwable $e) {
            $this->rollBackTransaction();
            throw $e;
        }
    }

    public function recalculateRunTotals(PayrollRun $run): PayrollRun
    {
        $payslips = $this->getPayrollDao()->getPayslipsByPayrollRunId($run->getId());
        $totalGross = 0.0;
        $totalDeductions = 0.0;
        $totalNet = 0.0;
        foreach ($payslips as $payslip) {
            $totalGross += $payslip->getGrossPay();
            $totalDeductions += $payslip->getTotalDeductions();
            $totalNet += $payslip->getNetPay();
        }
        $run->setTotalEmployees(count($payslips));
        $run->setTotalGross($totalGross);
        $run->setTotalDeductions($totalDeductions);
        $run->setTotalNet($totalNet);
        $run->setUpdatedAt(new DateTime());
        return $this->getPayrollDao()->savePayrollRun($run);
    }

    /**
     * @return array{0: float, 1: string}
     */
    private function resolveEmployeeBaseSalary(Employee $employee, string $fallbackCurrency): array
    {
        $salaries = $this->getPayrollDao()->getEmployeeSalaries($employee->getEmpNumber());
        $total = 0.0;
        $currency = $fallbackCurrency;
        foreach ($salaries as $idx => $salary) {
            $amount = $salary->getAmount();
            if ($amount !== null && is_numeric($amount)) {
                $total += (float)$amount;
            }
            if ($idx === 0 && $salary->getCurrencyType() !== null) {
                $currency = $salary->getCurrencyType()->getId();
            }
        }
        return [round($total, 2), $currency];
    }

    /**
     * @param PayrollComponent[] $components
     * @return array<int, array<string, mixed>>
     */
    private function buildComponentBreakdown(float $basicSalary, array $components): array
    {
        $breakdown = [];
        foreach ($components as $component) {
            $rate = $component->getDefaultValue();
            $amount = $component->getCalculationType() === PayrollComponent::CALC_PERCENTAGE
                ? round($basicSalary * ($rate / 100), 2)
                : round($rate, 2);

            $breakdown[] = [
                'name' => $component->getName(),
                'type' => $component->getType(),
                'calculationType' => $component->getCalculationType(),
                'rate' => $rate,
                'amount' => $amount,
            ];
        }
        return $breakdown;
    }

    private function applyTotalsToPayslip(Payslip $payslip, float $basicSalary, array $breakdown): void
    {
        $totalEarnings = 0.0;
        $totalDeductions = 0.0;
        $normalized = [];

        foreach ($breakdown as $item) {
            $amount = round((float)($item['amount'] ?? 0), 2);
            $type = ($item['type'] ?? PayrollComponent::TYPE_EARNING) === PayrollComponent::TYPE_DEDUCTION
                ? PayrollComponent::TYPE_DEDUCTION
                : PayrollComponent::TYPE_EARNING;

            if ($type === PayrollComponent::TYPE_DEDUCTION) {
                $totalDeductions += $amount;
            } else {
                $totalEarnings += $amount;
            }

            $normalized[] = [
                'name' => (string)($item['name'] ?? 'Adjustment'),
                'type' => $type,
                'calculationType' => (string)($item['calculationType'] ?? PayrollComponent::CALC_FIXED),
                'rate' => (float)($item['rate'] ?? $amount),
                'amount' => $amount,
            ];
        }

        $grossPay = round($basicSalary + $totalEarnings, 2);
        $netPay = round(max(0.0, $grossPay - $totalDeductions), 2);

        $payslip->setTotalEarnings(round($totalEarnings, 2));
        $payslip->setTotalDeductions(round($totalDeductions, 2));
        $payslip->setGrossPay($grossPay);
        $payslip->setNetPay($netPay);
        $payslip->setBreakdown($normalized);
    }
}
