INSERT IGNORE INTO permissions (module, action, description, slug, created_at)
VALUES ('media_manager', 'delete', 'Permanently delete unused archived images from storage', 'media_manager.delete', NOW());

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p
WHERE (r.id = 1 OR r.slug IN ('super-admin', 'super_admin', 'admin'))
  AND p.module = 'media_manager' AND p.action = 'delete';
