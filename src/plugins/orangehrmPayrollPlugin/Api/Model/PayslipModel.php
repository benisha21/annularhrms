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

namespace OrangeHRM\Payroll\Api\Model;

use OpenApi\Annotations as OA;
use OrangeHRM\Core\Api\V2\Serializer\ModelTrait;
use OrangeHRM\Core\Api\V2\Serializer\Normalizable;
use OrangeHRM\Entity\Payslip;

/**
 * @OA\Schema(
 *     schema="Payroll-PayslipModel",
 *     type="object",
 *     @OA\Property(property="id", type="integer"),
 *     @OA\Property(property="empNumber", type="integer"),
 *     @OA\Property(property="employeeId", type="string", nullable=true),
 *     @OA\Property(property="employeeName", type="string"),
 *     @OA\Property(property="payrollRunId", type="integer"),
 *     @OA\Property(property="payrollRunTitle", type="string"),
 *     @OA\Property(property="payPeriodStart", type="string"),
 *     @OA\Property(property="payPeriodEnd", type="string"),
 *     @OA\Property(property="payDate", type="string", nullable=true),
 *     @OA\Property(property="currencyId", type="string"),
 *     @OA\Property(property="basicSalary", type="number"),
 *     @OA\Property(property="totalEarnings", type="number"),
 *     @OA\Property(property="totalDeductions", type="number"),
 *     @OA\Property(property="grossPay", type="number"),
 *     @OA\Property(property="netPay", type="number"),
 *     @OA\Property(property="breakdown", type="array", @OA\Items(type="object")),
 *     @OA\Property(property="status", type="string"),
 *     @OA\Property(property="notes", type="string", nullable=true)
 * )
 */
class PayslipModel implements Normalizable
{
    use ModelTrait;

    public function __construct(Payslip $payslip)
    {
        $this->setEntity($payslip);
        $this->setFilters([
            'id',
            ['getEmployee', 'getEmpNumber'],
            ['getEmployee', 'getEmployeeId'],
            'employeeName',
            ['getPayrollRun', 'getId'],
            ['getPayrollRun', 'getTitle'],
            ['getPayrollRun', 'getPayPeriodStartFormatted'],
            ['getPayrollRun', 'getPayPeriodEndFormatted'],
            ['getPayrollRun', 'getPayDateFormatted'],
            'currencyId',
            'basicSalary',
            'totalEarnings',
            'totalDeductions',
            'grossPay',
            'netPay',
            'breakdown',
            'status',
            'notes',
        ]);
        $this->setAttributeNames([
            'id',
            'empNumber',
            'employeeId',
            'employeeName',
            'payrollRunId',
            'payrollRunTitle',
            'payPeriodStart',
            'payPeriodEnd',
            'payDate',
            'currencyId',
            'basicSalary',
            'totalEarnings',
            'totalDeductions',
            'grossPay',
            'netPay',
            'breakdown',
            'status',
            'notes',
        ]);
    }
}
