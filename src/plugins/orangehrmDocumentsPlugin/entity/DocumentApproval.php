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
 * @ORM\Table(name="ohrm_document_approval")
 * @ORM\Entity
 */
class DocumentApproval
{
    public const STATUS_ACCEPTED = 'ACCEPTED';
    public const STATUS_APPROVED = 'APPROVED';
    public const STATUS_REJECTED = 'REJECTED';
    public const STATUS_PENDING = 'PENDING';

    /**
     * @var int
     *
     * @ORM\Column(name="id", type="integer")
     * @ORM\Id
     * @ORM\GeneratedValue(strategy="AUTO")
     */
    private int $id;

    /**
     * @var CompanyDocument
     *
     * @ORM\ManyToOne(targetEntity="OrangeHRM\Entity\CompanyDocument", inversedBy="approvals")
     * @ORM\JoinColumn(name="document_id", referencedColumnName="id", nullable=false, onDelete="CASCADE")
     */
    private CompanyDocument $document;

    /**
     * @var Employee
     *
     * @ORM\ManyToOne(targetEntity="OrangeHRM\Entity\Employee")
     * @ORM\JoinColumn(name="emp_number", referencedColumnName="emp_number", nullable=false, onDelete="CASCADE")
     */
    private Employee $employee;

    /**
     * @var string
     *
     * @ORM\Column(name="status", type="string", length=20)
     */
    private string $status = self::STATUS_APPROVED;

    /**
     * @var string|null
     *
     * @ORM\Column(name="comment", type="string", length=500, nullable=true)
     */
    private ?string $comment = null;

    /**
     * @var DateTime
     *
     * @ORM\Column(name="approved_at", type="datetime")
     */
    private DateTime $approvedAt;

    public function __construct()
    {
        $this->approvedAt = new DateTime();
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getDocument(): CompanyDocument
    {
        return $this->document;
    }

    public function setDocument(CompanyDocument $document): void
    {
        $this->document = $document;
    }

    public function getEmployee(): Employee
    {
        return $this->employee;
    }

    public function setEmployee(Employee $employee): void
    {
        $this->employee = $employee;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): void
    {
        $this->status = $status;
    }

    public function getComment(): ?string
    {
        return $this->comment;
    }

    public function setComment(?string $comment): void
    {
        $this->comment = $comment;
    }

    public function getApprovedAt(): DateTime
    {
        return $this->approvedAt;
    }

    public function setApprovedAt(DateTime $approvedAt): void
    {
        $this->approvedAt = $approvedAt;
    }
}
