-- Solo lectura. Seleccionar primero u160243339_sfm en phpMyAdmin.
SELECT DATABASE() AS base, VERSION() AS motor;
SELECT COUNT(*) AS tablas FROM information_schema.tables WHERE table_schema=DATABASE() AND table_type='BASE TABLE';
SELECT migration,batch FROM migrations ORDER BY id;
SELECT trigger_name, event_manipulation FROM information_schema.triggers
 WHERE trigger_schema=DATABASE() AND event_object_table='audit_logs';
SELECT r.slug, COUNT(u.id) AS cuentas FROM roles r LEFT JOIN users u ON u.role_id=r.id GROUP BY r.id,r.slug ORDER BY r.id;
SELECT u.email, a.name AS area_gestionada FROM area_manager m
 JOIN users u ON u.id=m.user_id JOIN areas a ON a.id=m.area_id;
-- Esperado sin filas: gerentes sin área asignada.
SELECT u.id FROM users u LEFT JOIN area_manager m ON m.user_id=u.id
 WHERE u.role_id=3 GROUP BY u.id HAVING COUNT(m.area_id)=0;
