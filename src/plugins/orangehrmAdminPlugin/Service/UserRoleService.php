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

namespace OrangeHRM\Admin\Service;

use DateTime;
use Doctrine\DBAL\Connection;
use OrangeHRM\Admin\Traits\Service\UserServiceTrait;
use OrangeHRM\Core\Traits\ORM\EntityManagerHelperTrait;
use OrangeHRM\Core\Traits\Service\MenuServiceTrait;
use OrangeHRM\Entity\UserRole;
use Throwable;

class UserRoleService
{
    use EntityManagerHelperTrait;
    use MenuServiceTrait;
    use UserServiceTrait;

    public const CONFIGURABLE_MODULES = [
        ['id' => 'admin', 'label' => 'Admin & Config (Roles, Job, Organization, Branding)'],
        ['id' => 'pim', 'label' => 'Employee Details (Employees, Reporting Methods)'],
        ['id' => 'leave', 'label' => 'Leave (Dashboard, Entitlements, Configure)'],
        ['id' => 'time', 'label' => 'Time sheet (Master List, Projects, Attendance)'],
        ['id' => 'documents', 'label' => 'Documents (Manage Documents, Approvals)'],
        ['id' => 'punchReport', 'label' => 'Punch Report (Daily Punch Report)'],
        ['id' => 'self', 'label' => 'Self-Service (My Info, Apply Leave, Punch In/Out, My Documents)'],
    ];

    /**
     * Admin-only APIs of the base modules (auth, dashboard, ...) that custom roles must never inherit.
     */
    private const ADMIN_ONLY_BASE_APIS = [
        'OrangeHRM\\OpenidAuthentication\\Api\\ProviderAPI',
        'OrangeHRM\\Dashboard\\Api\\AdminAttendanceMonitorAPI',
        'OrangeHRM\\Dashboard\\Api\\EmployeeOnLeaveTodayConfigAPI',
    ];

    /**
     * Screen-level permission definitions grouped by configurable module.
     * Each entry defines the screen key, display label, DB screen action URLs,
     * mapped API classes, and default landing action.
     */
    public const CONFIGURABLE_SCREENS = [
        'admin:users' => [
            'module' => 'admin',
            'label' => 'Users',
            'description' => 'View, add, edit, and delete system users',
            'screens' => [
                ['admin', 'viewSystemUsers'],
                ['admin', 'saveSystemUser'],
                ['admin', 'deleteSystemUsers'],
            ],
            'apis' => [
                'OrangeHRM\\Admin\\Api\\UserAPI',
                'OrangeHRM\\Admin\\Api\\ValidationUserNameAPI',
            ],
            'uiDataGroups' => ['auth_admin_verify'],
            'defaultAction' => 'admin/viewSystemUsers',
            'needsEmployeeLookup' => true,
        ],
        'admin:user_roles' => [
            'module' => 'admin',
            'label' => 'User Roles',
            'description' => 'Create, edit, and delete custom roles',
            'screens' => [
                ['admin', 'viewUserRoles'],
            ],
            'apis' => [
                'OrangeHRM\\Admin\\Api\\UserRoleAPI',
            ],
            'uiDataGroups' => [],
            'defaultAction' => 'admin/viewUserRoles',
            'needsEmployeeLookup' => false,
        ],
        'admin:job_titles' => [
            'module' => 'admin',
            'label' => 'Job Titles',
            'description' => 'Manage job titles and specifications',
            'screens' => [
                ['admin', 'viewJobTitleList'],
                ['admin', 'saveJobTitle'],
                ['admin', 'deleteJobTitle'],
            ],
            'apis' => [
                'OrangeHRM\\Admin\\Api\\JobTitleAPI',
                'OrangeHRM\\Admin\\Api\\JobSpecificationAPI',
            ],
            'uiDataGroups' => ['job_titles'],
            'defaultAction' => 'admin/viewJobTitleList',
            'needsEmployeeLookup' => false,
        ],
        'admin:employment_status' => [
            'module' => 'admin',
            'label' => 'Employment Status',
            'description' => 'Manage employment status types',
            'screens' => [
                ['admin', 'employmentStatus'],
                ['admin', 'saveEmploymentStatus'],
            ],
            'apis' => [
                'OrangeHRM\\Admin\\Api\\EmploymentStatusAPI',
            ],
            'uiDataGroups' => [],
            'defaultAction' => 'admin/employmentStatus',
            'needsEmployeeLookup' => false,
        ],
        'admin:org_info' => [
            'module' => 'admin',
            'label' => 'General Information',
            'description' => 'View and edit organization details',
            'screens' => [
                ['admin', 'viewOrganizationGeneralInformation'],
            ],
            'apis' => [
                'OrangeHRM\\Admin\\Api\\OrganizationAPI',
            ],
            'uiDataGroups' => [],
            'defaultAction' => 'admin/viewOrganizationGeneralInformation',
            'needsEmployeeLookup' => false,
        ],
        'admin:locations' => [
            'module' => 'admin',
            'label' => 'Locations',
            'description' => 'Manage company office locations',
            'screens' => [
                ['admin', 'viewLocations'],
                ['admin', 'saveLocation'],
            ],
            'apis' => [
                'OrangeHRM\\Admin\\Api\\LocationAPI',
            ],
            'uiDataGroups' => ['locations'],
            'defaultAction' => 'admin/viewLocations',
            'needsEmployeeLookup' => false,
        ],
        'admin:branding' => [
            'module' => 'admin',
            'label' => 'Corporate Branding',
            'description' => 'Customize theme colors and logo',
            'screens' => [
                ['admin', 'addTheme'],
                ['admin', 'theme'],
            ],
            'apis' => [
                'OrangeHRM\\CorporateBranding\\Api\\ThemeAPI',
                'OrangeHRM\\CorporateBranding\\Api\\PreviewThemeAPI',
            ],
            'uiDataGroups' => [],
            'defaultAction' => 'admin/addTheme',
            'needsEmployeeLookup' => false,
        ],
        'pim:employee_list' => [
            'module' => 'pim',
            'label' => 'Employee List & Profiles',
            'description' => 'View, add, edit, and manage employee records',
            'screens' => [
                ['pim', 'viewEmployeeList'],
                ['pim', 'addEmployee'],
                ['pim', 'deleteEmployees'],
                ['pim', 'viewPersonalDetails'],
                ['pim', 'contactDetails'],
                ['pim', 'viewEmergencyContacts'],
                ['pim', 'viewDependents'],
                ['pim', 'viewImmigration'],
                ['pim', 'viewJobDetails'],
                ['pim', 'viewSalaryList'],
                ['pim', 'viewUsTaxExemptions'],
                ['pim', 'viewReportToDetails'],
                ['pim', 'viewQualifications'],
                ['pim', 'viewMemberships'],
                ['pim', 'viewPhotograph'],
                ['pim', 'terminateEmployement'],
            ],
            'apis' => [
                'OrangeHRM\\Pim\\Api\\EmployeeAPI',
                'OrangeHRM\\Pim\\Api\\EmployeeCountAPI',
                'OrangeHRM\\Pim\\Api\\EmployeePersonalDetailAPI',
                'OrangeHRM\\Pim\\Api\\EmployeeContactDetailsAPI',
                'OrangeHRM\\Pim\\Api\\EmpEmergencyContactAPI',
                'OrangeHRM\\Pim\\Api\\EmployeeDependentAPI',
                'OrangeHRM\\Pim\\Api\\EmployeeImmigrationRecordAPI',
                'OrangeHRM\\Pim\\Api\\EmployeeJobDetailAPI',
                'OrangeHRM\\Pim\\Api\\EmployeeSalaryComponentAPI',
                'OrangeHRM\\Pim\\Api\\EmpUsTaxExemptionAPI',
                'OrangeHRM\\Pim\\Api\\EmployeeSupervisorAPI',
                'OrangeHRM\\Pim\\Api\\EmployeeSubordinateAPI',
                'OrangeHRM\\Pim\\Api\\EmployeeAllowedReportToEmployeeAPI',
                'OrangeHRM\\Pim\\Api\\EmployeeWorkExperienceAPI',
                'OrangeHRM\\Pim\\Api\\EmployeeEducationAPI',
                'OrangeHRM\\Pim\\Api\\EmployeeSkillAPI',
                'OrangeHRM\\Pim\\Api\\EmployeeLanguageAPI',
                'OrangeHRM\\Pim\\Api\\EmployeeLicenseAPI',
                'OrangeHRM\\Pim\\Api\\EmployeeAllowedSkillAPI',
                'OrangeHRM\\Pim\\Api\\EmployeeAllowedLanguageAPI',
                'OrangeHRM\\Pim\\Api\\EmployeeAllowedLicenseAPI',
                'OrangeHRM\\Pim\\Api\\EmployeeMembershipAPI',
                'OrangeHRM\\Pim\\Api\\EmployeePictureAPI',
                'OrangeHRM\\Pim\\Api\\EmployeeAttachmentAPI',
                'OrangeHRM\\Pim\\Api\\EmploymentContractAPI',
                'OrangeHRM\\Pim\\Api\\EmployeeCustomFieldAPI',
                'OrangeHRM\\Pim\\Api\\EmployeeTerminationAPI',
                'OrangeHRM\\Pim\\Api\\EmployeeWorkShiftAPI',
                'OrangeHRM\\Pim\\Api\\ValidationEmployeeEmailAPI',
                'OrangeHRM\\Pim\\Api\\ValidationEmployeeOtherEmailAPI',
                'OrangeHRM\\Pim\\Api\\ProfileUpdateRequestAPI',
            ],
            'uiDataGroups' => [
                'personal_information', 'personal_attachment', 'personal_custom_fields', 'personal_sensitive_information',
                'contact_details', 'contact_attachment', 'contact_custom_fields',
                'emergency_contacts', 'emergency_attachment', 'emergency_custom_fields',
                'dependents', 'dependents_attachment', 'dependents_custom_fields',
                'immigration', 'immigration_attachment', 'immigration_custom_fields',
                'job_details', 'job_attachment', 'job_custom_fields',
                'salary_details', 'salary_attachment', 'salary_custom_fields',
                'tax_exemptions', 'tax_attachment', 'tax_custom_fields',
                'supervisor', 'subordinates', 'report-to_attachment', 'report-to_custom_fields',
                'qualification_work', 'qualification_education', 'qualification_skills',
                'qualification_languages', 'qualification_license', 'qualifications_attachment', 'qualifications_custom_fields',
                'membership', 'membership_attachment', 'membership_custom_fields',
                'photograph',
            ],
            'defaultAction' => 'pim/viewEmployeeList',
            'needsEmployeeLookup' => true,
        ],
        'pim:reporting_methods' => [
            'module' => 'pim',
            'label' => 'Reporting Methods',
            'description' => 'Configure reporting hierarchy methods',
            'screens' => [
                ['pim', 'viewReportingMethods'],
                ['pim', 'saveReportingMethod'],
            ],
            'apis' => [
                'OrangeHRM\\Pim\\Api\\ReportingMethodConfigurationAPI',
            ],
            'uiDataGroups' => [],
            'defaultAction' => 'pim/viewReportingMethods',
            'needsEmployeeLookup' => false,
        ],
        'leave:leave_list' => [
            'module' => 'leave',
            'label' => 'Leave List & Approvals',
            'description' => 'View, approve, reject, and cancel employee leave',
            'screens' => [
                ['leave', 'viewLeaveList'],
                ['leave', 'viewLeaveRequest'],
                ['leave', 'changeLeaveStatus'],
                ['leave', 'viewLeaveSummary'],
            ],
            'apis' => [
                'OrangeHRM\\Leave\\Api\\EmployeeLeaveRequestAPI',
                'OrangeHRM\\Leave\\Api\\EmployeeBulkLeaveRequestAPI',
                'OrangeHRM\\Leave\\Api\\EmployeeLeaveAPI',
                'OrangeHRM\\Leave\\Api\\LeaveRequestCommentAPI',
                'OrangeHRM\\Leave\\Api\\LeaveAPI',
                'OrangeHRM\\Leave\\Api\\BulkLeaveAPI',
                'OrangeHRM\\Leave\\Api\\LeaveCommentAPI',
                'OrangeHRM\\Leave\\Api\\LeaveTypeAPI',
                'OrangeHRM\\Leave\\Api\\LeavePeriodAPI',
                'OrangeHRM\\Leave\\Api\\WorkWeekAPI',
                'OrangeHRM\\Leave\\Api\\HolidayAPI',
            ],
            'uiDataGroups' => ['leave_list', 'leave_list_comments'],
            'defaultAction' => 'leave/viewLeaveList',
            'needsEmployeeLookup' => true,
        ],
        'leave:assign_leave' => [
            'module' => 'leave',
            'label' => 'Assign Leave',
            'description' => 'Assign leave directly to employees',
            'screens' => [
                ['leave', 'assignLeave'],
            ],
            'apis' => [
                'OrangeHRM\\Leave\\Api\\EmployeeLeaveRequestAPI',
                'OrangeHRM\\Leave\\Api\\EmployeeLeaveBalanceAPI',
                'OrangeHRM\\Leave\\Api\\LeaveTypeAPI',
                'OrangeHRM\\Leave\\Api\\LeavePeriodAPI',
                'OrangeHRM\\Leave\\Api\\WorkWeekAPI',
                'OrangeHRM\\Leave\\Api\\HolidayAPI',
                'OrangeHRM\\Leave\\Api\\EligibleLeaveTypeAPI',
                'OrangeHRM\\Leave\\Api\\LeaveBalanceAPI',
                'OrangeHRM\\Leave\\Api\\LeaveOverlapAPI',
                'OrangeHRM\\Pim\\Api\\EmployeeWorkShiftAPI',
            ],
            'uiDataGroups' => [],
            'defaultAction' => 'leave/assignLeave',
            'needsEmployeeLookup' => true,
        ],
        'leave:entitlements' => [
            'module' => 'leave',
            'label' => 'Employee Entitlements',
            'description' => 'Add and manage employee leave balances',
            'screens' => [
                ['leave', 'viewLeaveEntitlements'],
                ['leave', 'addLeaveEntitlement'],
                ['leave', 'editLeaveEntitlement'],
                ['leave', 'saveLeaveEntitlements'],
                ['leave', 'deleteLeaveEntitlements'],
            ],
            'apis' => [
                'OrangeHRM\\Leave\\Api\\EmployeeLeaveEntitlementAPI',
                'OrangeHRM\\Leave\\Api\\LeaveEntitlementAPI',
                'OrangeHRM\\Leave\\Api\\ValidationLeaveEntitlementValueAPI',
                'OrangeHRM\\Leave\\Api\\LeaveTypeAPI',
                'OrangeHRM\\Leave\\Api\\LeavePeriodAPI',
            ],
            'uiDataGroups' => ['leave_entitlements'],
            'defaultAction' => 'leave/viewLeaveEntitlements',
            'needsEmployeeLookup' => true,
        ],
        'leave:reports' => [
            'module' => 'leave',
            'label' => 'Leave Reports',
            'description' => 'View leave entitlement & usage reports',
            'screens' => [
                ['leave', 'viewLeaveBalanceReport'],
            ],
            'apis' => [
                'OrangeHRM\\Leave\\Api\\LeaveReportAPI',
                'OrangeHRM\\Leave\\Api\\LeaveReportDataAPI',
                'OrangeHRM\\Leave\\Api\\LeaveDashboardAPI',
                'OrangeHRM\\Leave\\Api\\LeaveTypeAPI',
                'OrangeHRM\\Leave\\Api\\LeavePeriodAPI',
            ],
            'uiDataGroups' => [
                'leave_entitlements_usage_report',
                'leave_report_employee_leave_entitlements_and_usage',
                'leave_report_leave_type_leave_entitlements_and_usage',
            ],
            'defaultAction' => 'leave/viewLeaveBalanceReport',
            'needsEmployeeLookup' => true,
        ],
        'leave:configure' => [
            'module' => 'leave',
            'label' => 'Configure Leave',
            'description' => 'Leave Period, Leave Types, Work Week, and Holidays',
            'screens' => [
                ['leave', 'defineLeavePeriod'],
                ['leave', 'leaveTypeList'],
                ['leave', 'defineLeaveType'],
                ['leave', 'undeleteLeaveType'],
                ['leave', 'deleteLeaveType'],
                ['leave', 'defineWorkWeek'],
                ['leave', 'viewHolidayList'],
                ['leave', 'defineHoliday'],
                ['leave', 'saveHolidays'],
                ['leave', 'deleteHoliday'],
            ],
            'apis' => [
                'OrangeHRM\\Leave\\Api\\LeavePeriodAPI',
                'OrangeHRM\\Leave\\Api\\LeaveTypeAPI',
                'OrangeHRM\\Leave\\Api\\WorkWeekAPI',
                'OrangeHRM\\Leave\\Api\\HolidayAPI',
            ],
            'uiDataGroups' => ['holidays', 'work_week', 'leave_period', 'leave_types'],
            'defaultAction' => 'leave/leaveTypeList',
            'needsEmployeeLookup' => false,
        ],
        'time:timesheets' => [
            'module' => 'time',
            'label' => 'Employee Timesheets',
            'description' => 'View and approve employee timesheets',
            'screens' => [
                ['time', 'viewEmployeeTimesheet'],
                ['time', 'viewTimesheet'],
                ['time', 'editTimesheet'],
                ['time', 'defineTimesheetPeriod'],
            ],
            'apis' => [
                'OrangeHRM\\Time\\Api\\EmployeeTimesheetAPI',
                'OrangeHRM\\Time\\Api\\EmployeeTimesheetItemAPI',
                'OrangeHRM\\Time\\Api\\EmployeeTimesheetListAPI',
                'OrangeHRM\\Time\\Api\\TimeSheetMasterAPI',
                'OrangeHRM\\Time\\Api\\DefaultTimesheetAPI',
                'OrangeHRM\\Time\\Api\\TimeConfigPeriodAPI',
                'OrangeHRM\\Time\\Api\\TimesheetActionLogAPI',
                'OrangeHRM\\Time\\Api\\TimesheetCommentAPI',
                'OrangeHRM\\Time\\Api\\TimesheetTimeFormatAPI',
            ],
            'uiDataGroups' => ['time_employee_timesheets'],
            'defaultAction' => 'time/viewEmployeeTimesheet',
            'needsEmployeeLookup' => true,
        ],
        'time:attendance' => [
            'module' => 'time',
            'label' => 'Employee Attendance',
            'description' => 'View/edit employee punch records and attendance config',
            'screens' => [
                ['attendance', 'viewAttendanceRecord'],
                ['attendance', 'editEmployeeAttendanceRecord'],
                ['attendance', 'proxyPunchInPunchOut'],
                ['attendance', 'configure'],
            ],
            'apis' => [
                'OrangeHRM\\Attendance\\Api\\EmployeeAttendanceRecordAPI',
                'OrangeHRM\\Attendance\\Api\\AttendanceRecordAPI',
                'OrangeHRM\\Attendance\\Api\\EmployeeAttendanceSummaryAPI',
                'OrangeHRM\\Attendance\\Api\\AttendanceConfigurationAPI',
                'OrangeHRM\\Attendance\\Api\\MyAttendanceRecordAPI',
                'OrangeHRM\\Attendance\\Api\\AttendancePunchInRecordOverlapAPI',
                'OrangeHRM\\Attendance\\Api\\AttendancePunchOutRecordOverlapAPI',
                'OrangeHRM\\Attendance\\Api\\CurrentDateTimeAPI',
                'OrangeHRM\\Attendance\\Api\\TimezonesAPI',
            ],
            'uiDataGroups' => ['attendance_configuration', 'attendance_records', 'attendance_summary'],
            'defaultAction' => 'attendance/viewAttendanceRecord',
            'needsEmployeeLookup' => true,
        ],
        'time:projects' => [
            'module' => 'time',
            'label' => 'Customers & Projects',
            'description' => 'Manage customers, projects, and activities',
            'screens' => [
                ['time', 'viewCustomers'],
                ['time', 'addCustomer'],
                ['time', 'viewProjects'],
                ['time', 'saveProject'],
                ['admin', 'addProjectActivity'],
                ['admin', 'deleteCustomer'],
                ['admin', 'deleteProject'],
                ['admin', 'deleteProjectActivity'],
            ],
            'apis' => [
                'OrangeHRM\\Time\\Api\\CustomerAPI',
                'OrangeHRM\\Time\\Api\\ProjectAPI',
                'OrangeHRM\\Time\\Api\\ProjectActivityAPI',
                'OrangeHRM\\Time\\Api\\ProjectAdminAPI',
                'OrangeHRM\\Time\\Api\\CopyProjectActivityAPI',
                'OrangeHRM\\Time\\Api\\ValidateProjectNameAPI',
                'OrangeHRM\\Time\\Api\\ValidationCustomerNameAPI',
                'OrangeHRM\\Time\\Api\\ValidationProjectActivityNameAPI',
                'OrangeHRM\\Time\\Api\\TimesheetProjectActivityUniqueValidationAPI',
            ],
            'uiDataGroups' => ['time_customers', 'time_projects', 'time_project_activities'],
            'defaultAction' => 'time/viewProjects',
            'needsEmployeeLookup' => true,
        ],
        'time:reports' => [
            'module' => 'time',
            'label' => 'Time & Attendance Reports',
            'description' => 'View project, employee time, and attendance summary reports',
            'screens' => [
                ['time', 'displayProjectReportCriteria'],
                ['time', 'displayEmployeeReportCriteria'],
                ['time', 'displayAttendanceSummaryReportCriteria'],
                ['time', 'displayAttendanceSummaryReport'],
                ['time', 'displayProjectActivityDetailsReport'],
            ],
            'apis' => [
                'OrangeHRM\\Time\\Api\\TimeReportAPI',
                'OrangeHRM\\Time\\Api\\TimeReportDataAPI',
            ],
            'uiDataGroups' => ['time_employee_reports', 'time_project_reports', 'attendance_summary'],
            'defaultAction' => 'time/displayEmployeeReportCriteria',
            'needsEmployeeLookup' => true,
        ],
        'punchReport:daily_punch' => [
            'module' => 'punchReport',
            'label' => 'Daily Punch Report',
            'description' => 'View daily punch in/out report across employees',
            'screens' => [
                ['punchReport', 'viewDailyPunchReport'],
            ],
            'apis' => [
                'OrangeHRM\\Attendance\\Api\\DailyPunchReportAPI',
                'OrangeHRM\\Attendance\\Api\\EmployeeAttendanceSummaryAPI',
                'OrangeHRM\\Time\\Api\\TimeReportAPI',
                'OrangeHRM\\Time\\Api\\TimeReportDataAPI',
            ],
            'uiDataGroups' => ['attendance_summary'],
            'defaultAction' => 'punchReport/viewDailyPunchReport',
            'needsEmployeeLookup' => true,
        ],
        'documents:manage_documents' => [
            'module' => 'documents',
            'label' => 'Manage Documents & Approvals',
            'description' => 'Upload, manage, and track document acknowledgments',
            'screens' => [
                ['documents', 'viewDocuments'],
                ['documents', 'viewDocument'],
                ['documents', 'download'],
            ],
            'apis' => [
                'OrangeHRM\\Documents\\Api\\DocumentAPI',
                'OrangeHRM\\Documents\\Api\\DocumentCategoryAPI',
                'OrangeHRM\\Documents\\Api\\DocumentApprovalsAPI',
            ],
            'uiDataGroups' => [],
            'defaultAction' => 'documents/viewDocuments',
            'needsEmployeeLookup' => true,
        ],
        'self:my_info' => [
            'module' => 'self',
            'sourceRoleId' => 2,
            'label' => 'My Info',
            'description' => 'View and update own personal, contact, and qualification details',
            'screens' => [
                ['pim', 'viewMyDetails'],
                ['pim', 'viewPersonalDetails'],
                ['pim', 'contactDetails'],
                ['pim', 'viewEmergencyContacts'],
                ['pim', 'viewDependents'],
                ['pim', 'viewJobDetails'],
                ['pim', 'viewReportToDetails'],
                ['pim', 'viewQualifications'],
                ['pim', 'viewPhotograph'],
            ],
            'apis' => [
                'OrangeHRM\\Pim\\Api\\EmployeePersonalDetailAPI',
                'OrangeHRM\\Pim\\Api\\EmployeeContactDetailsAPI',
                'OrangeHRM\\Pim\\Api\\EmpEmergencyContactAPI',
                'OrangeHRM\\Pim\\Api\\EmployeeDependentAPI',
                'OrangeHRM\\Pim\\Api\\EmployeeJobDetailAPI',
                'OrangeHRM\\Pim\\Api\\EmployeeSupervisorAPI',
                'OrangeHRM\\Pim\\Api\\EmployeeSubordinateAPI',
                'OrangeHRM\\Pim\\Api\\EmployeeWorkExperienceAPI',
                'OrangeHRM\\Pim\\Api\\EmployeeEducationAPI',
                'OrangeHRM\\Pim\\Api\\EmployeeSkillAPI',
                'OrangeHRM\\Pim\\Api\\EmployeeLanguageAPI',
                'OrangeHRM\\Pim\\Api\\EmployeeLicenseAPI',
                'OrangeHRM\\Pim\\Api\\EmployeeAllowedSkillAPI',
                'OrangeHRM\\Pim\\Api\\EmployeeAllowedLanguageAPI',
                'OrangeHRM\\Pim\\Api\\EmployeeAllowedLicenseAPI',
                'OrangeHRM\\Pim\\Api\\EmployeeAllowedReportToEmployeeAPI',
                'OrangeHRM\\Pim\\Api\\EmployeePictureAPI',
                'OrangeHRM\\Pim\\Api\\EmployeeAttachmentAPI',
                'OrangeHRM\\Pim\\Api\\EmployeeCustomFieldAPI',
                'OrangeHRM\\Pim\\Api\\EmploymentContractAPI',
                'OrangeHRM\\Pim\\Api\\EmployeeTerminationAPI',
                'OrangeHRM\\Pim\\Api\\EmployeeAPI',
                'OrangeHRM\\Pim\\Api\\MyInfoAPI',
                'OrangeHRM\\Pim\\Api\\ValidationEmployeeEmailAPI',
                'OrangeHRM\\Pim\\Api\\ValidationEmployeeOtherEmailAPI',
                'OrangeHRM\\Pim\\Api\\ProfileUpdateRequestAPI',
            ],
            'uiDataGroups' => [
                'personal_information',
                'personal_attachment',
                'personal_custom_fields',
                'personal_sensitive_information',
                'contact_details',
                'contact_attachment',
                'contact_custom_fields',
                'emergency_contacts',
                'emergency_attachment',
                'emergency_custom_fields',
                'dependents',
                'dependents_attachment',
                'dependents_custom_fields',
                'job_details',
                'job_attachment',
                'job_custom_fields',
                'supervisor',
                'subordinates',
                'report-to_attachment',
                'report-to_custom_fields',
                'qualification_work',
                'qualification_education',
                'qualification_skills',
                'qualification_languages',
                'qualification_license',
                'qualifications_attachment',
                'qualifications_custom_fields',
                'photograph',
            ],
            'defaultAction' => 'pim/viewMyDetails',
            'moduleDefault' => ['pim', 'pim/viewMyDetails'],
            'needsEmployeeLookup' => false,
        ],
        'self:leave' => [
            'module' => 'self',
            'sourceRoleId' => 2,
            'label' => 'Apply & My Leave',
            'description' => 'Apply for leave, view own leave history, and check balances',
            'screens' => [
                ['leave', 'applyLeave'],
                ['leave', 'viewMyLeaveList'],
                ['leave', 'viewMyLeaveEntitlements'],
                ['leave', 'viewMyLeaveBalanceReport'],
                ['leave', 'viewLeaveRequest'],
                ['leave', 'changeLeaveStatus'],
                ['leave', 'viewLeaveSummary'],
                ['leave', 'viewLeaveModule'],
            ],
            'apis' => [
                'OrangeHRM\\Leave\\Api\\EligibleLeaveTypeAPI',
                'OrangeHRM\\Leave\\Api\\MyLeaveRequestAPI',
                'OrangeHRM\\Leave\\Api\\LeaveAPI',
                'OrangeHRM\\Leave\\Api\\LeaveBalanceAPI',
                'OrangeHRM\\Leave\\Api\\LeaveCommentAPI',
                'OrangeHRM\\Leave\\Api\\LeaveEntitlementAPI',
                'OrangeHRM\\Leave\\Api\\LeaveOverlapAPI',
                'OrangeHRM\\Leave\\Api\\LeaveRequestCommentAPI',
                'OrangeHRM\\Leave\\Api\\LeavePeriodAPI',
                'OrangeHRM\\Leave\\Api\\WorkWeekAPI',
                'OrangeHRM\\Leave\\Api\\HolidayAPI',
            ],
            'uiDataGroups' => [
                'leave_list',
                'leave_entitlements',
                'leave_entitlements_usage_report',
                'leave_report_my_leave_entitlements_and_usage',
            ],
            'defaultAction' => 'leave/applyLeave',
            'moduleDefault' => ['leave', 'leave/applyLeave'],
            'needsEmployeeLookup' => false,
        ],
        'self:time' => [
            'module' => 'self',
            'sourceRoleId' => 2,
            'label' => 'My Timesheets & Punch In/Out',
            'description' => 'Punch in/out, view own attendance, and submit timesheets',
            'screens' => [
                ['time', 'viewMyTimesheet'],
                ['time', 'editTimesheet'],
                ['attendance', 'punchIn'],
                ['attendance', 'punchOut'],
                ['attendance', 'viewMyAttendanceRecord'],
                ['attendance', 'editAttendanceRecord'],
                ['time', 'viewTimeModule'],
            ],
            'apis' => [
                'OrangeHRM\\Time\\Api\\MyTimesheetAPI',
                'OrangeHRM\\Time\\Api\\MyTimesheetItemAPI',
                'OrangeHRM\\Time\\Api\\DefaultTimesheetAPI',
                'OrangeHRM\\Time\\Api\\ProjectAPI',
                'OrangeHRM\\Time\\Api\\ProjectActivityAPI',
                'OrangeHRM\\Time\\Api\\TimeConfigPeriodAPI',
                'OrangeHRM\\Time\\Api\\TimesheetActionLogAPI',
                'OrangeHRM\\Time\\Api\\TimesheetCommentAPI',
                'OrangeHRM\\Time\\Api\\TimesheetProjectActivityUniqueValidationAPI',
                'OrangeHRM\\Time\\Api\\TimesheetTimeFormatAPI',
                'OrangeHRM\\Attendance\\Api\\MyAttendanceRecordAPI',
                'OrangeHRM\\Attendance\\Api\\AttendanceRecordAPI',
                'OrangeHRM\\Attendance\\Api\\AttendanceConfigurationAPI',
                'OrangeHRM\\Attendance\\Api\\AttendancePunchInRecordOverlapAPI',
                'OrangeHRM\\Attendance\\Api\\AttendancePunchOutRecordOverlapAPI',
                'OrangeHRM\\Attendance\\Api\\AttendanceEditPunchInRecordOverlapAPI',
                'OrangeHRM\\Attendance\\Api\\AttendanceEditPunchOutRecordOverlapAPI',
                'OrangeHRM\\Attendance\\Api\\CurrentDateTimeAPI',
                'OrangeHRM\\Attendance\\Api\\EmployeeLatestAttendanceRecordAPI',
                'OrangeHRM\\Attendance\\Api\\TimezonesAPI',
            ],
            'uiDataGroups' => [
                'attendance_records',
                'time_employee_timesheets',
            ],
            'defaultAction' => 'time/viewMyTimesheet',
            'moduleDefault' => ['time', 'time/viewMyTimesheet'],
            'needsEmployeeLookup' => false,
        ],
        'self:documents' => [
            'module' => 'self',
            'sourceRoleId' => 2,
            'label' => 'My Documents',
            'description' => 'View and download assigned company and personal documents',
            'screens' => [
                ['documents', 'myDocuments'],
                ['documents', 'download'],
                ['documents', 'viewDocumentsModule'],
            ],
            'apis' => [
                'OrangeHRM\\Documents\\Api\\MyDocumentAPI',
                'OrangeHRM\\Documents\\Api\\DocumentCategoryAPI',
            ],
            'uiDataGroups' => [],
            'defaultAction' => 'documents/myDocuments',
            'moduleDefault' => ['documents', 'documents/myDocuments'],
            'needsEmployeeLookup' => false,
        ],
    ];

    private const MODULE_ENTRY_SCREENS = [
        'admin' => ['admin', 'viewAdminModule'],
        'pim' => ['pim', 'viewPimModule'],
        'leave' => ['leave', 'viewLeaveModule'],
        'time' => ['time', 'viewTimeModule'],
        'documents' => ['documents', 'viewDocumentsModule'],
        'punchReport' => ['punchReport', 'viewPunchReportModule'],
    ];

    private const MODULE_DISPLAY_NAMES = [
        'admin' => 'Admin',
        'pim' => 'Employee Details',
        'leave' => 'Leave',
        'time' => 'Time & Attendance',
        'documents' => 'Documents',
        'punchReport' => 'Punch Report',
        'self' => 'Self-Service (Personal)',
    ];

    /**
     * Returns module + screen tree for the Role Management UI.
     */
    public function getConfigurablePermissionTree(): array
    {
        $tree = [];
        foreach (self::CONFIGURABLE_MODULES as $mod) {
            $modId = $mod['id'];
            $screens = [];
            foreach (self::CONFIGURABLE_SCREENS as $screenKey => $def) {
                if ($def['module'] !== $modId) {
                    continue;
                }
                $screens[] = [
                    'key' => $screenKey,
                    'label' => $def['label'],
                    'description' => $def['description'],
                ];
            }
            $tree[] = [
                'id' => $modId,
                'label' => self::MODULE_DISPLAY_NAMES[$modId] ?? $mod['label'],
                'fullLabel' => $mod['label'],
                'screens' => $screens,
            ];
        }
        return $tree;
    }

    /**
     * Roles the logged in user may assign. Only an Admin gets the Admin role.
     *
     * @param bool $excludeEss
     * @return array
     */
    public function getAssignableRoleOptions(bool $excludeEss = true): array
    {
        $conn = $this->getEntityManager()->getConnection();
        $extra = $excludeEss ? " AND NOT (r.is_predefined = 1 AND r.name = 'ESS')" : '';
        $extra .= $this->getUserService()->isAuthUserAdmin() ? '' : " AND NOT (r.is_predefined = 1 AND r.name = 'Admin')";
        $rows = $conn->fetchAllAssociative(
            "SELECT r.id, r.display_name, r.is_predefined
             FROM ohrm_user_role r
             WHERE r.is_assignable = 1{$extra}
             ORDER BY r.display_name ASC"
        );
        return array_map(
            static fn (array $row) => [
                'id' => (int)$row['id'],
                'label' => !empty($row['is_predefined'])
                    ? $row['display_name'] . ' (System)'
                    : $row['display_name'],
            ],
            $rows
        );
    }

    public function getAssignableRolesWithDetails(bool $customOnly = false, bool $excludeEss = false): array
    {
        $conn = $this->getEntityManager()->getConnection();
        $conditions = ['r.is_assignable = 1'];
        if ($customOnly) {
            $conditions[] = 'r.is_predefined = 0';
        }
        if ($excludeEss) {
            $conditions[] = "NOT (r.is_predefined = 1 AND r.name = 'ESS')";
        }
        $where = 'WHERE ' . implode(' AND ', $conditions);
        $roles = $conn->fetchAllAssociative(
            "SELECT r.id, r.name, r.display_name, r.is_assignable, r.is_predefined, r.created_at,
                    (SELECT COUNT(*) FROM ohrm_user u WHERE u.user_role_id = r.id AND u.deleted = 0) AS user_count
             FROM ohrm_user_role r
             {$where}
             ORDER BY r.is_predefined DESC, r.id ASC"
        );

        $result = [];
        foreach ($roles as $row) {
            $result[] = $this->buildRoleDetailArray($row);
        }
        return $result;
    }

    public function getRoleDetails(int $id): ?array
    {
        $conn = $this->getEntityManager()->getConnection();
        $row = $conn->fetchAssociative(
            'SELECT r.id, r.name, r.display_name, r.is_assignable, r.is_predefined, r.created_at,
                    (SELECT COUNT(*) FROM ohrm_user u WHERE u.user_role_id = r.id AND u.deleted = 0) AS user_count
             FROM ohrm_user_role r
             WHERE r.id = ?',
            [$id]
        );
        if (!$row) {
            return null;
        }
        return $this->buildRoleDetailArray($row);
    }

    /**
     * @param string[] $modules
     * @param string[] $screens
     */
    public function createCustomRole(
        string $displayName,
        array $modules,
        array $screens = [],
        string $employeeScope = 'team'
    ): array {
        $displayName = trim($displayName);
        $internalName = $this->generateUniqueInternalName($displayName);
        $resolvedScreens = $this->resolveScreenKeys($modules, $screens);

        $this->beginTransaction();
        try {
            $role = new UserRole();
            $role->setName($internalName);
            $role->setDisplayName($displayName);
            $role->setIsAssignable(true);
            $role->setIsPredefined(false);
            $role->setCreatedAt(new DateTime());
            $this->persist($role);

            $this->syncRolePermissions($role->getId(), $resolvedScreens);
            $this->saveRoleEmployeeScope($role->getId(), $employeeScope);
            $this->commitTransaction();
            $this->getMenuService()->invalidateCachedMenuItems();

            return $this->getRoleDetails($role->getId());
        } catch (Throwable $e) {
            $this->rollBackTransaction();
            throw $e;
        }
    }

    /**
     * @param string[] $modules
     * @param string[] $screens
     */
    public function updateCustomRole(
        int $roleId,
        string $displayName,
        array $modules,
        array $screens = [],
        string $employeeScope = 'team'
    ): ?array {
        $role = $this->getEntityManager()->getRepository(UserRole::class)->find($roleId);
        if (!$role instanceof UserRole || $role->isPredefined()) {
            return null;
        }

        $displayName = trim($displayName);
        $internalName = $this->generateUniqueInternalName($displayName, $roleId);
        $resolvedScreens = $this->resolveScreenKeys($modules, $screens);

        $this->beginTransaction();
        try {
            $role->setName($internalName);
            $role->setDisplayName($displayName);
            $this->persist($role);

            $this->syncRolePermissions($roleId, $resolvedScreens);
            $this->saveRoleEmployeeScope($roleId, $employeeScope);
            $this->commitTransaction();
            $this->getMenuService()->invalidateCachedMenuItems();

            return $this->getRoleDetails($roleId);
        } catch (Throwable $e) {
            $this->rollBackTransaction();
            throw $e;
        }
    }

    /**
     * @param int[] $ids
     * @return int[]
     */
    public function deleteCustomRoles(array $ids, ?int $reassignRoleId = null): array
    {
        if (empty($ids)) {
            return [];
        }
        $conn = $this->getEntityManager()->getConnection();
        $deletable = $conn->fetchFirstColumn(
            'SELECT r.id FROM ohrm_user_role r
             WHERE r.id IN (?)
               AND r.is_predefined = 0',
            [$ids],
            [Connection::PARAM_INT_ARRAY]
        );
        $deletable = array_map('intval', $deletable);
        if (empty($deletable)) {
            return [];
        }

        $targetRoleId = $reassignRoleId ?: 2;
        if (in_array($targetRoleId, $deletable, true)) {
            $targetRoleId = 2;
        }
        $targetExists = (int)$conn->fetchOne(
            'SELECT COUNT(*) FROM ohrm_user_role WHERE id = ?',
            [$targetRoleId]
        );
        if ($targetExists === 0) {
            $targetRoleId = 2;
        }

        $this->beginTransaction();
        try {
            // Reassign any active or soft-deleted users before removing the role to satisfy FK constraints
            $conn->executeStatement(
                'UPDATE ohrm_user SET user_role_id = ? WHERE user_role_id IN (?)',
                [$targetRoleId, $deletable],
                [\PDO::PARAM_INT, Connection::PARAM_INT_ARRAY]
            );
            $conn->executeStatement(
                'DELETE FROM ohrm_user_role_screen WHERE user_role_id IN (?)',
                [$deletable],
                [Connection::PARAM_INT_ARRAY]
            );
            $conn->executeStatement(
                'DELETE FROM ohrm_user_role_data_group WHERE user_role_id IN (?)',
                [$deletable],
                [Connection::PARAM_INT_ARRAY]
            );
            $conn->executeStatement(
                'DELETE FROM ohrm_module_default_page WHERE user_role_id IN (?)',
                [$deletable],
                [Connection::PARAM_INT_ARRAY]
            );
            $conn->executeStatement(
                'DELETE FROM ohrm_user_role WHERE id IN (?)',
                [$deletable],
                [Connection::PARAM_INT_ARRAY]
            );
            $this->commitTransaction();
            $this->getMenuService()->invalidateCachedMenuItems();
            return $deletable;
        } catch (Throwable $e) {
            $this->rollBackTransaction();
            throw $e;
        }
    }

    public function roleDisplayNameExists(string $displayName, ?int $excludeId = null): bool
    {
        $conn = $this->getEntityManager()->getConnection();
        if ($excludeId !== null) {
            $count = (int)$conn->fetchOne(
                'SELECT COUNT(*) FROM ohrm_user_role WHERE is_predefined = 0 AND LOWER(display_name) = LOWER(?) AND id != ?',
                [trim($displayName), $excludeId]
            );
        } else {
            $count = (int)$conn->fetchOne(
                'SELECT COUNT(*) FROM ohrm_user_role WHERE is_predefined = 0 AND LOWER(display_name) = LOWER(?)',
                [trim($displayName)]
            );
        }
        return $count > 0;
    }

    private function generateUniqueInternalName(string $displayName, ?int $excludeId = null): string
    {
        $conn = $this->getEntityManager()->getConnection();
        $checkExists = function (string $candidate) use ($conn, $excludeId): bool {
            if ($excludeId !== null) {
                return (int)$conn->fetchOne(
                    'SELECT COUNT(*) FROM ohrm_user_role WHERE LOWER(name) = LOWER(?) AND id != ?',
                    [$candidate, $excludeId]
                ) > 0;
            }
            return (int)$conn->fetchOne(
                'SELECT COUNT(*) FROM ohrm_user_role WHERE LOWER(name) = LOWER(?)',
                [$candidate]
            ) > 0;
        };

        if (!$checkExists($displayName)) {
            return $displayName;
        }

        $slug = trim((string)preg_replace('/[^a-z0-9]+/', '_', strtolower($displayName)), '_');
        if ($slug === '') {
            $slug = 'role';
        }
        $base = 'custom_' . $slug;
        $candidate = $base;
        $i = 2;
        while ($checkExists($candidate)) {
            $candidate = $base . '_' . $i;
            $i++;
        }
        return $candidate;
    }

    private function buildRoleDetailArray(array $row): array
    {
        $roleId = (int)$row['id'];
        $isPredefined = (bool)$row['is_predefined'];
        $configurableIds = array_column(self::CONFIGURABLE_MODULES, 'id');

        if ($isPredefined && $row['name'] === 'Admin') {
            $screens = array_keys(self::CONFIGURABLE_SCREENS);
            $modules = $configurableIds;
        } elseif ($isPredefined && $row['name'] === 'ESS') {
            $screens = [];
            $modules = ['pim', 'leave', 'time', 'documents'];
        } else {
            $screens = $this->getGrantedScreenKeysForRole($roleId);
            $modules = [];
            foreach ($screens as $key) {
                $mod = self::CONFIGURABLE_SCREENS[$key]['module'] ?? null;
                if ($mod !== null && !in_array($mod, $modules, true)) {
                    $modules[] = $mod;
                }
            }
            if (empty($modules)) {
                $modules = $this->getGrantedModulesForRole($roleId, $configurableIds);
            }
        }

        $scopeMap = $this->getRoleEmployeeScopeMap();
        $scope = 'team';
        if ($isPredefined && $row['name'] === 'Admin') {
            $scope = 'all';
        } elseif (isset($scopeMap[(string)$roleId])) {
            $scope = $scopeMap[(string)$roleId] === 'all' ? 'all' : 'team';
        } elseif (in_array('admin:users', $screens, true) || in_array('admin:user_roles', $screens, true)) {
            $scope = 'all';
        }

        return [
            'id' => $roleId,
            'name' => $row['name'],
            'displayName' => $row['display_name'],
            'isAssignable' => (bool)$row['is_assignable'],
            'isPredefined' => $isPredefined,
            'userCount' => (int)$row['user_count'],
            'createdAt' => !empty($row['created_at']) ? (string)$row['created_at'] : null,
            'modules' => $modules,
            'screens' => $screens,
            'employeeScope' => $scope,
        ];
    }

    /**
     * @return array<string, string>
     */
    private function getRoleEmployeeScopeMap(): array
    {
        $conn = $this->getEntityManager()->getConnection();
        $raw = $conn->fetchOne(
            "SELECT `value` FROM `hs_hr_config` WHERE `name` = 'admin.role_employee_scope' LIMIT 1"
        );
        if (is_string($raw) && $raw !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }
        return [];
    }

    private function saveRoleEmployeeScope(int $roleId, string $employeeScope): void
    {
        $conn = $this->getEntityManager()->getConnection();
        $map = $this->getRoleEmployeeScopeMap();
        $map[(string)$roleId] = $employeeScope === 'all' ? 'all' : 'team';
        $json = json_encode($map);
        $exists = (int)$conn->fetchOne(
            "SELECT COUNT(*) FROM `hs_hr_config` WHERE `name` = 'admin.role_employee_scope'"
        );
        if ($exists > 0) {
            $conn->executeStatement(
                "UPDATE `hs_hr_config` SET `value` = ? WHERE `name` = 'admin.role_employee_scope'",
                [$json]
            );
        } else {
            $conn->executeStatement(
                "INSERT INTO `hs_hr_config` (`name`, `value`) VALUES ('admin.role_employee_scope', ?)",
                [$json]
            );
        }
    }

    /**
     * @param string[] $modules
     * @param string[] $screens
     * @return string[]
     */
    private function resolveScreenKeys(array $modules, array $screens): array
    {
        $validScreenKeys = array_keys(self::CONFIGURABLE_SCREENS);
        $selectedScreens = array_values(array_intersect($validScreenKeys, $screens));
        if (!empty($selectedScreens)) {
            return $selectedScreens;
        }

        // Backward compatibility: when only module IDs are sent, grant all screens in those modules
        $expanded = [];
        foreach (self::CONFIGURABLE_SCREENS as $key => $def) {
            if (in_array($def['module'], $modules, true)) {
                $expanded[] = $key;
            }
        }
        return $expanded;
    }

    /**
     * @return string[]
     */
    private function getGrantedScreenKeysForRole(int $roleId): array
    {
        $conn = $this->getEntityManager()->getConnection();
        $rows = $conn->fetchAllAssociative(
            'SELECT m.name AS module, s.action_url
             FROM ohrm_user_role_screen urs
             JOIN ohrm_screen s ON s.id = urs.screen_id
             JOIN ohrm_module m ON m.id = s.module_id
             WHERE urs.user_role_id = ? AND urs.can_read = 1',
            [$roleId]
        );
        $grantedSet = [];
        foreach ($rows as $row) {
            $grantedSet[$row['module'] . ':' . $row['action_url']] = true;
        }

        $matchedKeys = [];
        foreach (self::CONFIGURABLE_SCREENS as $key => $def) {
            $primary = $def['screens'][0] ?? null;
            if ($primary && isset($grantedSet[$primary[0] . ':' . $primary[1]])) {
                $matchedKeys[] = $key;
            }
        }
        return $matchedKeys;
    }

    /**
     * @param string[] $configurableIds
     * @return string[]
     */
    private function getGrantedModulesForRole(int $roleId, array $configurableIds): array
    {
        $conn = $this->getEntityManager()->getConnection();
        $rows = $conn->fetchFirstColumn(
            'SELECT DISTINCT m.name
             FROM ohrm_user_role_screen urs
             JOIN ohrm_screen s ON s.id = urs.screen_id
             JOIN ohrm_module m ON m.id = s.module_id
             WHERE urs.user_role_id = ? AND urs.can_read = 1',
            [$roleId]
        );
        return array_values(array_intersect($configurableIds, $rows));
    }

    /**
     * @param string[] $selectedScreenKeys
     */
    private function syncRolePermissions(int $roleId, array $selectedScreenKeys): void
    {
        $conn = $this->getEntityManager()->getConnection();

        $selectedModules = [];
        $screenPairsBySource = [1 => [], 2 => []];
        $apiNamesBySource = [1 => [], 2 => []];
        $uiGroupNamesBySource = [
            1 => [
                'dashboard_buzz_widget',
                'dashboard_leave_widget',
                'dashboard_location_widget',
                'dashboard_subunit_widget',
                'dashboard_time_widget',
            ],
            2 => [],
        ];
        $needsEmployeeLookup = false;
        $firstActionByModule = [];

        foreach ($selectedScreenKeys as $key) {
            $def = self::CONFIGURABLE_SCREENS[$key] ?? null;
            if ($def === null) {
                continue;
            }
            $sourceRoleId = $def['sourceRoleId'] ?? 1;
            $mod = $def['module'];
            if ($mod !== 'self' && !in_array($mod, $selectedModules, true)) {
                $selectedModules[] = $mod;
            }
            if (isset($def['moduleDefault'])) {
                [$defaultMod, $defaultAct] = $def['moduleDefault'];
                if (!isset($firstActionByModule[$defaultMod])) {
                    $firstActionByModule[$defaultMod] = $defaultAct;
                }
            } elseif (!isset($firstActionByModule[$mod])) {
                $firstActionByModule[$mod] = $def['defaultAction'];
            }
            foreach ($def['screens'] as $pair) {
                $screenPairsBySource[$sourceRoleId][$pair[0] . ':' . $pair[1]] = $pair;
            }
            foreach ($def['apis'] as $api) {
                $apiNamesBySource[$sourceRoleId][$api] = true;
            }
            foreach ($def['uiDataGroups'] as $dg) {
                $uiGroupNamesBySource[$sourceRoleId][] = $dg;
            }
            if (!empty($def['needsEmployeeLookup'])) {
                $needsEmployeeLookup = true;
            }
        }

        // Include sidebar module entry screens for every selected management module
        foreach ($selectedModules as $mod) {
            if (isset(self::MODULE_ENTRY_SCREENS[$mod])) {
                $entry = self::MODULE_ENTRY_SCREENS[$mod];
                $screenPairsBySource[1][$entry[0] . ':' . $entry[1]] = $entry;
            }
        }

        // Clear previous role permissions
        $conn->executeStatement('DELETE FROM ohrm_user_role_screen WHERE user_role_id = ?', [$roleId]);
        $conn->executeStatement('DELETE FROM ohrm_user_role_data_group WHERE user_role_id = ?', [$roleId]);
        $conn->executeStatement('DELETE FROM ohrm_module_default_page WHERE user_role_id = ?', [$roleId]);

        // 1. Copy Admin base screen permissions for core/dashboard/auth/help/communication
        $baseModules = ['core', 'dashboard', 'auth', 'help', 'communication'];
        $conn->executeStatement(
            'INSERT INTO ohrm_user_role_screen (user_role_id, screen_id, can_read, can_create, can_update, can_delete)
             SELECT ?, urs.screen_id, urs.can_read, urs.can_create, urs.can_update, urs.can_delete
             FROM ohrm_user_role_screen urs
             JOIN ohrm_screen s ON s.id = urs.screen_id
             JOIN ohrm_module m ON m.id = s.module_id
             WHERE urs.user_role_id = 1 AND m.name IN (?)',
            [$roleId, $baseModules],
            [\PDO::PARAM_INT, Connection::PARAM_STR_ARRAY]
        );

        // 2. Grant screen permissions from Admin (1) first, then ESS (2) for Self-Service selections
        foreach ([1, 2] as $sourceRoleId) {
            foreach ($screenPairsBySource[$sourceRoleId] as $pair) {
                $conn->executeStatement(
                    'INSERT INTO ohrm_user_role_screen (user_role_id, screen_id, can_read, can_create, can_update, can_delete)
                     SELECT ?, urs.screen_id, urs.can_read, urs.can_create, urs.can_update, urs.can_delete
                     FROM ohrm_user_role_screen urs
                     JOIN ohrm_screen s ON s.id = urs.screen_id
                     JOIN ohrm_module m ON m.id = s.module_id
                     WHERE urs.user_role_id = ? AND m.name = ? AND s.action_url = ?
                       AND NOT EXISTS (
                           SELECT 1 FROM ohrm_user_role_screen ex
                           WHERE ex.user_role_id = ? AND ex.screen_id = urs.screen_id
                       )',
                    [$roleId, $sourceRoleId, $pair[0], $pair[1], $roleId]
                );
            }
        }

        // 3. Copy Admin API data-group permissions for base modules + mapped APIs
        $conn->executeStatement(
            'INSERT INTO ohrm_user_role_data_group (user_role_id, data_group_id, can_read, can_create, can_update, can_delete, self)
             SELECT ?, urdg.data_group_id, urdg.can_read, urdg.can_create, urdg.can_update, urdg.can_delete, urdg.self
             FROM ohrm_user_role_data_group urdg
             JOIN ohrm_api_permission ap ON ap.data_group_id = urdg.data_group_id
             JOIN ohrm_module m ON m.id = ap.module_id
             WHERE urdg.user_role_id = 1 AND m.name IN (?) AND ap.api_name NOT IN (?)',
            [$roleId, $baseModules, self::ADMIN_ONLY_BASE_APIS],
            [\PDO::PARAM_INT, Connection::PARAM_STR_ARRAY, Connection::PARAM_STR_ARRAY]
        );

        foreach ([1, 2] as $sourceRoleId) {
            $apiList = array_keys($apiNamesBySource[$sourceRoleId]);
            if (!empty($apiList)) {
                $conn->executeStatement(
                    'INSERT INTO ohrm_user_role_data_group (user_role_id, data_group_id, can_read, can_create, can_update, can_delete, self)
                     SELECT ?, urdg.data_group_id, urdg.can_read, urdg.can_create, urdg.can_update, urdg.can_delete, urdg.self
                     FROM ohrm_user_role_data_group urdg
                     JOIN ohrm_api_permission ap ON ap.data_group_id = urdg.data_group_id
                     WHERE urdg.user_role_id = ? AND ap.api_name IN (?)
                       AND NOT EXISTS (
                           SELECT 1 FROM ohrm_user_role_data_group ex
                           WHERE ex.user_role_id = ? AND ex.data_group_id = urdg.data_group_id AND ex.self = urdg.self
                       )',
                    [$roleId, $sourceRoleId, $apiList, $roleId],
                    [\PDO::PARAM_INT, \PDO::PARAM_INT, Connection::PARAM_STR_ARRAY, \PDO::PARAM_INT]
                );
            }
        }

        // 4. Grant read-only employee/org lookup APIs when selected screens need EmployeeAutocomplete or filters
        if ($needsEmployeeLookup) {
            $lookupDataGroups = [
                'apiv2_pim_employee',
                'apiv2_admin_subunit',
                'apiv2_admin_location',
                'apiv2_admin_job_title',
                'apiv2_admin_employment_status',
            ];
            $conn->executeStatement(
                'INSERT INTO ohrm_user_role_data_group (user_role_id, data_group_id, can_read, can_create, can_update, can_delete, self)
                 SELECT ?, dg.id, 1, 0, 0, 0, 0
                 FROM ohrm_data_group dg
                 WHERE dg.name IN (?)
                   AND NOT EXISTS (
                       SELECT 1 FROM ohrm_user_role_data_group ex
                       WHERE ex.user_role_id = ? AND ex.data_group_id = dg.id
                   )',
                [$roleId, $lookupDataGroups, $roleId],
                [\PDO::PARAM_INT, Connection::PARAM_STR_ARRAY, \PDO::PARAM_INT]
            );
        }

        // 5. Copy UI-only data groups matching selected screens + dashboard widgets
        foreach ([1, 2] as $sourceRoleId) {
            $uiGroupNames = array_values(array_unique($uiGroupNamesBySource[$sourceRoleId]));
            if (!empty($uiGroupNames)) {
                $conn->executeStatement(
                    'INSERT INTO ohrm_user_role_data_group (user_role_id, data_group_id, can_read, can_create, can_update, can_delete, self)
                     SELECT ?, urdg.data_group_id, urdg.can_read, urdg.can_create, urdg.can_update, urdg.can_delete, urdg.self
                     FROM ohrm_user_role_data_group urdg
                     JOIN ohrm_data_group dg ON dg.id = urdg.data_group_id
                     WHERE urdg.user_role_id = ? AND dg.name IN (?)
                       AND NOT EXISTS (
                           SELECT 1 FROM ohrm_user_role_data_group ex
                           WHERE ex.user_role_id = ? AND ex.data_group_id = urdg.data_group_id AND ex.self = urdg.self
                       )',
                    [$roleId, $sourceRoleId, $uiGroupNames, $roleId],
                    [\PDO::PARAM_INT, \PDO::PARAM_INT, Connection::PARAM_STR_ARRAY, \PDO::PARAM_INT]
                );
            }
        }

        // 6. Set module default pages to the first accessible screen per granted module
        foreach ($firstActionByModule as $mod => $action) {
            $conn->executeStatement(
                'INSERT INTO ohrm_module_default_page (module_id, user_role_id, action, enable_class, priority)
                 SELECT m.id, ?, ?, NULL, 20
                 FROM ohrm_module m
                 WHERE m.name = ?',
                [$roleId, $action, $mod]
            );
        }
    }
}
