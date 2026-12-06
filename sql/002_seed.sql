-- Seed: permissions, Vimascope tenant, system roles, Super Admin
-- Default login: admin@vimascope.local / Admin@12345

SET NAMES utf8mb4;

INSERT INTO permissions (slug, name, module) VALUES
('dashboard.view', 'View dashboard', 'core'),
('users.manage', 'Manage users', 'core'),
('roles.manage', 'Manage roles', 'core'),
('employees.manage', 'Manage employees', 'directory'),
('departments.manage', 'Manage departments', 'directory'),
('projects.manage', 'Manage projects', 'tasks'),
('tasks.manage', 'Manage tasks', 'tasks'),
('tasks.own', 'Work on own tasks', 'tasks'),
('machines.manage', 'Manage machines', 'store'),
('parts.manage', 'Manage parts', 'store'),
('passes.manage', 'Create/manage passes', 'store'),
('passes.verify', 'Verify returned parts', 'store'),
('gate.scan', 'Scan gate passes', 'gate'),
('vendors.manage', 'Manage vendors', 'store'),
('reports.view', 'View reports', 'reports'),
('settings.manage', 'Manage tenant settings', 'core')
ON DUPLICATE KEY UPDATE name = VALUES(name);

INSERT INTO tenants (id, name, slug, domain, subdomain, is_active)
VALUES (1, 'Vimascope', 'vimascope', 'localhost', 'vimascope', 1)
ON DUPLICATE KEY UPDATE name = VALUES(name), is_active = 1;

INSERT INTO tenant_settings (tenant_id, setting_key, setting_value) VALUES
(1, 'app_name', 'Vimascope Ops'),
(1, 'primary_color', '#1f4b7a'),
(1, 'secondary_color', '#2f6f9f'),
(1, 'feature_whatsapp', '0'),
(1, 'feature_gps_gate', '0')
ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value);

INSERT INTO roles (tenant_id, name, slug, is_system) VALUES
(1, 'Super Admin', 'super_admin', 1),
(1, 'Management', 'management', 1),
(1, 'Supervisor', 'supervisor', 1),
(1, 'Employee', 'employee', 1),
(1, 'Store Keeper', 'store_keeper', 1),
(1, 'Gate Keeper', 'gate_keeper', 1)
ON DUPLICATE KEY UPDATE name = VALUES(name);

-- Map all permissions to Super Admin
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id
FROM roles r
CROSS JOIN permissions p
WHERE r.tenant_id = 1 AND r.slug = 'super_admin';

-- Management: broad view/manage except gate scan exclusivity
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id
FROM roles r
JOIN permissions p ON p.slug IN (
  'dashboard.view','employees.manage','departments.manage','projects.manage','tasks.manage',
  'machines.manage','parts.manage','passes.manage','vendors.manage','reports.view','settings.manage'
)
WHERE r.tenant_id = 1 AND r.slug = 'management';

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id
FROM roles r
JOIN permissions p ON p.slug IN ('dashboard.view','projects.manage','tasks.manage','tasks.own','reports.view')
WHERE r.tenant_id = 1 AND r.slug = 'supervisor';

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id
FROM roles r
JOIN permissions p ON p.slug IN ('dashboard.view','tasks.own')
WHERE r.tenant_id = 1 AND r.slug = 'employee';

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id
FROM roles r
JOIN permissions p ON p.slug IN (
  'dashboard.view','machines.manage','parts.manage','passes.manage','passes.verify','vendors.manage','reports.view'
)
WHERE r.tenant_id = 1 AND r.slug = 'store_keeper';

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id
FROM roles r
JOIN permissions p ON p.slug IN ('dashboard.view','gate.scan')
WHERE r.tenant_id = 1 AND r.slug = 'gate_keeper';

-- Password hash is set by scripts/install.php (default Admin@12345)
INSERT INTO users (tenant_id, name, email, password_hash, is_active)
VALUES (
  1,
  'Vimascope Admin',
  'admin@vimascope.local',
  '$2y$12$Bipp0y92C1yA7W1iqEsA3u1shZqL5SNcq2yGmAPpp9SuCFqhIh84m',
  1
)
ON DUPLICATE KEY UPDATE name = VALUES(name), is_active = 1;

INSERT IGNORE INTO user_roles (user_id, role_id)
SELECT u.id, r.id FROM users u
JOIN roles r ON r.tenant_id = u.tenant_id AND r.slug = 'super_admin'
WHERE u.email = 'admin@vimascope.local' AND u.tenant_id = 1;
