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

namespace OrangeHRM\Documents\Service;

use OrangeHRM\Core\Traits\ORM\EntityManagerHelperTrait;
use OrangeHRM\Documents\Dao\DocumentsDao;
use OrangeHRM\Entity\CompanyDocument;
use OrangeHRM\Entity\DocumentApproval;
use OrangeHRM\Entity\Employee;

class DocumentsService
{
    use EntityManagerHelperTrait;

    private ?DocumentsDao $documentsDao = null;

    public function getDocumentsDao(): DocumentsDao
    {
        return $this->documentsDao ??= new DocumentsDao();
    }

    public function setDocumentsDao(DocumentsDao $documentsDao): void
    {
        $this->documentsDao = $documentsDao;
    }

    /**
     * Format a CompanyDocument into an API array with approval counts.
     *
     * @param CompanyDocument $doc
     * @param int $approvedCount
     * @param int $totalEmployees
     * @return array
     */
    public function formatDocumentForAdmin(
        CompanyDocument $doc,
        int $approvedCount,
        int $totalEmployees,
        int $rejectedCount = 0
    ): array {
        $responded = $approvedCount + $rejectedCount;
        return [
            'id' => $doc->getId(),
            'title' => $doc->getTitle(),
            'category' => $doc->getCategory(),
            'description' => $doc->getDescription(),
            'fileName' => $doc->getFileName(),
            'fileType' => $doc->getFileType(),
            'fileSize' => $doc->getFileSize(),
            'isActive' => $doc->isActive(),
            'createdAt' => $doc->getCreatedAt()->format('Y-m-d H:i:s'),
            'approvedCount' => $approvedCount,
            'rejectedCount' => $rejectedCount,
            'totalEmployees' => $totalEmployees,
            'pendingCount' => max(0, $totalEmployees - $responded),
        ];
    }

    /**
     * Build full employee approval list (all active employees + their status for this document).
     *
     * @param int $documentId
     * @param string|null $statusFilter
     * @param string|null $searchQuery
     * @return array{items: array, total: int, approvedCount: int, pendingCount: int}
     */
    public function getEmployeeApprovalList(
        int $documentId,
        ?string $statusFilter = null,
        ?string $searchQuery = null
    ): array {
        $employees = $this->getDocumentsDao()->getActiveEmployees();
        $approvalsByEmp = $this->getDocumentsDao()->getApprovalsByDocumentId($documentId);

        $approvedCount = 0;
        $rejectedCount = 0;
        $pendingCount = 0;
        $items = [];
        $needle = $searchQuery !== null ? mb_strtolower(trim($searchQuery)) : '';

        foreach ($employees as $employee) {
            $empNumber = $employee->getEmpNumber();
            $approval = $approvalsByEmp[$empNumber] ?? null;
            $rawStatus = ($approval instanceof DocumentApproval)
                ? $approval->getStatus()
                : DocumentApproval::STATUS_PENDING;
            $status = in_array($rawStatus, [DocumentApproval::STATUS_ACCEPTED, DocumentApproval::STATUS_APPROVED], true)
                ? DocumentApproval::STATUS_ACCEPTED
                : DocumentApproval::STATUS_PENDING;

            if ($status === DocumentApproval::STATUS_ACCEPTED) {
                $approvedCount++;
            } else {
                $pendingCount++;
            }

            if ($statusFilter !== null && $statusFilter !== '' && $status !== $statusFilter) {
                continue;
            }

            $fullName = implode(' ', array_filter([
                $employee->getFirstName(),
                $employee->getMiddleName(),
                $employee->getLastName(),
            ], static fn (?string $s): bool => $s !== null && trim($s) !== ''));
            $employeeId = $employee->getEmployeeId() ?? '';

            if ($needle !== '') {
                $haystack = mb_strtolower($fullName . ' ' . $employeeId);
                if (strpos($haystack, $needle) === false) {
                    continue;
                }
            }

            $items[] = [
                'empNumber' => $empNumber,
                'employeeId' => $employeeId,
                'employeeName' => $fullName,
                'jobTitle' => $employee->getJobTitle() ? $employee->getJobTitle()->getJobTitleName() : '',
                'subUnit' => $employee->getSubDivision() ? $employee->getSubDivision()->getName() : '',
                'status' => $status,
                'approvedAt' => $approval instanceof DocumentApproval
                    ? $approval->getApprovedAt()->format('Y-m-d H:i:s')
                    : null,
                'comment' => $approval instanceof DocumentApproval ? $approval->getComment() : null,
            ];
        }

        $order = [
            DocumentApproval::STATUS_ACCEPTED => 0,
            DocumentApproval::STATUS_PENDING => 1,
        ];
        usort($items, static function (array $a, array $b) use ($order): int {
            $oa = $order[$a['status']] ?? 9;
            $ob = $order[$b['status']] ?? 9;
            if ($oa !== $ob) {
                return $oa <=> $ob;
            }
            return $a['empNumber'] <=> $b['empNumber'];
        });

        return [
            'items' => $items,
            'total' => count($employees),
            'approvedCount' => $approvedCount,
            'rejectedCount' => $rejectedCount,
            'pendingCount' => $pendingCount,
        ];
    }

    /**
     * Get all active documents with the employee's personal approval status.
     *
     * @param int $empNumber
     * @return array{items: array, total: int, approvedCount: int, rejectedCount: int, pendingCount: int}
     */
    public function getDocumentsForEmployee(int $empNumber): array
    {
        $docs = $this->getDocumentsDao()->getActiveDocuments();
        $approvalsByDoc = $this->getDocumentsDao()->getApprovalsByEmpNumber($empNumber);

        $approvedCount = 0;
        $rejectedCount = 0;
        $pendingCount = 0;
        $items = [];

        foreach ($docs as $doc) {
            $approval = $approvalsByDoc[$doc->getId()] ?? null;
            $rawStatus = ($approval instanceof DocumentApproval)
                ? $approval->getStatus()
                : DocumentApproval::STATUS_PENDING;
            $status = in_array($rawStatus, [DocumentApproval::STATUS_ACCEPTED, DocumentApproval::STATUS_APPROVED], true)
                ? DocumentApproval::STATUS_ACCEPTED
                : DocumentApproval::STATUS_PENDING;

            if ($status === DocumentApproval::STATUS_ACCEPTED) {
                $approvedCount++;
            } else {
                $pendingCount++;
            }

            $items[] = [
                'id' => $doc->getId(),
                'title' => $doc->getTitle(),
                'category' => $doc->getCategory(),
                'description' => $doc->getDescription(),
                'fileName' => $doc->getFileName(),
                'fileType' => $doc->getFileType(),
                'fileSize' => $doc->getFileSize(),
                'createdAt' => $doc->getCreatedAt()->format('Y-m-d H:i:s'),
                'status' => $status,
                'approvedAt' => $approval instanceof DocumentApproval
                    ? $approval->getApprovedAt()->format('Y-m-d H:i:s')
                    : null,
                'comment' => $approval instanceof DocumentApproval ? $approval->getComment() : null,
            ];
        }

        return [
            'items' => $items,
            'total' => count($docs),
            'approvedCount' => $approvedCount,
            'rejectedCount' => $rejectedCount,
            'pendingCount' => $pendingCount,
        ];
    }

    public function submitDocumentActionForEmployee(
        int $documentId,
        int $empNumber,
        string $status,
        ?string $comment
    ): ?DocumentApproval {
        $doc = $this->getDocumentsDao()->getDocumentById($documentId);
        if (!$doc instanceof CompanyDocument || !$doc->isActive()) {
            return null;
        }
        $employee = $this->getRepository(Employee::class)->find($empNumber);
        if (!$employee instanceof Employee) {
            return null;
        }
        return $this->getDocumentsDao()->submitActionForEmployee($doc, $employee, $status, $comment);
    }
}
