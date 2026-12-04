-- Migration: Add Universal QR Status Finder (`qr_finder.view`) permission for selective staff access

INSERT IGNORE INTO `permissions` (`module`, `action`, `description`, `slug`, `created_at`) VALUES
  ('qr_finder', 'view', 'Access Universal QR Status Finder & Export Trace Report', 'qr_finder.view', NOW());

-- Grant QR Finder permission to Super Admin / Admin roles by default; other staff get it only when assigned
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT r.id, p.id
FROM `roles` r
JOIN `permissions` p ON p.module = 'qr_finder'
WHERE r.slug IN ('super-admin', 'super_admin', 'admin') OR r.id IN (1, 2);
