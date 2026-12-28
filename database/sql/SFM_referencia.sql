-- Referencia de las migraciones del proyecto completo. NO importar junto con Artisan.
-- Solo para revisar SQL. La tabla de control migrations la administra Laravel.

-- 0001_01_01_000000_create_users_table.php
create table `users` (`id` bigint unsigned not null auto_increment primary key, `name` varchar(255) not null, `email` varchar(255) not null, `email_verified_at` timestamp null, `password` varchar(255) not null, `remember_token` varchar(100) null, `created_at` timestamp null, `updated_at` timestamp null) default character set utf8mb4 collate 'utf8mb4_unicode_ci';
alter table `users` add unique `users_email_unique`(`email`);
create table `password_reset_tokens` (`email` varchar(255) not null, `token` varchar(255) not null, `created_at` timestamp null, primary key (`email`)) default character set utf8mb4 collate 'utf8mb4_unicode_ci';
create table `sessions` (`id` varchar(255) not null, `user_id` bigint unsigned null, `ip_address` varchar(45) null, `user_agent` text null, `payload` longtext not null, `last_activity` int not null, primary key (`id`)) default character set utf8mb4 collate 'utf8mb4_unicode_ci';
alter table `sessions` add index `sessions_user_id_index`(`user_id`);
alter table `sessions` add index `sessions_last_activity_index`(`last_activity`);

-- 0001_01_01_000001_create_cache_table.php
create table `cache` (`key` varchar(255) not null, `value` mediumtext not null, `expiration` int not null, primary key (`key`)) default character set utf8mb4 collate 'utf8mb4_unicode_ci';
alter table `cache` add index `cache_expiration_index`(`expiration`);
create table `cache_locks` (`key` varchar(255) not null, `owner` varchar(255) not null, `expiration` int not null, primary key (`key`)) default character set utf8mb4 collate 'utf8mb4_unicode_ci';
alter table `cache_locks` add index `cache_locks_expiration_index`(`expiration`);

-- 0001_01_01_000002_create_jobs_table.php
create table `jobs` (`id` bigint unsigned not null auto_increment primary key, `queue` varchar(255) not null, `payload` longtext not null, `attempts` tinyint unsigned not null, `reserved_at` int unsigned null, `available_at` int unsigned not null, `created_at` int unsigned not null) default character set utf8mb4 collate 'utf8mb4_unicode_ci';
alter table `jobs` add index `jobs_queue_index`(`queue`);
create table `job_batches` (`id` varchar(255) not null, `name` varchar(255) not null, `total_jobs` int not null, `pending_jobs` int not null, `failed_jobs` int not null, `failed_job_ids` longtext not null, `options` mediumtext null, `cancelled_at` int null, `created_at` int not null, `finished_at` int null, primary key (`id`)) default character set utf8mb4 collate 'utf8mb4_unicode_ci';
create table `failed_jobs` (`id` bigint unsigned not null auto_increment primary key, `uuid` varchar(255) not null, `connection` text not null, `queue` text not null, `payload` longtext not null, `exception` longtext not null, `failed_at` timestamp not null default CURRENT_TIMESTAMP) default character set utf8mb4 collate 'utf8mb4_unicode_ci';
alter table `failed_jobs` add unique `failed_jobs_uuid_unique`(`uuid`);

-- 2026_12_28_000001_create_sfm_catalogs.php
create table `roles` (`id` tinyint unsigned not null, `slug` varchar(32) not null, `name` varchar(80) not null, `hierarchy_level` tinyint unsigned not null, primary key (`id`)) default character set utf8mb4 collate 'utf8mb4_unicode_ci';
alter table `roles` add unique `roles_slug_unique`(`slug`);
insert into `roles` (`hierarchy_level`, `id`, `name`, `slug`) values (10, 1, 'Usuario estándar', 'usuario'), (20, 2, 'Jefe de área', 'jefe'), (30, 3, 'Gerente', 'gerente'), (40, 4, 'Administrador', 'admin');
create table `areas` (`id` bigint unsigned not null auto_increment primary key, `name` varchar(100) not null, `active` tinyint(1) not null default '1', `created_at` timestamp null, `updated_at` timestamp null) default character set utf8mb4 collate 'utf8mb4_unicode_ci';
alter table `areas` add unique `areas_name_unique`(`name`);

-- 2026_12_28_000002_add_sfm_membership.php
alter table `users` add `role_id` tinyint unsigned not null;
alter table `users` add constraint `users_role_id_foreign` foreign key (`role_id`) references `roles` (`id`);
alter table `users` add `area_id` bigint unsigned null;
alter table `users` add constraint `users_area_id_foreign` foreign key (`area_id`) references `areas` (`id`);
alter table `users` add `active` tinyint(1) not null default '1';
alter table `users` add `session_version` int unsigned not null default '1';
alter table `users` add unique `sfm_user_role`(`id`, `role_id`);
alter table `users` add index `sfm_user_scope`(`area_id`, `role_id`, `active`);
create table `area_manager` (`user_id` bigint unsigned not null, `area_id` bigint unsigned not null, `role_id` tinyint unsigned not null default '3', primary key (`user_id`, `area_id`)) default character set utf8mb4 collate 'utf8mb4_unicode_ci';
alter table `area_manager` add constraint `area_manager_area_id_foreign` foreign key (`area_id`) references `areas` (`id`);
alter table `area_manager` add index `area_manager_area_id_user_id_index`(`area_id`, `user_id`);
alter table `area_manager` add constraint `sfm_manager_role` foreign key (`user_id`, `role_id`) references `users` (`id`, `role_id`);
ALTER TABLE users ADD CONSTRAINT sfm_user_area CHECK ((role_id IN (1,2) AND area_id IS NOT NULL) OR (role_id IN (3,4) AND area_id IS NULL));
ALTER TABLE area_manager ADD CONSTRAINT sfm_manager_only CHECK (role_id = 3);

-- 2026_12_28_000003_create_sfm_documents.php
create table `documents` (`id` char(36) not null, `user_id` bigint unsigned not null, `area_id` bigint unsigned null, `owner_role_id` tinyint unsigned not null, `original_name` varchar(160) not null, `stored_name` char(36) not null, `mime_type` varchar(100) not null, `size` int unsigned not null, `created_at` timestamp null, `updated_at` timestamp null, `deleted_at` timestamp null, `deleted_by` bigint unsigned null, primary key (`id`)) default character set utf8mb4 collate 'utf8mb4_unicode_ci';
alter table `documents` add constraint `documents_user_id_foreign` foreign key (`user_id`) references `users` (`id`);
alter table `documents` add constraint `documents_area_id_foreign` foreign key (`area_id`) references `areas` (`id`);
alter table `documents` add constraint `documents_owner_role_id_foreign` foreign key (`owner_role_id`) references `roles` (`id`);
alter table `documents` add constraint `documents_deleted_by_foreign` foreign key (`deleted_by`) references `users` (`id`);
alter table `documents` add index `sfm_docs_area`(`area_id`, `deleted_at`, `created_at`);
alter table `documents` add index `sfm_docs_owner`(`user_id`, `deleted_at`, `created_at`);
alter table `documents` add unique `documents_stored_name_unique`(`stored_name`);
ALTER TABLE documents ADD CONSTRAINT sfm_document_valid CHECK (size BETWEEN 1 AND 20971520 AND ((deleted_at IS NULL) = (deleted_by IS NULL)) AND ((owner_role_id = 4) = (area_id IS NULL)));

-- 2026_12_28_000004_create_sfm_audit_logs.php
create table `audit_logs` (`id` bigint unsigned not null auto_increment primary key, `created_at` datetime(6) not null, `action` varchar(40) not null, `user_id` bigint unsigned null, `user_snapshot` varchar(540) not null, `role_snapshot` varchar(32) null, `area_id` bigint unsigned null, `area_snapshot` varchar(100) null, `document_id` char(36) null, `file_snapshot` varchar(160) null, `ip_address` varchar(45) not null, `request_id` char(36) not null) default character set utf8mb4 collate 'utf8mb4_unicode_ci';
alter table `audit_logs` add index `sfm_audit_area`(`area_id`, `action`, `id`);
alter table `audit_logs` add index `sfm_audit_user`(`user_id`, `id`);
alter table `audit_logs` add index `sfm_audit_action`(`action`, `id`);
alter table `audit_logs` add index `audit_logs_document_id_index`(`document_id`);
alter table `audit_logs` add index `audit_logs_request_id_index`(`request_id`);

-- 2026_12_28_000005_protect_sfm_audit_logs.php
CREATE TRIGGER sfm_audit_no_update BEFORE UPDATE ON audit_logs FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Historial protegido';
CREATE TRIGGER sfm_audit_no_delete BEFORE DELETE ON audit_logs FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Historial protegido';
