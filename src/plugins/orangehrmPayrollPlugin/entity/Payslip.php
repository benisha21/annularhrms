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

namespace OrangeHRM\Entity;

use DateTime;
use Doctrine\ORM\Mapping as ORM;

/**
 * @ORM\Table(name="ohrm_payslip")
 * @ORM\Entity
 */
class Payslip
{
    /**
     * @var int
     *
     * @ORM\Column(name="id", type="integer")
     * @ORM\Id
     * @ORM\GeneratedValue(strategy="AUTO")
     */
    private int $id;

    /**
     * @var PayrollRun
     *
     * @ORM\ManyToOne(targetEntity="OrangeHRM\Entity\PayrollRun", inversedBy="payslips")
     * @ORM\JoinColumn(name="payroll_run_id", referencedColumnName="id", onDelete="CASCADE")
     */
    private PayrollRun $payrollRun;

    /**
     * @var Employee
     *
     * @ORM\ManyToOne(targetEntity="OrangeHRM\Entity\Employee")
     * @ORM\JoinColumn(name="emp_number", referencedColumnName="emp_number", onDelete="CASCADE")
     */
    private Employee $employee;

    /**
     * @var string
     *
     * @ORM\Column(name="currency_id", type="string", length=6)
     */
    private string $currencyId = 'USD';

    /**
     * @var string
     *
     * @ORM\Column(name="basic_salary", type="decimal", precision=14, scale=2)
     */
    private string $basicSalary = '0.00';

    /**
     * @var string
     *
     * @ORM\Column(name="total_earnings", type="decimal", precision=14, scale=2)
     */
    private string $totalEarnings = '0.00';

    /**
     * @var string
     *
     * @ORM\Column(name="total_deductions", type="decimal", precision=14, scale=2)
     */
    private string $totalDeductions = '0.00';

    /**
     * @var string
     *
     * @ORM\Column(name="gross_pay", type="decimal", precision=14, scale=2)
     */
    private string $grossPay = '0.00';

    /**
     * @var string
     *
     * @ORM\Column(name="net_pay", type="decimal", precision=14, scale=2)
     */
    private string $netPay = '0.00';

    /**
     * @var array
     *
     * @ORM\Column(name="breakdown", type="json", nullable=true)
     */
    private array $breakdown = [];

    /**
     * @var string
     *
     * @ORM\Column(name="status", type="string", length=20)
     */
    private string $status = PayrollRun::STATUS_DRAFT;

    /**
     * @var string|null
     *
     * @ORM\Column(name="notes", type="string", length=500, nullable=true)
     */
    private ?string $notes = null;

    /**
     * @var DateTime
     *
     * @ORM\Column(name="created_at", type="datetime")
     */
    private DateTime $createdAt;

    /**
     * @var DateTime|null
     *
     * @ORM\Column(name="updated_at", type="datetime", nullable=true)
     */
    private ?DateTime $updatedAt = null;

    public function __construct()
    {
        $this->createdAt = new DateTime();
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getPayrollRun(): PayrollRun
    {
        return $this->payrollRun;
    }

    public function setPayrollRun(PayrollRun $payrollRun): void
    {
        $this->payrollRun = $payrollRun;
    }

    public function getEmployee(): Employee
    {
        return $this->employee;
    }

    public function setEmployee(Employee $employee): void
    {
        $this->employee = $employee;
    }

    public function getEmployeeName(): string
    {
        return trim($this->employee->getFirstName() . ' ' . $this->employee->getLastName());
    }

    public function getCurrencyId(): string
    {
        return $this->currencyId;
    }

    public function setCurrencyId(string $currencyId): void
    {
        $this->currencyId = $currencyId;
    }

    public function getBasicSalary(): float
    {
        return (float)$this->basicSalary;
    }

    public function setBasicSalary(float $basicSalary): void
    {
        $this->basicSalary = number_format($basicSalary, 2, '.', '');
    }

    public function getTotalEarnings(): float
    {
        return (float)$this->totalEarnings;
    }

    public function setTotalEarnings(float $totalEarnings): void
    {
        $this->totalEarnings = number_format($totalEarnings, 2, '.', '');
    }

    public function getTotalDeductions(): float
    {
        return (float)$this->totalDeductions;
    }

    public function setTotalDeductions(float $totalDeductions): void
    {
        $this->totalDeductions = number_format($totalDeductions, 2, '.', '');
    }

    public function getGrossPay(): float
    {
        return (float)$this->grossPay;
    }

    public function setGrossPay(float $grossPay): void
    {
        $this->grossPay = number_format($grossPay, 2, '.', '');
    }

    public function getNetPay(): float
    {
        return (float)$this->netPay;
    }

    public function setNetPay(float $netPay): void
    {
        $this->netPay = number_format($netPay, 2, '.', '');
    }

    public function getBreakdown(): array
    {
        return $this->breakdown;
    }

    public function setBreakdown(array $breakdown): void
    {
        $this->breakdown = $breakdown;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): void
    {
        $this->status = $status;
    }

    public function getNotes(): ?string
    {
        return $this->notes;
    }

    public function setNotes(?string $notes): void
    {
        $this->notes = $notes;
    }

    public function getCreatedAt(): DateTime
    {
        return $this->createdAt;
    }

    public function setCreatedAt(DateTime $createdAt): void
    {
        $this->createdAt = $createdAt;
    }

    public function getUpdatedAt(): ?DateTime
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(?DateTime $updatedAt): void
    {
        $this->updatedAt = $updatedAt;
    }
}
