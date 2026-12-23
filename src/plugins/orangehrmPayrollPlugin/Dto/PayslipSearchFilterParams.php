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

namespace OrangeHRM\Payroll\Dto;

use OrangeHRM\Core\Dto\FilterParams;

class PayslipSearchFilterParams extends FilterParams
{
    public const ALLOWED_SORT_FIELDS = [
        'payslip.id',
        'payslip.grossPay',
        'payslip.netPay',
        'employee.firstName',
        'run.payPeriodStart',
    ];

    private ?int $payrollRunId = null;
    private ?int $empNumber = null;
    private ?string $status = null;
    private bool $excludeDraft = false;

    public function __construct()
    {
        $this->setSortField('payslip.id');
        $this->setSortOrder('DESC');
    }

    public function getPayrollRunId(): ?int
    {
        return $this->payrollRunId;
    }

    public function setPayrollRunId(?int $payrollRunId): void
    {
        $this->payrollRunId = $payrollRunId;
    }

    public function getEmpNumber(): ?int
    {
        return $this->empNumber;
    }

    public function setEmpNumber(?int $empNumber): void
    {
        $this->empNumber = $empNumber;
    }

    public function getStatus(): ?string
    {
        return $this->status;
    }

    public function setStatus(?string $status): void
    {
        $this->status = $status;
    }

    public function isExcludeDraft(): bool
    {
        return $this->excludeDraft;
    }

    public function setExcludeDraft(bool $excludeDraft): void
    {
        $this->excludeDraft = $excludeDraft;
    }
}
