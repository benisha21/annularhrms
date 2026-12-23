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
use OrangeHRM\Entity\PayrollComponent;

/**
 * @OA\Schema(
 *     schema="Payroll-PayrollComponentModel",
 *     type="object",
 *     @OA\Property(property="id", type="integer"),
 *     @OA\Property(property="name", type="string"),
 *     @OA\Property(property="type", type="string"),
 *     @OA\Property(property="calculationType", type="string"),
 *     @OA\Property(property="defaultValue", type="number"),
 *     @OA\Property(property="isActive", type="boolean")
 * )
 */
class PayrollComponentModel implements Normalizable
{
    use ModelTrait;

    public function __construct(PayrollComponent $component)
    {
        $this->setEntity($component);
        $this->setFilters([
            'id',
            'name',
            'type',
            'calculationType',
            'defaultValue',
            'isActive',
        ]);
        $this->setAttributeNames([
            'id',
            'name',
            'type',
            'calculationType',
            'defaultValue',
            'isActive',
        ]);
    }
}
