-- Annular HRMS Custom Schema, Permissions, Menus & Branding Setup
-- Safe and idempotent to run on a fresh OrangeHRM 5.9.1 MariaDB/MySQL database.

-- 1. Custom Tables (Documents & Payroll plugins)
CREATE TABLE IF NOT EXISTS `ohrm_document_category` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `created_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_ohrm_document_category_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ohrm_document` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(200) NOT NULL,
  `category` VARCHAR(100) DEFAULT NULL,
  `description` TEXT DEFAULT NULL,
  `file_name` VARCHAR(255) NOT NULL,
  `file_type` VARCHAR(100) NOT NULL,
  `file_size` INT NOT NULL,
  `file_content` LONGBLOB NOT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_by` INT DEFAULT NULL,
  `created_at` DATETIME NOT NULL,
  `updated_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_ohrm_document_created_by` (`created_by`),
  CONSTRAINT `fk_ohrm_document_created_by` FOREIGN KEY (`created_by`) REFERENCES `ohrm_user` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ohrm_document_approval` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `document_id` INT NOT NULL,
  `emp_number` INT NOT NULL,
  `status` VARCHAR(20) NOT NULL DEFAULT 'APPROVED',
  `comment` VARCHAR(500) DEFAULT NULL,
  `approved_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_ohrm_document_approval_doc` (`document_id`),
  KEY `idx_ohrm_document_approval_emp` (`emp_number`),
  CONSTRAINT `fk_ohrm_document_approval_doc` FOREIGN KEY (`document_id`) REFERENCES `ohrm_document` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ohrm_document_approval_emp` FOREIGN KEY (`emp_number`) REFERENCES `hs_hr_employee` (`emp_number`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ohrm_payroll_component` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `type` VARCHAR(20) NOT NULL DEFAULT 'earning',
  `calculation_type` VARCHAR(20) NOT NULL DEFAULT 'fixed',
  `default_value` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ohrm_payroll_run` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(150) NOT NULL,
  `pay_period_start` DATE NOT NULL,
  `pay_period_end` DATE NOT NULL,
  `pay_date` DATE DEFAULT NULL,
  `status` VARCHAR(20) NOT NULL DEFAULT 'DRAFT',
  `currency_id` VARCHAR(6) NOT NULL DEFAULT 'USD',
  `total_employees` INT NOT NULL DEFAULT 0,
  `total_gross` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `total_deductions` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `total_net` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `created_by` INT DEFAULT NULL,
  `created_at` DATETIME NOT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_ohrm_payroll_run_created_by` (`created_by`),
  CONSTRAINT `fk_ohrm_payroll_run_created_by` FOREIGN KEY (`created_by`) REFERENCES `ohrm_user` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ohrm_payslip` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `payroll_run_id` INT NOT NULL,
  `emp_number` INT NOT NULL,
  `currency_id` VARCHAR(6) NOT NULL DEFAULT 'USD',
  `basic_salary` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `total_earnings` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `total_deductions` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `gross_pay` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `net_pay` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `breakdown` LONGTEXT DEFAULT NULL,
  `status` VARCHAR(20) NOT NULL DEFAULT 'DRAFT',
  `notes` VARCHAR(500) DEFAULT NULL,
  `created_at` DATETIME NOT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_ohrm_payslip_run` (`payroll_run_id`),
  KEY `idx_ohrm_payslip_emp` (`emp_number`),
  CONSTRAINT `fk_ohrm_payslip_run` FOREIGN KEY (`payroll_run_id`) REFERENCES `ohrm_payroll_run` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ohrm_payslip_emp` FOREIGN KEY (`emp_number`) REFERENCES `hs_hr_employee` (`emp_number`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Modules
INSERT INTO `ohrm_module` (`name`, `display_name`, `status`)
SELECT 'documents', 'Documents', 1
WHERE NOT EXISTS (SELECT 1 FROM `ohrm_module` WHERE `name` = 'documents');

INSERT INTO `ohrm_module` (`name`, `display_name`, `status`)
SELECT 'punchReport', 'Punch Report', 1
WHERE NOT EXISTS (SELECT 1 FROM `ohrm_module` WHERE `name` = 'punchReport');

INSERT INTO `ohrm_module` (`name`, `display_name`, `status`)
SELECT 'payroll', 'Payroll', 0
WHERE NOT EXISTS (SELECT 1 FROM `ohrm_module` WHERE `name` = 'payroll');

UPDATE `ohrm_module` SET `status` = 1 WHERE `name` IN ('documents', 'punchReport');
UPDATE `ohrm_module` SET `status` = 0 WHERE `name` IN ('recruitment', 'directory', 'maintenance', 'claim', 'buzz', 'performance');

SET @mod_admin := (SELECT `id` FROM `ohrm_module` WHERE `name` = 'admin' LIMIT 1);
SET @mod_dash := (SELECT `id` FROM `ohrm_module` WHERE `name` = 'dashboard' LIMIT 1);
SET @mod_docs := (SELECT `id` FROM `ohrm_module` WHERE `name` = 'documents' LIMIT 1);
SET @mod_punch := (SELECT `id` FROM `ohrm_module` WHERE `name` = 'punchReport' LIMIT 1);
SET @mod_payroll := (SELECT `id` FROM `ohrm_module` WHERE `name` = 'payroll' LIMIT 1);

-- 3. Screens
INSERT INTO `ohrm_screen` (`name`, `module_id`, `action_url`)
SELECT 'Documents Module', @mod_docs, 'viewDocumentsModule'
WHERE NOT EXISTS (SELECT 1 FROM `ohrm_screen` WHERE `module_id` = @mod_docs AND `action_url` = 'viewDocumentsModule');

INSERT INTO `ohrm_screen` (`name`, `module_id`, `action_url`)
SELECT 'Manage Documents', @mod_docs, 'viewDocuments'
WHERE NOT EXISTS (SELECT 1 FROM `ohrm_screen` WHERE `module_id` = @mod_docs AND `action_url` = 'viewDocuments');

INSERT INTO `ohrm_screen` (`name`, `module_id`, `action_url`)
SELECT 'Document Approvals', @mod_docs, 'viewDocument'
WHERE NOT EXISTS (SELECT 1 FROM `ohrm_screen` WHERE `module_id` = @mod_docs AND `action_url` = 'viewDocument');

INSERT INTO `ohrm_screen` (`name`, `module_id`, `action_url`)
SELECT 'My Documents', @mod_docs, 'myDocuments'
WHERE NOT EXISTS (SELECT 1 FROM `ohrm_screen` WHERE `module_id` = @mod_docs AND `action_url` = 'myDocuments');

INSERT INTO `ohrm_screen` (`name`, `module_id`, `action_url`)
SELECT 'Download Document', @mod_docs, 'download'
WHERE NOT EXISTS (SELECT 1 FROM `ohrm_screen` WHERE `module_id` = @mod_docs AND `action_url` = 'download');

INSERT INTO `ohrm_screen` (`name`, `module_id`, `action_url`)
SELECT 'Punch Report Module', @mod_punch, 'viewPunchReportModule'
WHERE NOT EXISTS (SELECT 1 FROM `ohrm_screen` WHERE `module_id` = @mod_punch AND `action_url` = 'viewPunchReportModule');

INSERT INTO `ohrm_screen` (`name`, `module_id`, `action_url`)
SELECT 'Daily Punch Report', @mod_punch, 'viewDailyPunchReport'
WHERE NOT EXISTS (SELECT 1 FROM `ohrm_screen` WHERE `module_id` = @mod_punch AND `action_url` = 'viewDailyPunchReport');

INSERT INTO `ohrm_screen` (`name`, `module_id`, `action_url`)
SELECT 'User Roles', @mod_admin, 'viewUserRoles'
WHERE NOT EXISTS (SELECT 1 FROM `ohrm_screen` WHERE `module_id` = @mod_admin AND `action_url` = 'viewUserRoles');

INSERT INTO `ohrm_screen` (`name`, `module_id`, `action_url`)
SELECT 'Payroll Module', @mod_payroll, 'viewPayrollModule'
WHERE NOT EXISTS (SELECT 1 FROM `ohrm_screen` WHERE `module_id` = @mod_payroll AND `action_url` = 'viewPayrollModule');

INSERT INTO `ohrm_screen` (`name`, `module_id`, `action_url`)
SELECT 'Payroll Runs', @mod_payroll, 'viewPayrollRuns'
WHERE NOT EXISTS (SELECT 1 FROM `ohrm_screen` WHERE `module_id` = @mod_payroll AND `action_url` = 'viewPayrollRuns');

INSERT INTO `ohrm_screen` (`name`, `module_id`, `action_url`)
SELECT 'Payroll Run Detail', @mod_payroll, 'viewPayrollRun'
WHERE NOT EXISTS (SELECT 1 FROM `ohrm_screen` WHERE `module_id` = @mod_payroll AND `action_url` = 'viewPayrollRun');

INSERT INTO `ohrm_screen` (`name`, `module_id`, `action_url`)
SELECT 'Salary Components', @mod_payroll, 'viewComponents'
WHERE NOT EXISTS (SELECT 1 FROM `ohrm_screen` WHERE `module_id` = @mod_payroll AND `action_url` = 'viewComponents');

INSERT INTO `ohrm_screen` (`name`, `module_id`, `action_url`)
SELECT 'My Payslips', @mod_payroll, 'myPayslips'
WHERE NOT EXISTS (SELECT 1 FROM `ohrm_screen` WHERE `module_id` = @mod_payroll AND `action_url` = 'myPayslips');

-- 4. Screen Permissions (Role 1 = Admin, Role 2 = ESS)
INSERT INTO `ohrm_user_role_screen` (`user_role_id`, `screen_id`, `can_read`, `can_create`, `can_update`, `can_delete`)
SELECT 1, s.`id`, 1, 1, 1, 1
FROM `ohrm_screen` s
WHERE (
    s.`module_id` IN (@mod_docs, @mod_punch, @mod_payroll)
    OR (s.`module_id` = @mod_admin AND s.`action_url` = 'viewUserRoles')
)
AND NOT EXISTS (
    SELECT 1 FROM `ohrm_user_role_screen` urs WHERE urs.`user_role_id` = 1 AND urs.`screen_id` = s.`id`
);

INSERT INTO `ohrm_user_role_screen` (`user_role_id`, `screen_id`, `can_read`, `can_create`, `can_update`, `can_delete`)
SELECT 2, s.`id`, 1, 0, 1, 0
FROM `ohrm_screen` s
WHERE (
    (s.`module_id` = @mod_docs AND s.`action_url` IN ('viewDocumentsModule', 'myDocuments', 'download'))
    OR (s.`module_id` = @mod_payroll AND s.`action_url` IN ('viewPayrollModule', 'myPayslips'))
)
AND NOT EXISTS (
    SELECT 1 FROM `ohrm_user_role_screen` urs WHERE urs.`user_role_id` = 2 AND urs.`screen_id` = s.`id`
);

-- 5. Module Default Pages
INSERT INTO `ohrm_module_default_page` (`module_id`, `user_role_id`, `action`, `enable_class`, `priority`)
SELECT @mod_docs, 1, 'documents/viewDocuments', NULL, 20
WHERE NOT EXISTS (SELECT 1 FROM `ohrm_module_default_page` WHERE `module_id` = @mod_docs AND `user_role_id` = 1);

INSERT INTO `ohrm_module_default_page` (`module_id`, `user_role_id`, `action`, `enable_class`, `priority`)
SELECT @mod_docs, 2, 'documents/myDocuments', NULL, 10
WHERE NOT EXISTS (SELECT 1 FROM `ohrm_module_default_page` WHERE `module_id` = @mod_docs AND `user_role_id` = 2);

INSERT INTO `ohrm_module_default_page` (`module_id`, `user_role_id`, `action`, `enable_class`, `priority`)
SELECT @mod_punch, 1, 'punchReport/viewDailyPunchReport', NULL, 20
WHERE NOT EXISTS (SELECT 1 FROM `ohrm_module_default_page` WHERE `module_id` = @mod_punch AND `user_role_id` = 1);

INSERT INTO `ohrm_module_default_page` (`module_id`, `user_role_id`, `action`, `enable_class`, `priority`)
SELECT @mod_payroll, 1, 'payroll/viewPayrollRuns', NULL, 20
WHERE NOT EXISTS (SELECT 1 FROM `ohrm_module_default_page` WHERE `module_id` = @mod_payroll AND `user_role_id` = 1);

INSERT INTO `ohrm_module_default_page` (`module_id`, `user_role_id`, `action`, `enable_class`, `priority`)
SELECT @mod_payroll, 2, 'payroll/myPayslips', NULL, 10
WHERE NOT EXISTS (SELECT 1 FROM `ohrm_module_default_page` WHERE `module_id` = @mod_payroll AND `user_role_id` = 2);

-- 6. Data Groups
INSERT INTO `ohrm_data_group` (`name`, `description`, `can_read`, `can_create`, `can_update`, `can_delete`)
SELECT 'dashboard_admin_attendance_monitor', 'Dashboard - Admin Live Attendance, Leave & Document Alerts', 1, 0, 0, 0
WHERE NOT EXISTS (SELECT 1 FROM `ohrm_data_group` WHERE `name` = 'dashboard_admin_attendance_monitor');

INSERT INTO `ohrm_data_group` (`name`, `description`, `can_read`, `can_create`, `can_update`, `can_delete`)
SELECT 'apiv2_documents_documents', 'Documents - Manage Documents API', 1, 1, 1, 1
WHERE NOT EXISTS (SELECT 1 FROM `ohrm_data_group` WHERE `name` = 'apiv2_documents_documents');

INSERT INTO `ohrm_data_group` (`name`, `description`, `can_read`, `can_create`, `can_update`, `can_delete`)
SELECT 'apiv2_documents_categories', 'Documents - Categories API', 1, 1, 1, 1
WHERE NOT EXISTS (SELECT 1 FROM `ohrm_data_group` WHERE `name` = 'apiv2_documents_categories');

INSERT INTO `ohrm_data_group` (`name`, `description`, `can_read`, `can_create`, `can_update`, `can_delete`)
SELECT 'apiv2_documents_approvals', 'Documents - Approvals List API', 1, 0, 0, 0
WHERE NOT EXISTS (SELECT 1 FROM `ohrm_data_group` WHERE `name` = 'apiv2_documents_approvals');

INSERT INTO `ohrm_data_group` (`name`, `description`, `can_read`, `can_create`, `can_update`, `can_delete`)
SELECT 'apiv2_documents_my_documents', 'Documents - Employee My Documents API', 1, 0, 1, 0
WHERE NOT EXISTS (SELECT 1 FROM `ohrm_data_group` WHERE `name` = 'apiv2_documents_my_documents');

INSERT INTO `ohrm_data_group` (`name`, `description`, `can_read`, `can_create`, `can_update`, `can_delete`)
SELECT 'apiv2_punch_report_daily', 'Punch Report - Daily Punch Report API', 1, 0, 0, 0
WHERE NOT EXISTS (SELECT 1 FROM `ohrm_data_group` WHERE `name` = 'apiv2_punch_report_daily');

INSERT INTO `ohrm_data_group` (`name`, `description`, `can_read`, `can_create`, `can_update`, `can_delete`)
SELECT 'apiv2_admin_user_roles', 'Admin - Custom User Roles API', 1, 1, 1, 1
WHERE NOT EXISTS (SELECT 1 FROM `ohrm_data_group` WHERE `name` = 'apiv2_admin_user_roles');

INSERT INTO `ohrm_data_group` (`name`, `description`, `can_read`, `can_create`, `can_update`, `can_delete`)
SELECT 'apiv2_payroll_components', 'Payroll - Components API', 1, 1, 1, 1
WHERE NOT EXISTS (SELECT 1 FROM `ohrm_data_group` WHERE `name` = 'apiv2_payroll_components');

INSERT INTO `ohrm_data_group` (`name`, `description`, `can_read`, `can_create`, `can_update`, `can_delete`)
SELECT 'apiv2_payroll_runs', 'Payroll - Runs API', 1, 1, 1, 1
WHERE NOT EXISTS (SELECT 1 FROM `ohrm_data_group` WHERE `name` = 'apiv2_payroll_runs');

INSERT INTO `ohrm_data_group` (`name`, `description`, `can_read`, `can_create`, `can_update`, `can_delete`)
SELECT 'apiv2_payroll_run_payslips', 'Payroll - Run Payslips API', 1, 1, 1, 1
WHERE NOT EXISTS (SELECT 1 FROM `ohrm_data_group` WHERE `name` = 'apiv2_payroll_run_payslips');

INSERT INTO `ohrm_data_group` (`name`, `description`, `can_read`, `can_create`, `can_update`, `can_delete`)
SELECT 'apiv2_payroll_my_payslips', 'Payroll - My Payslips API', 1, 0, 0, 0
WHERE NOT EXISTS (SELECT 1 FROM `ohrm_data_group` WHERE `name` = 'apiv2_payroll_my_payslips');

-- 7. API Permissions (bind Endpoint FQCN -> Data Group)
INSERT INTO `ohrm_api_permission` (`api_name`, `module_id`, `data_group_id`)
SELECT 'OrangeHRM\\Dashboard\\Api\\AdminAttendanceMonitorAPI', @mod_dash, (SELECT `id` FROM `ohrm_data_group` WHERE `name` = 'dashboard_admin_attendance_monitor' LIMIT 1)
WHERE NOT EXISTS (SELECT 1 FROM `ohrm_api_permission` WHERE `api_name` = 'OrangeHRM\\Dashboard\\Api\\AdminAttendanceMonitorAPI');

INSERT INTO `ohrm_api_permission` (`api_name`, `module_id`, `data_group_id`)
SELECT 'OrangeHRM\\Documents\\Api\\DocumentAPI', @mod_docs, (SELECT `id` FROM `ohrm_data_group` WHERE `name` = 'apiv2_documents_documents' LIMIT 1)
WHERE NOT EXISTS (SELECT 1 FROM `ohrm_api_permission` WHERE `api_name` = 'OrangeHRM\\Documents\\Api\\DocumentAPI');

INSERT INTO `ohrm_api_permission` (`api_name`, `module_id`, `data_group_id`)
SELECT 'OrangeHRM\\Documents\\Api\\DocumentCategoryAPI', @mod_docs, (SELECT `id` FROM `ohrm_data_group` WHERE `name` = 'apiv2_documents_categories' LIMIT 1)
WHERE NOT EXISTS (SELECT 1 FROM `ohrm_api_permission` WHERE `api_name` = 'OrangeHRM\\Documents\\Api\\DocumentCategoryAPI');

INSERT INTO `ohrm_api_permission` (`api_name`, `module_id`, `data_group_id`)
SELECT 'OrangeHRM\\Documents\\Api\\DocumentApprovalsAPI', @mod_docs, (SELECT `id` FROM `ohrm_data_group` WHERE `name` = 'apiv2_documents_approvals' LIMIT 1)
WHERE NOT EXISTS (SELECT 1 FROM `ohrm_api_permission` WHERE `api_name` = 'OrangeHRM\\Documents\\Api\\DocumentApprovalsAPI');

INSERT INTO `ohrm_api_permission` (`api_name`, `module_id`, `data_group_id`)
SELECT 'OrangeHRM\\Documents\\Api\\MyDocumentAPI', @mod_docs, (SELECT `id` FROM `ohrm_data_group` WHERE `name` = 'apiv2_documents_my_documents' LIMIT 1)
WHERE NOT EXISTS (SELECT 1 FROM `ohrm_api_permission` WHERE `api_name` = 'OrangeHRM\\Documents\\Api\\MyDocumentAPI');

INSERT INTO `ohrm_api_permission` (`api_name`, `module_id`, `data_group_id`)
SELECT 'OrangeHRM\\Attendance\\Api\\DailyPunchReportAPI', @mod_punch, (SELECT `id` FROM `ohrm_data_group` WHERE `name` = 'apiv2_punch_report_daily' LIMIT 1)
WHERE NOT EXISTS (SELECT 1 FROM `ohrm_api_permission` WHERE `api_name` = 'OrangeHRM\\Attendance\\Api\\DailyPunchReportAPI');

INSERT INTO `ohrm_api_permission` (`api_name`, `module_id`, `data_group_id`)
SELECT 'OrangeHRM\\Admin\\Api\\UserRoleAPI', @mod_admin, (SELECT `id` FROM `ohrm_data_group` WHERE `name` = 'apiv2_admin_user_roles' LIMIT 1)
WHERE NOT EXISTS (SELECT 1 FROM `ohrm_api_permission` WHERE `api_name` = 'OrangeHRM\\Admin\\Api\\UserRoleAPI');

INSERT INTO `ohrm_api_permission` (`api_name`, `module_id`, `data_group_id`)
SELECT 'OrangeHRM\\Payroll\\Api\\PayrollComponentAPI', @mod_payroll, (SELECT `id` FROM `ohrm_data_group` WHERE `name` = 'apiv2_payroll_components' LIMIT 1)
WHERE NOT EXISTS (SELECT 1 FROM `ohrm_api_permission` WHERE `api_name` = 'OrangeHRM\\Payroll\\Api\\PayrollComponentAPI');

INSERT INTO `ohrm_api_permission` (`api_name`, `module_id`, `data_group_id`)
SELECT 'OrangeHRM\\Payroll\\Api\\PayrollRunAPI', @mod_payroll, (SELECT `id` FROM `ohrm_data_group` WHERE `name` = 'apiv2_payroll_runs' LIMIT 1)
WHERE NOT EXISTS (SELECT 1 FROM `ohrm_api_permission` WHERE `api_name` = 'OrangeHRM\\Payroll\\Api\\PayrollRunAPI');

INSERT INTO `ohrm_api_permission` (`api_name`, `module_id`, `data_group_id`)
SELECT 'OrangeHRM\\Payroll\\Api\\PayrollRunPayslipAPI', @mod_payroll, (SELECT `id` FROM `ohrm_data_group` WHERE `name` = 'apiv2_payroll_run_payslips' LIMIT 1)
WHERE NOT EXISTS (SELECT 1 FROM `ohrm_api_permission` WHERE `api_name` = 'OrangeHRM\\Payroll\\Api\\PayrollRunPayslipAPI');

INSERT INTO `ohrm_api_permission` (`api_name`, `module_id`, `data_group_id`)
SELECT 'OrangeHRM\\Payroll\\Api\\MyPayslipAPI', @mod_payroll, (SELECT `id` FROM `ohrm_data_group` WHERE `name` = 'apiv2_payroll_my_payslips' LIMIT 1)
WHERE NOT EXISTS (SELECT 1 FROM `ohrm_api_permission` WHERE `api_name` = 'OrangeHRM\\Payroll\\Api\\MyPayslipAPI');

-- 8. Role Data-Group Grants
INSERT INTO `ohrm_user_role_data_group` (`user_role_id`, `data_group_id`, `can_read`, `can_create`, `can_update`, `can_delete`, `self`)
SELECT 1, dg.`id`, dg.`can_read`, dg.`can_create`, dg.`can_update`, dg.`can_delete`, 0
FROM `ohrm_data_group` dg
WHERE dg.`name` IN (
    'dashboard_admin_attendance_monitor',
    'apiv2_documents_documents',
    'apiv2_documents_categories',
    'apiv2_documents_approvals',
    'apiv2_documents_my_documents',
    'apiv2_punch_report_daily',
    'apiv2_admin_user_roles',
    'apiv2_payroll_components',
    'apiv2_payroll_runs',
    'apiv2_payroll_run_payslips',
    'apiv2_payroll_my_payslips'
)
AND NOT EXISTS (
    SELECT 1 FROM `ohrm_user_role_data_group` urdg WHERE urdg.`user_role_id` = 1 AND urdg.`data_group_id` = dg.`id`
);

INSERT INTO `ohrm_user_role_data_group` (`user_role_id`, `data_group_id`, `can_read`, `can_create`, `can_update`, `can_delete`, `self`)
SELECT 2, dg.`id`, 1, 0, 1, 0, 1
FROM `ohrm_data_group` dg
WHERE dg.`name` = 'apiv2_documents_my_documents'
AND NOT EXISTS (
    SELECT 1 FROM `ohrm_user_role_data_group` urdg WHERE urdg.`user_role_id` = 2 AND urdg.`data_group_id` = dg.`id`
);

INSERT INTO `ohrm_user_role_data_group` (`user_role_id`, `data_group_id`, `can_read`, `can_create`, `can_update`, `can_delete`, `self`)
SELECT 2, dg.`id`, 1, 0, 0, 0, 1
FROM `ohrm_data_group` dg
WHERE dg.`name` IN ('apiv2_documents_categories', 'apiv2_payroll_my_payslips')
AND NOT EXISTS (
    SELECT 1 FROM `ohrm_user_role_data_group` urdg WHERE urdg.`user_role_id` = 2 AND urdg.`data_group_id` = dg.`id`
);

-- 9. Menus (Side panel & Topbar)
UPDATE `ohrm_menu_item` SET `menu_title` = 'Employee Details' WHERE `menu_title` = 'PIM' AND `level` = 1;
UPDATE `ohrm_menu_item` SET `menu_title` = 'Admin & Config', `order_hint` = 20 WHERE `menu_title` IN ('Admin', 'Admin & Config') AND `level` = 1;
UPDATE `ohrm_menu_item` SET `menu_title` = 'Time sheet' WHERE `menu_title` IN ('Time', 'Time sheet') AND `level` = 1;
UPDATE `ohrm_menu_item` SET `order_hint` = 10 WHERE `menu_title` = 'Dashboard' AND `level` = 1;
UPDATE `ohrm_menu_item` SET `order_hint` = 30 WHERE `menu_title` = 'Employee Details' AND `level` = 1;
UPDATE `ohrm_menu_item` SET `status` = 0 WHERE `menu_title` IN ('Users', 'Pay Grades', 'Job Categories', 'Work Shifts') AND `level` = 3;
UPDATE `ohrm_menu_item` SET `status` = 0 WHERE `menu_title` = 'Qualifications' AND `level` = 2;
UPDATE `ohrm_menu_item` SET `status` = 0 WHERE `menu_title` IN ('My Leave', 'Leave List') AND `level` = 2;
UPDATE `ohrm_menu_item` SET `order_hint` = 800 WHERE `menu_title` = 'Configure' AND `level` = 2 AND `parent_id` = (SELECT `id` FROM (SELECT `id` FROM `ohrm_menu_item` WHERE `menu_title` = 'Leave' AND `level` = 1 LIMIT 1) AS `l`);
UPDATE `ohrm_menu_item` SET `menu_title` = 'Leave Dashboard' WHERE `menu_title` IN ('Leave Entitlements and Usage Report', 'Leave Dashboard') AND `level` = 3;
UPDATE `ohrm_menu_item` SET `menu_title` = 'Leave Dashboard' WHERE `menu_title` = 'Reports' AND `level` = 2 AND `parent_id` = (SELECT `id` FROM (SELECT `id` FROM `ohrm_menu_item` WHERE `menu_title` = 'Leave' AND `level` = 1 LIMIT 1) AS `l`);
UPDATE `ohrm_module_default_page` SET `action` = 'admin/viewUserRoles' WHERE `user_role_id` = 1 AND `action` = 'admin/viewSystemUsers';
UPDATE `ohrm_module_default_page` SET `action` = 'leave/viewLeaveBalanceReport' WHERE `user_role_id` = 1 AND `action` = 'leave/viewLeaveList';
UPDATE `ohrm_document_approval` SET `status` = 'ACCEPTED' WHERE `status` = 'APPROVED';

INSERT INTO `ohrm_api_permission` (`api_name`, `module_id`, `data_group_id`)
SELECT 'OrangeHRM\\Leave\\Api\\LeaveDashboardAPI', (SELECT `id` FROM `ohrm_module` WHERE `name` = 'leave' LIMIT 1), (SELECT `data_group_id` FROM `ohrm_api_permission` WHERE `api_name` = 'OrangeHRM\\Leave\\Api\\LeaveReportDataAPI' LIMIT 1)
WHERE NOT EXISTS (SELECT 1 FROM `ohrm_api_permission` WHERE `api_name` = 'OrangeHRM\\Leave\\Api\\LeaveDashboardAPI');

INSERT INTO `ohrm_api_permission` (`api_name`, `module_id`, `data_group_id`)
SELECT 'OrangeHRM\\Time\\Api\\TimeSheetMasterAPI', (SELECT `id` FROM `ohrm_module` WHERE `name` = 'time' LIMIT 1), (SELECT `data_group_id` FROM `ohrm_api_permission` WHERE `api_name` = 'OrangeHRM\\Time\\Api\\EmployeeTimesheetListAPI' LIMIT 1)
WHERE NOT EXISTS (SELECT 1 FROM `ohrm_api_permission` WHERE `api_name` = 'OrangeHRM\\Time\\Api\\TimeSheetMasterAPI');

-- 9b. Extended Employee Profile, Dependents & LOP Schema
ALTER TABLE `hs_hr_employee`
    ADD COLUMN IF NOT EXISTS `emp_blood_group` VARCHAR(10) NULL DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS `perm_street1` VARCHAR(100) NULL DEFAULT '',
    ADD COLUMN IF NOT EXISTS `perm_street2` VARCHAR(100) NULL DEFAULT '',
    ADD COLUMN IF NOT EXISTS `perm_zipcode` VARCHAR(20) NULL DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS `perm_city` VARCHAR(100) NULL DEFAULT '',
    ADD COLUMN IF NOT EXISTS `perm_province` VARCHAR(100) NULL DEFAULT '',
    ADD COLUMN IF NOT EXISTS `perm_country` VARCHAR(100) NULL DEFAULT '',
    ADD COLUMN IF NOT EXISTS `perm_same_as_current` TINYINT(1) NOT NULL DEFAULT 0;

ALTER TABLE `hs_hr_emp_dependents`
    MODIFY COLUMN `ed_relationship_type` VARCHAR(20) NULL DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS `ed_gender` VARCHAR(20) NULL DEFAULT NULL;

ALTER TABLE `ohrm_user_role`
    ADD COLUMN IF NOT EXISTS `created_at` DATETIME NULL DEFAULT CURRENT_TIMESTAMP;
UPDATE `ohrm_user_role`
    SET `created_at` = CURRENT_TIMESTAMP
    WHERE `created_at` IS NULL;

ALTER TABLE `ohrm_leave_type`
    ADD COLUMN IF NOT EXISTS `is_lop` TINYINT(1) NOT NULL DEFAULT 0;
UPDATE `ohrm_leave_type`
    SET `is_lop` = 1, `exclude_in_reports_if_no_entitlement` = 1
    WHERE LOWER(`name`) LIKE '%lop%' OR LOWER(`name`) LIKE '%loss of pay%';
INSERT INTO `ohrm_leave_type` (`name`, `deleted`, `exclude_in_reports_if_no_entitlement`, `operational_country_id`, `is_lop`)
SELECT 'Loss of Pay (LOP)', 0, 1, NULL, 1
WHERE NOT EXISTS (SELECT 1 FROM `ohrm_leave_type` WHERE `deleted` = 0 AND `is_lop` = 1);

INSERT INTO `ohrm_leave_type` (`name`, `deleted`, `exclude_in_reports_if_no_entitlement`, `operational_country_id`, `is_lop`)
SELECT 'Maternity Leave', 0, 0, NULL, 0
WHERE NOT EXISTS (SELECT 1 FROM `ohrm_leave_type` WHERE `deleted` = 0 AND LOWER(`name`) LIKE '%maternity%');

INSERT INTO `ohrm_leave_type` (`name`, `deleted`, `exclude_in_reports_if_no_entitlement`, `operational_country_id`, `is_lop`)
SELECT 'Paternity Leave', 0, 0, NULL, 0
WHERE NOT EXISTS (SELECT 1 FROM `ohrm_leave_type` WHERE `deleted` = 0 AND LOWER(`name`) LIKE '%paternity%');

INSERT INTO `ohrm_leave_type` (`name`, `deleted`, `exclude_in_reports_if_no_entitlement`, `operational_country_id`, `is_lop`)
SELECT 'Comp Off', 0, 0, NULL, 0
WHERE NOT EXISTS (SELECT 1 FROM `ohrm_leave_type` WHERE `deleted` = 0 AND (LOWER(`name`) LIKE '%comp off%' OR LOWER(`name`) LIKE '%compoff%' OR LOWER(`name`) LIKE '%compensatory%'));

-- 9c. Employee (ESS) Self-Service & Leave Policy Adjustments
UPDATE `ohrm_user_role_data_group` urdg
JOIN `ohrm_data_group` dg ON urdg.`data_group_id` = dg.`id`
SET urdg.`can_update` = 1
WHERE urdg.`user_role_id` = 2
  AND dg.`name` IN ('personal_information', 'apiv2_pim_employee_personal_detail', 'personal_custom_fields');

-- 9d. Employee Profile Update Requests (Admin Approval Workflow)
CREATE TABLE IF NOT EXISTS `ohrm_emp_profile_update_request` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `emp_number` INT NOT NULL,
    `section` VARCHAR(40) NOT NULL DEFAULT 'personal_details',
    `current_data` LONGTEXT NOT NULL,
    `requested_data` LONGTEXT NOT NULL,
    `status` VARCHAR(20) NOT NULL DEFAULT 'PENDING',
    `requested_by` INT NULL,
    `reviewed_by` INT NULL,
    `review_comment` VARCHAR(500) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `reviewed_at` DATETIME NULL,
    PRIMARY KEY (`id`),
    KEY `idx_emp_status` (`emp_number`, `status`),
    KEY `idx_status_created` (`status`, `created_at`),
    CONSTRAINT `fk_epur_emp` FOREIGN KEY (`emp_number`) REFERENCES `hs_hr_employee` (`emp_number`) ON DELETE CASCADE,
    CONSTRAINT `fk_epur_req_by` FOREIGN KEY (`requested_by`) REFERENCES `ohrm_user` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_epur_rev_by` FOREIGN KEY (`reviewed_by`) REFERENCES `ohrm_user` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `ohrm_api_permission` (`api_name`, `module_id`, `data_group_id`)
SELECT 'OrangeHRM\\Pim\\Api\\ProfileUpdateRequestAPI', (SELECT `id` FROM `ohrm_module` WHERE `name` = 'pim' LIMIT 1), (SELECT `data_group_id` FROM `ohrm_api_permission` WHERE `api_name` = 'OrangeHRM\\Pim\\Api\\EmployeePersonalDetailAPI' LIMIT 1)
WHERE NOT EXISTS (SELECT 1 FROM `ohrm_api_permission` WHERE `api_name` = 'OrangeHRM\\Pim\\Api\\ProfileUpdateRequestAPI');

INSERT INTO `ohrm_user_role_data_group` (`user_role_id`, `data_group_id`, `can_read`, `can_create`, `can_update`, `can_delete`, `self`)
SELECT r.id, dg.id, 1, 0, 1, 0, 1
FROM `ohrm_user_role` r
JOIN `ohrm_data_group` dg ON dg.name IN ('personal_information', 'apiv2_pim_employee_personal_detail', 'contact_details', 'apiv2_pim_employee_contact_detail')
WHERE r.is_predefined = 0
  AND EXISTS (
      SELECT 1 FROM `ohrm_user_role_screen` urs
      JOIN `ohrm_screen` s ON urs.screen_id = s.id
      WHERE urs.user_role_id = r.id AND s.action_url = 'viewMyDetails'
  )
  AND NOT EXISTS (
      SELECT 1 FROM `ohrm_user_role_data_group` ex
      WHERE ex.user_role_id = r.id AND ex.data_group_id = dg.id
  );
UPDATE `ohrm_user_role_data_group` urdg
JOIN `ohrm_user_role` r ON urdg.user_role_id = r.id
JOIN `ohrm_data_group` dg ON urdg.data_group_id = dg.id
SET urdg.can_read = 1, urdg.can_update = 1
WHERE r.is_predefined = 0
  AND dg.name IN ('personal_information', 'apiv2_pim_employee_personal_detail', 'contact_details', 'apiv2_pim_employee_contact_detail')
  AND EXISTS (
      SELECT 1 FROM `ohrm_user_role_screen` urs
      JOIN `ohrm_screen` s ON urs.screen_id = s.id
      WHERE urs.user_role_id = r.id AND s.action_url = 'viewMyDetails'
  );

UPDATE `ohrm_module_default_page`
SET `action` = 'leave/applyLeave'
WHERE `user_role_id` = 2
  AND `module_id` = (SELECT `id` FROM `ohrm_module` WHERE `name` = 'leave' LIMIT 1);

UPDATE `ohrm_menu_item`
SET `menu_title` = 'My Leave & Entitlements'
WHERE `menu_title` IN ('My Entitlements', 'My Leave & Entitlements') AND `level` = 3;

UPDATE `ohrm_menu_item`
SET `status` = 0
WHERE `menu_title` = 'My Leave Entitlements and Usage Report' AND `level` = 3;

INSERT INTO `ohrm_workflow_state_machine` (`workflow`, `state`, `role`, `action`, `resulting_state`, `roles_to_notify`, `priority`)
SELECT 4, 'TAKEN', 'ESS', 'CANCEL', 'CANCELLED', '', 0
WHERE NOT EXISTS (
    SELECT 1 FROM `ohrm_workflow_state_machine`
    WHERE `workflow` = 4 AND `state` = 'TAKEN' AND `role` = 'ESS' AND `action` = 'CANCEL'
);

-- Side panel: Punch Report
SET @scr_punch_mod := (SELECT `id` FROM `ohrm_screen` WHERE `module_id` = @mod_punch AND `action_url` = 'viewPunchReportModule' LIMIT 1);
SET @scr_punch_daily := (SELECT `id` FROM `ohrm_screen` WHERE `module_id` = @mod_punch AND `action_url` = 'viewDailyPunchReport' LIMIT 1);

INSERT INTO `ohrm_menu_item` (`menu_title`, `screen_id`, `parent_id`, `level`, `order_hint`, `status`, `additional_params`)
SELECT 'Punch Report', @scr_punch_mod, NULL, 1, 710, 1, '{"icon":"attendance"}'
WHERE NOT EXISTS (SELECT 1 FROM `ohrm_menu_item` WHERE `menu_title` = 'Punch Report' AND `level` = 1);
UPDATE `ohrm_menu_item` SET `order_hint` = 710 WHERE `menu_title` = 'Punch Report' AND `level` = 1;

SET @menu_punch := (SELECT `id` FROM `ohrm_menu_item` WHERE `menu_title` = 'Punch Report' AND `level` = 1 LIMIT 1);
INSERT INTO `ohrm_menu_item` (`menu_title`, `screen_id`, `parent_id`, `level`, `order_hint`, `status`, `additional_params`)
SELECT 'Daily Punch Report', @scr_punch_daily, @menu_punch, 2, 100, 1, NULL
WHERE @menu_punch IS NOT NULL
AND NOT EXISTS (SELECT 1 FROM `ohrm_menu_item` WHERE `menu_title` = 'Daily Punch Report' AND `parent_id` = @menu_punch);

-- Side panel: Documents
SET @scr_docs_mod := (SELECT `id` FROM `ohrm_screen` WHERE `module_id` = @mod_docs AND `action_url` = 'viewDocumentsModule' LIMIT 1);
SET @scr_docs_manage := (SELECT `id` FROM `ohrm_screen` WHERE `module_id` = @mod_docs AND `action_url` = 'viewDocuments' LIMIT 1);
SET @scr_docs_my := (SELECT `id` FROM `ohrm_screen` WHERE `module_id` = @mod_docs AND `action_url` = 'myDocuments' LIMIT 1);

INSERT INTO `ohrm_menu_item` (`menu_title`, `screen_id`, `parent_id`, `level`, `order_hint`, `status`, `additional_params`)
SELECT 'Documents', @scr_docs_mod, NULL, 1, 720, 1, '{"icon":"newspaper"}'
WHERE NOT EXISTS (SELECT 1 FROM `ohrm_menu_item` WHERE `menu_title` = 'Documents' AND `level` = 1);
UPDATE `ohrm_menu_item` SET `order_hint` = 720 WHERE `menu_title` = 'Documents' AND `level` = 1;

SET @menu_docs := (SELECT `id` FROM `ohrm_menu_item` WHERE `menu_title` = 'Documents' AND `level` = 1 LIMIT 1);
INSERT INTO `ohrm_menu_item` (`menu_title`, `screen_id`, `parent_id`, `level`, `order_hint`, `status`, `additional_params`)
SELECT 'Manage Documents', @scr_docs_manage, @menu_docs, 2, 100, 1, NULL
WHERE @menu_docs IS NOT NULL
AND NOT EXISTS (SELECT 1 FROM `ohrm_menu_item` WHERE `menu_title` = 'Manage Documents' AND `parent_id` = @menu_docs);

INSERT INTO `ohrm_menu_item` (`menu_title`, `screen_id`, `parent_id`, `level`, `order_hint`, `status`, `additional_params`)
SELECT 'My Documents', @scr_docs_my, @menu_docs, 2, 200, 1, NULL
WHERE @menu_docs IS NOT NULL
AND NOT EXISTS (SELECT 1 FROM `ohrm_menu_item` WHERE `menu_title` = 'My Documents' AND `parent_id` = @menu_docs);

-- Side panel: Payroll (hidden by default unless module enabled)
SET @scr_pay_mod := (SELECT `id` FROM `ohrm_screen` WHERE `module_id` = @mod_payroll AND `action_url` = 'viewPayrollModule' LIMIT 1);
SET @scr_pay_runs := (SELECT `id` FROM `ohrm_screen` WHERE `module_id` = @mod_payroll AND `action_url` = 'viewPayrollRuns' LIMIT 1);
SET @scr_pay_comp := (SELECT `id` FROM `ohrm_screen` WHERE `module_id` = @mod_payroll AND `action_url` = 'viewComponents' LIMIT 1);
SET @scr_pay_my := (SELECT `id` FROM `ohrm_screen` WHERE `module_id` = @mod_payroll AND `action_url` = 'myPayslips' LIMIT 1);

INSERT INTO `ohrm_menu_item` (`menu_title`, `screen_id`, `parent_id`, `level`, `order_hint`, `status`, `additional_params`)
SELECT 'Payroll', @scr_pay_mod, NULL, 1, 730, 1, '{"icon":"claim"}'
WHERE NOT EXISTS (SELECT 1 FROM `ohrm_menu_item` WHERE `menu_title` = 'Payroll' AND `level` = 1);
UPDATE `ohrm_menu_item` SET `order_hint` = 730 WHERE `menu_title` = 'Payroll' AND `level` = 1;

SET @menu_pay := (SELECT `id` FROM `ohrm_menu_item` WHERE `menu_title` = 'Payroll' AND `level` = 1 LIMIT 1);
INSERT INTO `ohrm_menu_item` (`menu_title`, `screen_id`, `parent_id`, `level`, `order_hint`, `status`, `additional_params`)
SELECT 'Payroll Runs', @scr_pay_runs, @menu_pay, 2, 100, 1, NULL
WHERE @menu_pay IS NOT NULL
AND NOT EXISTS (SELECT 1 FROM `ohrm_menu_item` WHERE `menu_title` = 'Payroll Runs' AND `parent_id` = @menu_pay);

INSERT INTO `ohrm_menu_item` (`menu_title`, `screen_id`, `parent_id`, `level`, `order_hint`, `status`, `additional_params`)
SELECT 'Salary Components', @scr_pay_comp, @menu_pay, 2, 200, 1, NULL
WHERE @menu_pay IS NOT NULL
AND NOT EXISTS (SELECT 1 FROM `ohrm_menu_item` WHERE `menu_title` = 'Salary Components' AND `parent_id` = @menu_pay);

INSERT INTO `ohrm_menu_item` (`menu_title`, `screen_id`, `parent_id`, `level`, `order_hint`, `status`, `additional_params`)
SELECT 'My Payslips', @scr_pay_my, @menu_pay, 2, 300, 1, NULL
WHERE @menu_pay IS NOT NULL
AND NOT EXISTS (SELECT 1 FROM `ohrm_menu_item` WHERE `menu_title` = 'My Payslips' AND `parent_id` = @menu_pay);

-- Admin -> User Management -> User Roles
SET @scr_user_roles := (SELECT `id` FROM `ohrm_screen` WHERE `module_id` = @mod_admin AND `action_url` = 'viewUserRoles' LIMIT 1);
SET @menu_um := (SELECT `id` FROM `ohrm_menu_item` WHERE `menu_title` = 'User Management' AND `level` = 2 LIMIT 1);
INSERT INTO `ohrm_menu_item` (`menu_title`, `screen_id`, `parent_id`, `level`, `order_hint`, `status`, `additional_params`)
SELECT 'User Roles', @scr_user_roles, @menu_um, 3, 200, 1, NULL
WHERE @menu_um IS NOT NULL AND @scr_user_roles IS NOT NULL
AND NOT EXISTS (SELECT 1 FROM `ohrm_menu_item` WHERE `menu_title` = 'User Roles' AND `parent_id` = @menu_um);

-- 9e. Remove Admin-only API access that earlier versions copied into every custom role
DELETE urdg FROM `ohrm_user_role_data_group` urdg
JOIN `ohrm_user_role` r ON urdg.user_role_id = r.id
JOIN `ohrm_api_permission` ap ON ap.data_group_id = urdg.data_group_id
WHERE r.is_predefined = 0
  AND ap.api_name IN (
      'OrangeHRM\\OpenidAuthentication\\Api\\ProviderAPI',
      'OrangeHRM\\Dashboard\\Api\\AdminAttendanceMonitorAPI',
      'OrangeHRM\\Dashboard\\Api\\EmployeeOnLeaveTodayConfigAPI'
  );
DELETE urdg FROM `ohrm_user_role_data_group` urdg
JOIN `ohrm_user_role` r ON urdg.user_role_id = r.id
JOIN `ohrm_data_group` dg ON urdg.data_group_id = dg.id
WHERE r.is_predefined = 0
  AND dg.name = 'dashboard_employees_on_leave_today_config';

-- 9f. Give existing custom roles the APIs their granted screens call (missing from earlier role mappings)
INSERT INTO `ohrm_user_role_data_group` (`user_role_id`, `data_group_id`, `can_read`, `can_create`, `can_update`, `can_delete`, `self`)
SELECT DISTINCT r.id, src.data_group_id, src.can_read, src.can_create, src.can_update, src.can_delete, src.self
FROM `ohrm_user_role` r
JOIN `ohrm_user_role_screen` urs ON urs.user_role_id = r.id AND urs.can_read = 1
JOIN `ohrm_screen` s ON s.id = urs.screen_id
JOIN `ohrm_module` m ON m.id = s.module_id
JOIN `ohrm_api_permission` ap ON (
       (m.name = 'attendance' AND s.action_url = 'viewAttendanceRecord'
        AND ap.api_name = 'OrangeHRM\\Attendance\\Api\\EmployeeAttendanceSummaryAPI')
    OR (m.name = 'leave' AND s.action_url = 'viewLeaveList'
        AND ap.api_name = 'OrangeHRM\\Leave\\Api\\EmployeeLeaveAPI')
    OR (m.name = 'leave' AND s.action_url = 'assignLeave'
        AND ap.api_name IN (
            'OrangeHRM\\Leave\\Api\\EligibleLeaveTypeAPI',
            'OrangeHRM\\Leave\\Api\\LeaveBalanceAPI',
            'OrangeHRM\\Leave\\Api\\LeaveOverlapAPI',
            'OrangeHRM\\Pim\\Api\\EmployeeWorkShiftAPI'
        ))
    OR (m.name = 'leave' AND s.action_url = 'editLeaveEntitlement'
        AND ap.api_name = 'OrangeHRM\\Leave\\Api\\ValidationLeaveEntitlementValueAPI')
)
JOIN `ohrm_user_role_data_group` src ON src.data_group_id = ap.data_group_id AND src.user_role_id = 1
WHERE r.is_predefined = 0
  AND NOT EXISTS (
      SELECT 1 FROM `ohrm_user_role_data_group` ex
      WHERE ex.user_role_id = r.id AND ex.data_group_id = src.data_group_id AND ex.self = src.self
  );

-- 9g. Give existing custom roles the detail screens opened from the list screens they already have
-- (Admin only had these two through ESS, so there was nothing for custom roles to copy)
INSERT INTO `ohrm_user_role_screen` (`user_role_id`, `screen_id`, `can_read`, `can_create`, `can_update`, `can_delete`)
SELECT 1, s.id, 1, 0, 0, 0
FROM `ohrm_screen` s
JOIN `ohrm_module` m ON m.id = s.module_id AND m.name = 'time'
WHERE s.action_url IN ('viewTimesheet', 'editTimesheet')
  AND NOT EXISTS (
      SELECT 1 FROM `ohrm_user_role_screen` ex WHERE ex.user_role_id = 1 AND ex.screen_id = s.id
  );
INSERT INTO `ohrm_user_role_screen` (`user_role_id`, `screen_id`, `can_read`, `can_create`, `can_update`, `can_delete`)
SELECT DISTINCT r.id, src.screen_id, src.can_read, src.can_create, src.can_update, src.can_delete
FROM `ohrm_user_role` r
JOIN `ohrm_user_role_screen` urs ON urs.user_role_id = r.id AND urs.can_read = 1
JOIN `ohrm_screen` s ON s.id = urs.screen_id
JOIN `ohrm_module` m ON m.id = s.module_id AND m.name = 'time'
JOIN `ohrm_screen` t ON t.module_id = m.id AND (
       (s.action_url = 'viewEmployeeTimesheet' AND t.action_url IN ('viewTimesheet', 'editTimesheet'))
    OR (s.action_url = 'viewCustomers' AND t.action_url = 'addCustomer')
)
JOIN `ohrm_user_role_screen` src ON src.screen_id = t.id AND src.user_role_id = 1
WHERE r.is_predefined = 0
  AND NOT EXISTS (
      SELECT 1 FROM `ohrm_user_role_screen` ex WHERE ex.user_role_id = r.id AND ex.screen_id = t.id
  );

-- 9h. Give existing custom roles with the Daily Punch Report the data for its Punch Records and Hours Summary tabs
INSERT INTO `ohrm_user_role_data_group` (`user_role_id`, `data_group_id`, `can_read`, `can_create`, `can_update`, `can_delete`, `self`)
SELECT DISTINCT r.id, src.data_group_id, src.can_read, src.can_create, src.can_update, src.can_delete, src.self
FROM `ohrm_user_role` r
JOIN `ohrm_user_role_screen` urs ON urs.user_role_id = r.id AND urs.can_read = 1
JOIN `ohrm_screen` s ON s.id = urs.screen_id AND s.action_url = 'viewDailyPunchReport'
JOIN `ohrm_data_group` dg
LEFT JOIN `ohrm_api_permission` ap ON ap.data_group_id = dg.id
JOIN `ohrm_user_role_data_group` src ON src.data_group_id = dg.id AND src.user_role_id = 1
WHERE r.is_predefined = 0
  AND (
      dg.name = 'attendance_summary'
      OR ap.api_name IN (
          'OrangeHRM\\Attendance\\Api\\EmployeeAttendanceSummaryAPI',
          'OrangeHRM\\Time\\Api\\TimeReportAPI',
          'OrangeHRM\\Time\\Api\\TimeReportDataAPI'
      )
  )
  AND NOT EXISTS (
      SELECT 1 FROM `ohrm_user_role_data_group` ex
      WHERE ex.user_role_id = r.id AND ex.data_group_id = src.data_group_id AND ex.self = src.self
  );

-- 10. Annular Blue Corporate Branding Theme
UPDATE `ohrm_theme`
SET `variables` = '{"primaryColor":"#0ea5e9","primaryFontColor":"#FFFFFF","secondaryColor":"#0284c7","secondaryFontColor":"#FFFFFF","primaryGradientStartColor":"#0ea5e9","primaryGradientEndColor":"#0284c7"}',
    `show_social_media_icons` = 0
WHERE `theme_name` IN ('default', 'custom');
