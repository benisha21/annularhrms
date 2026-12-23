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

namespace OrangeHRM\Admin\Api\Model;

use OpenApi\Annotations as OA;
use OrangeHRM\Core\Api\V2\Serializer\ModelTrait;
use OrangeHRM\Core\Api\V2\Serializer\Normalizable;
use OrangeHRM\Entity\UserRole;

/**
 * @OA\Schema(
 *     schema="Admin-UserRoleModel",
 *     type="object",
 *     @OA\Property(property="id", type="integer"),
 *     @OA\Property(property="name", type="string"),
 *     @OA\Property(property="displayName", type="string"),
 *     @OA\Property(property="isAssignable", type="boolean"),
 *     @OA\Property(property="isPredefined", type="boolean")
 * )
 */
class UserRoleModel implements Normalizable
{
    use ModelTrait;

    public function __construct(UserRole $userRole)
    {
        $this->setEntity($userRole);
        $this->setFilters([
            'id',
            'name',
            'displayName',
            'isAssignable',
            'isPredefined',
        ]);
        $this->setAttributeNames([
            'id',
            'name',
            'displayName',
            'isAssignable',
            'isPredefined',
        ]);
    }
}
