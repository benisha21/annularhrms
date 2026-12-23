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

namespace OrangeHRM\Documents\Dao;

use DateTime;
use OrangeHRM\Core\Dao\BaseDao;
use OrangeHRM\Documents\Dto\DocumentSearchFilterParams;
use OrangeHRM\Entity\CompanyDocument;
use OrangeHRM\Entity\DocumentApproval;
use OrangeHRM\Entity\DocumentCategory;
use OrangeHRM\Entity\Employee;
use OrangeHRM\Entity\User;
use OrangeHRM\ORM\Paginator;

class DocumentsDao extends BaseDao
{
    public function saveDocument(CompanyDocument $document): CompanyDocument
    {
        $this->persist($document);
        return $document;
    }

    public function getDocumentById(int $id): ?CompanyDocument
    {
        $doc = $this->getRepository(CompanyDocument::class)->find($id);
        return $doc instanceof CompanyDocument ? $doc : null;
    }

    /**
     * @param DocumentSearchFilterParams $filterParams
     * @return CompanyDocument[]
     */
    public function getDocumentList(DocumentSearchFilterParams $filterParams): array
    {
        return $this->getDocumentPaginator($filterParams)->getQuery()->execute();
    }

    public function getDocumentCount(DocumentSearchFilterParams $filterParams): int
    {
        return $this->getDocumentPaginator($filterParams)->count();
    }

    protected function getDocumentPaginator(DocumentSearchFilterParams $filterParams): Paginator
    {
        $q = $this->createQueryBuilder(CompanyDocument::class, 'd');
        $this->setSortingAndPaginationParams($q, $filterParams);

        if (!is_null($filterParams->getTitle()) && $filterParams->getTitle() !== '') {
            $q->andWhere($q->expr()->like('d.title', ':title'))
                ->setParameter('title', '%' . $filterParams->getTitle() . '%');
        }
        if (!is_null($filterParams->getCategory()) && $filterParams->getCategory() !== '') {
            $q->andWhere('d.category = :category')
                ->setParameter('category', $filterParams->getCategory());
        }
        if (!is_null($filterParams->getIsActive())) {
            $q->andWhere('d.isActive = :isActive')
                ->setParameter('isActive', $filterParams->getIsActive());
        }

        return $this->getPaginator($q);
    }

    /**
     * @param int[] $ids
     * @return int[]
     */
    public function getExistingDocumentIds(array $ids): array
    {
        if (empty($ids)) {
            return [];
        }
        $q = $this->createQueryBuilder(CompanyDocument::class, 'd')
            ->select('d.id')
            ->andWhere('d.id IN (:ids)')
            ->setParameter('ids', $ids);
        return array_map('intval', $q->getQuery()->getSingleColumnResult());
    }

    /**
     * @param int[] $ids
     * @return int
     */
    public function deleteDocuments(array $ids): int
    {
        if (empty($ids)) {
            return 0;
        }
        $q = $this->createQueryBuilder(CompanyDocument::class, 'd')
            ->delete()
            ->andWhere('d.id IN (:ids)')
            ->setParameter('ids', $ids);
        return $q->getQuery()->execute();
    }

    /**
     * @return Employee[]
     */
    /**
     * @return int[]
     */
    private function getAdminEmpNumbers(): array
    {
        $ids = $this->createQueryBuilder(User::class, 'u')
            ->select('IDENTITY(u.employee)')
            ->join('u.userRole', 'ur')
            ->andWhere('ur.name = :adminRole')
            ->andWhere('u.employee IS NOT NULL')
            ->andWhere('u.deleted = :deleted')
            ->setParameter('adminRole', 'Admin')
            ->setParameter('deleted', false)
            ->getQuery()
            ->getSingleColumnResult();

        return array_values(array_unique(array_map('intval', $ids)));
    }

    /**
     * @return Employee[]
     */
    public function getActiveEmployees(): array
    {
        $q = $this->createQueryBuilder(Employee::class, 'e')
            ->leftJoin('e.jobTitle', 'jt')
            ->leftJoin('e.subDivision', 'sd')
            ->andWhere('e.employeeTerminationRecord IS NULL')
            ->orderBy('e.empNumber', 'ASC');
        $adminEmpNumbers = $this->getAdminEmpNumbers();
        if (!empty($adminEmpNumbers)) {
            $q->andWhere($q->expr()->notIn('e.empNumber', ':adminEmpNumbers'))
                ->setParameter('adminEmpNumbers', $adminEmpNumbers);
        }
        return $q->getQuery()->execute();
    }

    public function getActiveEmployeeCount(): int
    {
        $q = $this->createQueryBuilder(Employee::class, 'e')
            ->select('COUNT(e.empNumber)')
            ->andWhere('e.employeeTerminationRecord IS NULL');
        $adminEmpNumbers = $this->getAdminEmpNumbers();
        if (!empty($adminEmpNumbers)) {
            $q->andWhere($q->expr()->notIn('e.empNumber', ':adminEmpNumbers'))
                ->setParameter('adminEmpNumbers', $adminEmpNumbers);
        }
        return (int)$q->getQuery()->getSingleScalarResult();
    }

    /**
     * @param int[] $documentIds
     * @return array<int, array{approved: int, rejected: int}>
     */
    public function getStatusCountsByDocumentIds(array $documentIds): array
    {
        if (empty($documentIds)) {
            return [];
        }
        $q = $this->createQueryBuilder(DocumentApproval::class, 'da')
            ->select('IDENTITY(da.document) AS docId, da.status AS status, COUNT(da.id) AS cnt')
            ->innerJoin('da.employee', 'e')
            ->andWhere('da.document IN (:docIds)')
            ->andWhere('da.status IN (:statuses)')
            ->andWhere('e.employeeTerminationRecord IS NULL')
            ->setParameter('docIds', $documentIds)
            ->setParameter('statuses', [DocumentApproval::STATUS_APPROVED, DocumentApproval::STATUS_REJECTED])
            ->groupBy('da.document, da.status');

        $adminEmpNumbers = $this->getAdminEmpNumbers();
        if (!empty($adminEmpNumbers)) {
            $q->andWhere($q->expr()->notIn('e.empNumber', ':adminEmpNumbers'))
                ->setParameter('adminEmpNumbers', $adminEmpNumbers);
        }

        $counts = [];
        foreach ($q->getQuery()->getArrayResult() as $row) {
            $docId = (int)$row['docId'];
            if (!isset($counts[$docId])) {
                $counts[$docId] = ['approved' => 0, 'rejected' => 0];
            }
            if ($row['status'] === DocumentApproval::STATUS_APPROVED) {
                $counts[$docId]['approved'] = (int)$row['cnt'];
            } elseif ($row['status'] === DocumentApproval::STATUS_REJECTED) {
                $counts[$docId]['rejected'] = (int)$row['cnt'];
            }
        }
        return $counts;
    }

    /**
     * @param int $documentId
     * @return array<int, DocumentApproval> indexed by empNumber
     */
    public function getApprovalsByDocumentId(int $documentId): array
    {
        $q = $this->createQueryBuilder(DocumentApproval::class, 'da')
            ->leftJoin('da.employee', 'e')
            ->andWhere('da.document = :docId')
            ->setParameter('docId', $documentId);

        $map = [];
        /** @var DocumentApproval $approval */
        foreach ($q->getQuery()->execute() as $approval) {
            $map[$approval->getEmployee()->getEmpNumber()] = $approval;
        }
        return $map;
    }

    /**
     * @param int $empNumber
     * @return array<int, DocumentApproval> indexed by documentId
     */
    public function getApprovalsByEmpNumber(int $empNumber): array
    {
        $q = $this->createQueryBuilder(DocumentApproval::class, 'da')
            ->andWhere('da.employee = :empNumber')
            ->setParameter('empNumber', $empNumber);

        $map = [];
        /** @var DocumentApproval $approval */
        foreach ($q->getQuery()->execute() as $approval) {
            $map[$approval->getDocument()->getId()] = $approval;
        }
        return $map;
    }

    public function getApproval(int $documentId, int $empNumber): ?DocumentApproval
    {
        $q = $this->createQueryBuilder(DocumentApproval::class, 'da')
            ->andWhere('da.document = :docId')
            ->andWhere('da.employee = :empNumber')
            ->setParameter('docId', $documentId)
            ->setParameter('empNumber', $empNumber);
        return $this->fetchOne($q);
    }

    public function saveApproval(DocumentApproval $approval): DocumentApproval
    {
        $this->persist($approval);
        return $approval;
    }

    /**
     * @return CompanyDocument[]
     */
    public function getActiveDocuments(): array
    {
        $q = $this->createQueryBuilder(CompanyDocument::class, 'd')
            ->andWhere('d.isActive = :active')
            ->setParameter('active', true)
            ->orderBy('d.createdAt', 'DESC');
        return $q->getQuery()->execute();
    }

    public function submitActionForEmployee(
        CompanyDocument $document,
        Employee $employee,
        string $status,
        ?string $comment
    ): DocumentApproval {
        $approval = $this->getApproval($document->getId(), $employee->getEmpNumber());
        if (!$approval instanceof DocumentApproval) {
            $approval = new DocumentApproval();
            $approval->setDocument($document);
            $approval->setEmployee($employee);
        }
        $approval->setStatus($status);
        $approval->setComment($comment);
        $approval->setApprovedAt(new DateTime());
        return $this->saveApproval($approval);
    }

    /**
     * @return DocumentCategory[]
     */
    public function getAllCategories(): array
    {
        $q = $this->createQueryBuilder(DocumentCategory::class, 'c')
            ->orderBy('c.name', 'ASC');
        return $q->getQuery()->execute();
    }

    public function getCategoryById(int $id): ?DocumentCategory
    {
        $cat = $this->getRepository(DocumentCategory::class)->find($id);
        return $cat instanceof DocumentCategory ? $cat : null;
    }

    public function getCategoryByName(string $name): ?DocumentCategory
    {
        $q = $this->createQueryBuilder(DocumentCategory::class, 'c')
            ->andWhere('LOWER(c.name) = LOWER(:name)')
            ->setParameter('name', trim($name))
            ->setMaxResults(1);
        return $this->fetchOne($q);
    }

    public function saveCategory(DocumentCategory $category): DocumentCategory
    {
        $this->persist($category);
        return $category;
    }

    public function ensureCategoryExists(string $name): DocumentCategory
    {
        $trimmed = trim($name);
        $existing = $this->getCategoryByName($trimmed);
        if ($existing instanceof DocumentCategory) {
            return $existing;
        }
        $cat = new DocumentCategory();
        $cat->setName($trimmed);
        return $this->saveCategory($cat);
    }

    public function renameCategoryInDocuments(string $oldName, string $newName): int
    {
        $q = $this->createQueryBuilder(CompanyDocument::class, 'd')
            ->update()
            ->set('d.category', ':newName')
            ->andWhere('d.category = :oldName')
            ->setParameter('newName', $newName)
            ->setParameter('oldName', $oldName);
        return $q->getQuery()->execute();
    }

    /**
     * @param int[] $ids
     * @return int[]
     */
    public function getExistingCategoryIds(array $ids): array
    {
        if (empty($ids)) {
            return [];
        }
        $q = $this->createQueryBuilder(DocumentCategory::class, 'c')
            ->select('c.id')
            ->andWhere('c.id IN (:ids)')
            ->setParameter('ids', $ids);
        return array_map('intval', $q->getQuery()->getSingleColumnResult());
    }

    /**
     * @param int[] $ids
     */
    public function deleteCategories(array $ids): int
    {
        if (empty($ids)) {
            return 0;
        }
        $q = $this->createQueryBuilder(DocumentCategory::class, 'c')
            ->delete()
            ->andWhere('c.id IN (:ids)')
            ->setParameter('ids', $ids);
        return $q->getQuery()->execute();
    }
}
