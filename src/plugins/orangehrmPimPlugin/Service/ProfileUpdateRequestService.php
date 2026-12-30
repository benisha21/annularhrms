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

namespace OrangeHRM\Pim\Service;

use DateTime;
use OrangeHRM\Core\Api\V2\Exception\BadRequestException;
use OrangeHRM\Core\Traits\Auth\AuthUserTrait;
use OrangeHRM\Core\Traits\ORM\EntityManagerHelperTrait;
use OrangeHRM\Core\Traits\UserRoleManagerTrait;
use OrangeHRM\Entity\Country;
use OrangeHRM\Entity\EmpProfileUpdateRequest;
use OrangeHRM\Entity\Employee;
use OrangeHRM\Entity\Nationality;
use OrangeHRM\Pim\Traits\Service\EmployeeServiceTrait;
use Throwable;

class ProfileUpdateRequestService
{
    use AuthUserTrait;
    use EntityManagerHelperTrait;
    use EmployeeServiceTrait;
    use UserRoleManagerTrait;

    private const PERSONAL_FIELD_LABELS = [
        'firstName' => 'First Name',
        'middleName' => 'Middle Name',
        'lastName' => 'Last Name',
        'employeeId' => 'Employee ID',
        'birthday' => 'Date of Birth',
        'bloodGroup' => 'Blood Group',
        'gender' => 'Gender',
        'maritalStatus' => 'Marital Status',
        'nationalityId' => 'Nationality',
    ];

    private const CONTACT_FIELD_LABELS = [
        'permStreet1' => 'Permanent Address Line 1',
        'permStreet2' => 'Permanent Address Line 2',
        'permZipCode' => 'Permanent Pin Code',
        'permCity' => 'Permanent City',
        'permProvince' => 'Permanent State',
        'permCountryCode' => 'Permanent Country',
        'permSameAsCurrent' => 'Current Address Same as Permanent',
        'street1' => 'Current Address Line 1',
        'street2' => 'Current Address Line 2',
        'zipCode' => 'Current Pin Code',
        'city' => 'Current City',
        'province' => 'Current State',
        'countryCode' => 'Current Country',
        'homeTelephone' => 'Home Phone',
        'workTelephone' => 'Work Phone',
        'mobile' => 'Mobile',
        'workEmail' => 'Work Email',
        'otherEmail' => 'Personal Email',
    ];

    /**
     * Check whether the logged-in user is an Admin reviewer (can approve/reject requests and edit directly).
     */
    public function isAdminUser(): bool
    {
        $user = $this->getUserRoleManager()->getUser();
        if ($user === null) {
            return false;
        }
        $role = $user->getUserRole();
        return $role->getId() === 1 || $role->getName() === 'Admin';
    }

    /**
     * Employees (ESS or custom roles updating their own profile) require Admin approval.
     */
    public function shouldRequireApproval(int $targetEmpNumber): bool
    {
        if ($this->isAdminUser()) {
            return false;
        }
        $authEmpNumber = $this->getAuthUser()->getEmpNumber();
        return $authEmpNumber !== null && (int)$authEmpNumber === $targetEmpNumber;
    }

    /**
     * Snapshot the Employee's current personal-details fields.
     */
    public function snapshotPersonalDetails(Employee $employee): array
    {
        return [
            'firstName' => $employee->getFirstName(),
            'middleName' => $employee->getMiddleName(),
            'lastName' => $employee->getLastName(),
            'employeeId' => $employee->getEmployeeId(),
            'birthday' => $employee->getBirthday() ? $employee->getBirthday()->format('Y-m-d') : null,
            'bloodGroup' => $employee->getBloodGroup(),
            'gender' => $employee->getGender(),
            'maritalStatus' => $employee->getMaritalStatus(),
            'nationalityId' => $employee->getNationality() ? $employee->getNationality()->getId() : null,
        ];
    }

    /**
     * Snapshot the Employee's current contact/address fields.
     */
    public function snapshotContactDetails(Employee $employee): array
    {
        return [
            'permStreet1' => $employee->getPermStreet1(),
            'permStreet2' => $employee->getPermStreet2(),
            'permZipCode' => $employee->getPermZipcode(),
            'permCity' => $employee->getPermCity(),
            'permProvince' => $employee->getPermProvince(),
            'permCountryCode' => $employee->getPermCountry(),
            'permSameAsCurrent' => $employee->isPermSameAsCurrent(),
            'street1' => $employee->getStreet1(),
            'street2' => $employee->getStreet2(),
            'zipCode' => $employee->getZipcode(),
            'city' => $employee->getCity(),
            'province' => $employee->getProvince(),
            'countryCode' => $employee->getCountry(),
            'homeTelephone' => $employee->getHomeTelephone(),
            'workTelephone' => $employee->getWorkTelephone(),
            'mobile' => $employee->getMobile(),
            'workEmail' => $employee->getWorkEmail(),
            'otherEmail' => $employee->getOtherEmail(),
        ];
    }

    /**
     * Create or update a PENDING update request for an employee section without mutating Employee.
     */
    public function submitRequest(
        Employee $employee,
        string $section,
        array $currentData,
        array $requestedData,
        ?int $requestedByUserId
    ): array {
        $em = $this->getEntityManager();
        $repo = $em->getRepository(EmpProfileUpdateRequest::class);

        $existing = $repo->findOneBy([
            'employee' => $employee,
            'section' => $section,
            'status' => EmpProfileUpdateRequest::STATUS_PENDING,
        ]);

        if ($existing instanceof EmpProfileUpdateRequest) {
            $request = $existing;
        } else {
            $request = new EmpProfileUpdateRequest();
            $request->setEmployee($employee);
            $request->setSection($section);
            $request->setStatus(EmpProfileUpdateRequest::STATUS_PENDING);
        }

        $request->setCurrentData(json_encode($currentData, JSON_UNESCAPED_UNICODE));
        $request->setRequestedData(json_encode($requestedData, JSON_UNESCAPED_UNICODE));
        $request->setRequestedBy($requestedByUserId);
        $request->setCreatedAt(new DateTime());
        $request->setReviewedBy(null);
        $request->setReviewedAt(null);
        $request->setReviewComment(null);

        $em->persist($request);
        $em->flush();

        return $this->formatRequestRow($this->fetchRequestRowById($request->getId()));
    }

    /**
     * List requests with optional filters.
     */
    public function getRequests(?string $status = null, ?int $empNumber = null, ?string $section = null): array
    {
        $conn = $this->getEntityManager()->getConnection();
        $conditions = [];
        $params = [];

        if ($status !== null && $status !== '' && $status !== 'ALL') {
            $conditions[] = 'r.status = ?';
            $params[] = $status;
        }
        if ($empNumber !== null) {
            $conditions[] = 'r.emp_number = ?';
            $params[] = $empNumber;
        }
        if ($section !== null && $section !== '') {
            $conditions[] = 'r.section = ?';
            $params[] = $section;
        }

        $where = empty($conditions) ? '' : 'WHERE ' . implode(' AND ', $conditions);
        $rows = $conn->fetchAllAssociative(
            "SELECT r.id, r.emp_number, r.section, r.current_data, r.requested_data, r.status,
                    r.requested_by, r.reviewed_by, r.review_comment, r.created_at, r.reviewed_at,
                    e.employee_id, e.emp_firstname, e.emp_middle_name, e.emp_lastname,
                    jt.job_title,
                    req_u.user_name AS requested_by_username,
                    rev_u.user_name AS reviewed_by_username
             FROM ohrm_emp_profile_update_request r
             INNER JOIN hs_hr_employee e ON e.emp_number = r.emp_number
             LEFT JOIN ohrm_job_title jt ON jt.id = e.job_title_code
             LEFT JOIN ohrm_user req_u ON req_u.id = r.requested_by
             LEFT JOIN ohrm_user rev_u ON rev_u.id = r.reviewed_by
             {$where}
             ORDER BY (r.status = 'PENDING') DESC, r.created_at DESC, r.id DESC",
            $params
        );

        return array_map([$this, 'formatRequestRow'], $rows);
    }

    public function getPendingCount(): int
    {
        $conn = $this->getEntityManager()->getConnection();
        return (int)$conn->fetchOne(
            "SELECT COUNT(*) FROM ohrm_emp_profile_update_request WHERE status = 'PENDING'"
        );
    }

    /**
     * Admin approves or rejects a pending profile update request.
     *
     * @throws BadRequestException
     */
    public function reviewRequest(int $id, string $action, int $reviewerUserId, ?string $comment = null): array
    {
        $em = $this->getEntityManager();
        /** @var EmpProfileUpdateRequest|null $request */
        $request = $em->getRepository(EmpProfileUpdateRequest::class)->find($id);
        if (!$request instanceof EmpProfileUpdateRequest) {
            throw new BadRequestException('Profile update request not found.');
        }
        if ($request->getStatus() !== EmpProfileUpdateRequest::STATUS_PENDING) {
            throw new BadRequestException('This request has already been reviewed.');
        }

        $this->beginTransaction();
        try {
            $employee = $request->getEmployee();
            $data = json_decode($request->getRequestedData(), true) ?: [];

            // The employee ID may have been taken by someone else after the request was submitted
            if ($action === 'APPROVE' && !empty($data['employeeId'])) {
                $owner = $em->getRepository(Employee::class)->findOneBy(['employeeId' => $data['employeeId']]);
                if ($owner instanceof Employee && $owner->getEmpNumber() !== $employee->getEmpNumber()) {
                    throw new BadRequestException('Employee ID is already used by another employee.');
                }
            }

            if ($action === 'APPROVE') {
                if ($request->getSection() === EmpProfileUpdateRequest::SECTION_PERSONAL) {
                    $this->applyPersonalDetails($employee, $data);
                    $this->getEmployeeService()->updateEmployeePersonalDetails($employee);
                } elseif ($request->getSection() === EmpProfileUpdateRequest::SECTION_CONTACT) {
                    $this->applyContactDetails($employee, $data);
                    $this->getEmployeeService()->saveEmployee($employee);
                }
                $request->setStatus(EmpProfileUpdateRequest::STATUS_APPROVED);
            } else {
                $request->setStatus(EmpProfileUpdateRequest::STATUS_REJECTED);
            }

            $request->setReviewedBy($reviewerUserId);
            $request->setReviewedAt(new DateTime());
            $request->setReviewComment($comment !== null && trim($comment) !== '' ? trim($comment) : null);

            $em->persist($request);
            $em->flush();
            $this->commitTransaction();

            return $this->formatRequestRow($this->fetchRequestRowById($request->getId()));
        } catch (Throwable $e) {
            $this->rollBackTransaction();
            throw $e;
        }
    }

    private function applyPersonalDetails(Employee $employee, array $data): void
    {
        if (array_key_exists('firstName', $data) && $data['firstName'] !== null && $data['firstName'] !== '') {
            $employee->setFirstName((string)$data['firstName']);
        }
        if (array_key_exists('middleName', $data)) {
            $employee->setMiddleName((string)($data['middleName'] ?? ''));
        }
        if (array_key_exists('lastName', $data) && $data['lastName'] !== null && $data['lastName'] !== '') {
            $employee->setLastName((string)$data['lastName']);
        }
        if (array_key_exists('employeeId', $data)) {
            $employee->setEmployeeId($data['employeeId'] !== '' ? $data['employeeId'] : null);
        }
        if (array_key_exists('birthday', $data)) {
            $employee->setBirthday(!empty($data['birthday']) ? new DateTime((string)$data['birthday']) : null);
        }
        if (array_key_exists('bloodGroup', $data)) {
            $employee->setBloodGroup(!empty($data['bloodGroup']) ? (string)$data['bloodGroup'] : null);
        }
        if (array_key_exists('gender', $data)) {
            $employee->setGender($data['gender'] !== null && $data['gender'] !== '' ? (string)$data['gender'] : null);
        }
        if (array_key_exists('maritalStatus', $data)) {
            $employee->setMaritalStatus((string)($data['maritalStatus'] ?? ''));
        }
        if (array_key_exists('nationalityId', $data)) {
            $natId = !empty($data['nationalityId']) ? (int)$data['nationalityId'] : null;
            $employee->getDecorator()->setNationality($natId);
        }
    }

    private function applyContactDetails(Employee $employee, array $data): void
    {
        $employee->setPermStreet1($data['permStreet1'] ?? null);
        $employee->setPermStreet2($data['permStreet2'] ?? null);
        $employee->setPermZipcode($data['permZipCode'] ?? null);
        $employee->setPermCity($data['permCity'] ?? null);
        $employee->setPermProvince($data['permProvince'] ?? null);
        $employee->setPermCountry($data['permCountryCode'] ?? null);
        $employee->setPermSameAsCurrent(!empty($data['permSameAsCurrent']));
        $employee->setStreet1($data['street1'] ?? null);
        $employee->setStreet2($data['street2'] ?? null);
        $employee->setZipcode($data['zipCode'] ?? null);
        $employee->setCity($data['city'] ?? null);
        $employee->setProvince($data['province'] ?? null);
        $employee->setCountry($data['countryCode'] ?? null);
        $employee->setHomeTelephone($data['homeTelephone'] ?? null);
        $employee->setWorkTelephone($data['workTelephone'] ?? null);
        $employee->setMobile($data['mobile'] ?? null);
        $employee->setWorkEmail($data['workEmail'] ?? null);
        $employee->setOtherEmail($data['otherEmail'] ?? null);
    }

    private function fetchRequestRowById(int $id): array
    {
        $conn = $this->getEntityManager()->getConnection();
        return $conn->fetchAssociative(
            'SELECT r.id, r.emp_number, r.section, r.current_data, r.requested_data, r.status,
                    r.requested_by, r.reviewed_by, r.review_comment, r.created_at, r.reviewed_at,
                    e.employee_id, e.emp_firstname, e.emp_middle_name, e.emp_lastname,
                    jt.job_title,
                    req_u.user_name AS requested_by_username,
                    rev_u.user_name AS reviewed_by_username
             FROM ohrm_emp_profile_update_request r
             INNER JOIN hs_hr_employee e ON e.emp_number = r.emp_number
             LEFT JOIN ohrm_job_title jt ON jt.id = e.job_title_code
             LEFT JOIN ohrm_user req_u ON req_u.id = r.requested_by
             LEFT JOIN ohrm_user rev_u ON rev_u.id = r.reviewed_by
             WHERE r.id = ?',
            [$id]
        ) ?: [];
    }

    private function formatRequestRow(array $row): array
    {
        $section = (string)($row['section'] ?? EmpProfileUpdateRequest::SECTION_PERSONAL);
        $currentData = json_decode((string)($row['current_data'] ?? '{}'), true) ?: [];
        $requestedData = json_decode((string)($row['requested_data'] ?? '{}'), true) ?: [];
        $labels = $section === EmpProfileUpdateRequest::SECTION_CONTACT
            ? self::CONTACT_FIELD_LABELS
            : self::PERSONAL_FIELD_LABELS;

        $natMap = null;
        $countryMap = null;
        $changes = [];

        foreach ($labels as $field => $label) {
            $oldRaw = $currentData[$field] ?? null;
            $newRaw = $requestedData[$field] ?? null;
            if ($this->normalizeCompareValue($oldRaw) === $this->normalizeCompareValue($newRaw)) {
                continue;
            }
            $changes[] = [
                'field' => $field,
                'label' => $label,
                'oldValue' => $this->formatDisplayValue($field, $oldRaw, $natMap, $countryMap),
                'newValue' => $this->formatDisplayValue($field, $newRaw, $natMap, $countryMap),
            ];
        }

        $nameParts = array_filter([
            $row['emp_firstname'] ?? '',
            $row['emp_middle_name'] ?? '',
            $row['emp_lastname'] ?? '',
        ], static fn ($v) => trim((string)$v) !== '');

        return [
            'id' => (int)$row['id'],
            'empNumber' => (int)$row['emp_number'],
            'employeeId' => $row['employee_id'] ?? '',
            'employeeName' => implode(' ', $nameParts),
            'jobTitle' => $row['job_title'] ?? '',
            'section' => $section,
            'sectionLabel' => $section === EmpProfileUpdateRequest::SECTION_CONTACT
                ? 'Address & Contact'
                : 'Personal Details',
            'status' => (string)$row['status'],
            'changes' => $changes,
            'currentData' => $currentData,
            'requestedData' => $requestedData,
            'requestedByName' => $row['requested_by_username'] ?? '',
            'reviewedByName' => $row['reviewed_by_username'] ?? '',
            'reviewComment' => $row['review_comment'] ?? null,
            'createdAt' => $row['created_at'] ?? null,
            'reviewedAt' => $row['reviewed_at'] ?? null,
        ];
    }

    private function normalizeCompareValue($value): string
    {
        if (is_bool($value)) {
            return $value ? '1' : '0';
        }
        if ($value === null) {
            return '';
        }
        return trim((string)$value);
    }

    private function formatDisplayValue(string $field, $value, ?array &$natMap, ?array &$countryMap): string
    {
        if ($field === 'permSameAsCurrent') {
            return !empty($value) ? 'Yes' : 'No';
        }
        if ($value === null || trim((string)$value) === '') {
            return '—';
        }
        if ($field === 'gender') {
            return (string)$value === '1' ? 'Male' : ((string)$value === '2' ? 'Female' : (string)$value);
        }
        if ($field === 'nationalityId') {
            if ($natMap === null) {
                $natMap = [];
                foreach ($this->getEntityManager()->getRepository(Nationality::class)->findAll() as $nat) {
                    $natMap[(string)$nat->getId()] = $nat->getName();
                }
            }
            return $natMap[(string)$value] ?? (string)$value;
        }
        if ($field === 'countryCode' || $field === 'permCountryCode') {
            if ($countryMap === null) {
                $countryMap = [];
                foreach ($this->getEntityManager()->getRepository(Country::class)->findAll() as $c) {
                    $countryMap[(string)$c->getCountryCode()] = $c->getCountryName();
                }
            }
            return $countryMap[(string)$value] ?? (string)$value;
        }
        return (string)$value;
    }
}
