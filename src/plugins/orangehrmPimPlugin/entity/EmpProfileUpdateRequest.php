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
 * @ORM\Table(name="ohrm_emp_profile_update_request")
 * @ORM\Entity
 */
class EmpProfileUpdateRequest
{
    public const STATUS_PENDING = 'PENDING';
    public const STATUS_APPROVED = 'APPROVED';
    public const STATUS_REJECTED = 'REJECTED';

    public const SECTION_PERSONAL = 'personal_details';
    public const SECTION_CONTACT = 'contact_details';

    /**
     * @var int
     *
     * @ORM\Column(name="id", type="integer")
     * @ORM\Id
     * @ORM\GeneratedValue(strategy="AUTO")
     */
    private int $id;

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
     * @ORM\Column(name="section", type="string", length=40)
     */
    private string $section = self::SECTION_PERSONAL;

    /**
     * @var string
     *
     * @ORM\Column(name="current_data", type="text")
     */
    private string $currentData = '{}';

    /**
     * @var string
     *
     * @ORM\Column(name="requested_data", type="text")
     */
    private string $requestedData = '{}';

    /**
     * @var string
     *
     * @ORM\Column(name="status", type="string", length=20)
     */
    private string $status = self::STATUS_PENDING;

    /**
     * @var int|null
     *
     * @ORM\Column(name="requested_by", type="integer", nullable=true)
     */
    private ?int $requestedBy = null;

    /**
     * @var int|null
     *
     * @ORM\Column(name="reviewed_by", type="integer", nullable=true)
     */
    private ?int $reviewedBy = null;

    /**
     * @var string|null
     *
     * @ORM\Column(name="review_comment", type="string", length=500, nullable=true)
     */
    private ?string $reviewComment = null;

    /**
     * @var DateTime
     *
     * @ORM\Column(name="created_at", type="datetime")
     */
    private DateTime $createdAt;

    /**
     * @var DateTime|null
     *
     * @ORM\Column(name="reviewed_at", type="datetime", nullable=true)
     */
    private ?DateTime $reviewedAt = null;

    public function __construct()
    {
        $this->createdAt = new DateTime();
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getEmployee(): Employee
    {
        return $this->employee;
    }

    public function setEmployee(Employee $employee): void
    {
        $this->employee = $employee;
    }

    public function getSection(): string
    {
        return $this->section;
    }

    public function setSection(string $section): void
    {
        $this->section = $section;
    }

    public function getCurrentData(): string
    {
        return $this->currentData;
    }

    public function setCurrentData(string $currentData): void
    {
        $this->currentData = $currentData;
    }

    public function getRequestedData(): string
    {
        return $this->requestedData;
    }

    public function setRequestedData(string $requestedData): void
    {
        $this->requestedData = $requestedData;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): void
    {
        $this->status = $status;
    }

    public function getRequestedBy(): ?int
    {
        return $this->requestedBy;
    }

    public function setRequestedBy(?int $requestedBy): void
    {
        $this->requestedBy = $requestedBy;
    }

    public function getReviewedBy(): ?int
    {
        return $this->reviewedBy;
    }

    public function setReviewedBy(?int $reviewedBy): void
    {
        $this->reviewedBy = $reviewedBy;
    }

    public function getReviewComment(): ?string
    {
        return $this->reviewComment;
    }

    public function setReviewComment(?string $reviewComment): void
    {
        $this->reviewComment = $reviewComment;
    }

    public function getCreatedAt(): DateTime
    {
        return $this->createdAt;
    }

    public function setCreatedAt(DateTime $createdAt): void
    {
        $this->createdAt = $createdAt;
    }

    public function getReviewedAt(): ?DateTime
    {
        return $this->reviewedAt;
    }

    public function setReviewedAt(?DateTime $reviewedAt): void
    {
        $this->reviewedAt = $reviewedAt;
    }
}
