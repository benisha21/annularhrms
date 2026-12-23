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
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

/**
 * @ORM\Table(name="ohrm_payroll_run")
 * @ORM\Entity
 */
class PayrollRun
{
    public const STATUS_DRAFT = 'DRAFT';
    public const STATUS_FINALIZED = 'FINALIZED';
    public const STATUS_PAID = 'PAID';

    /**
     * @var int
     *
     * @ORM\Column(name="id", type="integer")
     * @ORM\Id
     * @ORM\GeneratedValue(strategy="AUTO")
     */
    private int $id;

    /**
     * @var string
     *
     * @ORM\Column(name="title", type="string", length=150)
     */
    private string $title;

    /**
     * @var DateTime
     *
     * @ORM\Column(name="pay_period_start", type="date")
     */
    private DateTime $payPeriodStart;

    /**
     * @var DateTime
     *
     * @ORM\Column(name="pay_period_end", type="date")
     */
    private DateTime $payPeriodEnd;

    /**
     * @var DateTime|null
     *
     * @ORM\Column(name="pay_date", type="date", nullable=true)
     */
    private ?DateTime $payDate = null;

    /**
     * @var string
     *
     * @ORM\Column(name="status", type="string", length=20)
     */
    private string $status = self::STATUS_DRAFT;

    /**
     * @var string
     *
     * @ORM\Column(name="currency_id", type="string", length=6)
     */
    private string $currencyId = 'USD';

    /**
     * @var int
     *
     * @ORM\Column(name="total_employees", type="integer")
     */
    private int $totalEmployees = 0;

    /**
     * @var string
     *
     * @ORM\Column(name="total_gross", type="decimal", precision=14, scale=2)
     */
    private string $totalGross = '0.00';

    /**
     * @var string
     *
     * @ORM\Column(name="total_deductions", type="decimal", precision=14, scale=2)
     */
    private string $totalDeductions = '0.00';

    /**
     * @var string
     *
     * @ORM\Column(name="total_net", type="decimal", precision=14, scale=2)
     */
    private string $totalNet = '0.00';

    /**
     * @var User|null
     *
     * @ORM\ManyToOne(targetEntity="OrangeHRM\Entity\User")
     * @ORM\JoinColumn(name="created_by", referencedColumnName="id", nullable=true)
     */
    private ?User $createdBy = null;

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

    /**
     * @var Collection|Payslip[]
     *
     * @ORM\OneToMany(targetEntity="OrangeHRM\Entity\Payslip", mappedBy="payrollRun", cascade={"remove"})
     */
    private Collection $payslips;

    public function __construct()
    {
        $this->createdAt = new DateTime();
        $this->payslips = new ArrayCollection();
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function setTitle(string $title): void
    {
        $this->title = $title;
    }

    public function getPayPeriodStart(): DateTime
    {
        return $this->payPeriodStart;
    }

    public function setPayPeriodStart(DateTime $payPeriodStart): void
    {
        $this->payPeriodStart = $payPeriodStart;
    }

    public function getPayPeriodStartFormatted(): string
    {
        return $this->payPeriodStart->format('Y-m-d');
    }

    public function getPayPeriodEnd(): DateTime
    {
        return $this->payPeriodEnd;
    }

    public function setPayPeriodEnd(DateTime $payPeriodEnd): void
    {
        $this->payPeriodEnd = $payPeriodEnd;
    }

    public function getPayPeriodEndFormatted(): string
    {
        return $this->payPeriodEnd->format('Y-m-d');
    }

    public function getPayDate(): ?DateTime
    {
        return $this->payDate;
    }

    public function setPayDate(?DateTime $payDate): void
    {
        $this->payDate = $payDate;
    }

    public function getPayDateFormatted(): ?string
    {
        return $this->payDate ? $this->payDate->format('Y-m-d') : null;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): void
    {
        $this->status = $status;
    }

    public function getCurrencyId(): string
    {
        return $this->currencyId;
    }

    public function setCurrencyId(string $currencyId): void
    {
        $this->currencyId = $currencyId;
    }

    public function getTotalEmployees(): int
    {
        return $this->totalEmployees;
    }

    public function setTotalEmployees(int $totalEmployees): void
    {
        $this->totalEmployees = $totalEmployees;
    }

    public function getTotalGross(): float
    {
        return (float)$this->totalGross;
    }

    public function setTotalGross(float $totalGross): void
    {
        $this->totalGross = number_format($totalGross, 2, '.', '');
    }

    public function getTotalDeductions(): float
    {
        return (float)$this->totalDeductions;
    }

    public function setTotalDeductions(float $totalDeductions): void
    {
        $this->totalDeductions = number_format($totalDeductions, 2, '.', '');
    }

    public function getTotalNet(): float
    {
        return (float)$this->totalNet;
    }

    public function setTotalNet(float $totalNet): void
    {
        $this->totalNet = number_format($totalNet, 2, '.', '');
    }

    public function getCreatedBy(): ?User
    {
        return $this->createdBy;
    }

    public function setCreatedBy(?User $createdBy): void
    {
        $this->createdBy = $createdBy;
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

    /**
     * @return Collection|Payslip[]
     */
    public function getPayslips(): Collection
    {
        return $this->payslips;
    }
}
