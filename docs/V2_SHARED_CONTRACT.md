# Academic Care V2 shared contract and implementation plan

## Baseline and approach
Existing v1 is copied without replacing it from the byte-identical 01_Academic_Care_Full_Project.zip and sibling work/academic-care. No Git repository exists; this isolated copy and archived baseline provide the snapshot. Keep native MVC/PDO/shared domain services, scheduling locks, stock reservations, T1–T11, four REST endpoints and existing emerald/cream UI. No SPA, new framework, live email, payment gateway or digital module uploads. Public academic services are free; tariffs are internal honor only.

## Ownership and integration
1. DB/catalog agent owns database/, app/Models/ModulModel.php, app/Services/ModulService.php, app/Services/CatalogService.php, app/Controllers/Web/CatalogController.php, routes/catalog.php, app/Views/catalog.php, catalog-detail.php, categories.php, modules.php, module.php, components/module-fields.php, tests/integration/catalog-v2.php.
2. Accounts/security agent owns app/Middleware/Auth.php and Session.php, app/Services/AccountService.php, RateLimiter.php, AuditService.php, app/Controllers/Web/AccountController.php, routes/accounts.php, app/Views/register.php, profile.php, users.php, user.php, reset-password.php, audit.php, tests/integration/accounts-v2.php, tests/unit/accounts-v2.php.
3. FAQ/support agent owns app/Services/FaqService.php, SupportService.php, app/Controllers/Web/HelpController.php, routes/help.php, app/Views/faq.php, faq-manage.php, help.php, tickets.php, ticket.php, tests/integration/help-v2.php.
4. Root owns all other existing role/domain/honor changes, public/index.php, routes/web.php, base layout, CSS/JS, integration/QA/docs/packaging. Do not change another owner's files; communicate contract changes.

## Schema contract (new columns/tables use these exact names)
- Roles peran: id 1 MAHASISWA, id 2 DOSEN, id 3 ADMIN_MASTER; old id4 accounts map to id3, retaining user IDs. Mentor columns/foreign keys named mentor_id are historical domain names, not a fourth role. User-facing labels say dosen/tutor.
- pengguna: add nim VARCHAR(32) NULL UNIQUE, auth_version INT UNSIGNED NOT NULL DEFAULT 1. MAHASISWA registrations require a 5–32 digit string NIM; existing students missing NIM remain NULL (no invented academic identity). Nonstudents NIM NULL. Public registration never accepts role privileges. Dosen demo mapping is simulation only.
- audit_log: id BIGINT UNSIGNED AUTO_INCREMENT PK, aktor_id INT UNSIGNED NULL FK pengguna, aksi VARCHAR(80), objek VARCHAR(80), objek_id INT UNSIGNED NULL, detail TEXT NULL, dibuat_pada DATETIME NOT NULL.
- rate_limit: kunci CHAR(64) PK, percobaan INT UNSIGNED NOT NULL, mulai_pada DATETIME NOT NULL. Database-backed throttling; hash request/IP keys. No request secrets logged.
- password_reset: id INT UNSIGNED AUTO_INCREMENT PK, pengguna_id INT UNSIGNED FK, token_hash CHAR(64) UNIQUE, kedaluwarsa_pada DATETIME, digunakan_pada DATETIME NULL, dibuat_oleh_id INT UNSIGNED FK, dibuat_pada DATETIME. Admin generates one-use expiring reset link to hand to verified owner; no pretend email.
- semester: id INT UNSIGNED AUTO_INCREMENT PK, nomor TINYINT UNSIGNED UNIQUE (1–14), nama VARCHAR(60), aktif TINYINT DEFAULT 1.
- mata_kuliah: id INT UNSIGNED AUTO_INCREMENT PK, semester_id INT UNSIGNED FK semester, kode VARCHAR(24) UNIQUE, nama VARCHAR(120), aktif TINYINT DEFAULT 1.
- modul: add mata_kuliah_id INT UNSIGNED FK mata_kuliah (NOT NULL after safe legacy mapping), deskripsi TEXT NULL, pembuat_id INT UNSIGNED NULL FK pengguna, dibuat_pada DATETIME DEFAULT CURRENT_TIMESTAMP. Semester obtained by join, no duplicate semester on module. Legacy modules map to explicit legacy/demo category. Dosen may create modules and modify/receive stock ONLY own modules; admin all. Public detail omits stock mutations/actor data.
- faq_kategori: id INT UNSIGNED AUTO_INCREMENT PK, nama VARCHAR(80) UNIQUE.
- faq: id INT UNSIGNED AUTO_INCREMENT PK, kategori_id INT UNSIGNED FK faq_kategori, pembuat_id INT UNSIGNED FK pengguna, diperbarui_oleh_id INT UNSIGNED FK pengguna, pertanyaan VARCHAR(255), jawaban TEXT, status ENUM('DRAFT','PUBLIK'), urutan INT DEFAULT 0, dibuat_pada DATETIME, diperbarui_pada DATETIME. Teacher controls own FAQ; admin all. Plain text escaped output.
- tiket_bantuan: id INT UNSIGNED AUTO_INCREMENT PK, pengguna_id INT UNSIGNED FK pengguna, dosen_id INT UNSIGNED NULL FK pengguna, judul VARCHAR(160), kategori VARCHAR(60), deskripsi TEXT, status ENUM('TERBUKA','DIPROSES','MENUNGGU_PENGGUNA','SELESAI','DITUTUP'), dibuat_pada DATETIME, diperbarui_pada DATETIME. Academic categories: Konsultasi dan tutoring, Jadwal pendampingan, Modul pembelajaran. Others admin only. Assignment explicit by admin; teacher assigned academic only; student own only; no replies on SELESAI/DITUTUP (admin may reopen via valid transition).
- balasan_tiket: id INT UNSIGNED AUTO_INCREMENT PK, tiket_id INT UNSIGNED FK, penulis_id INT UNSIGNED FK pengguna, isi TEXT, dibuat_pada DATETIME.
- honor status BELUM_DIBAYAR / SUDAH_DIBAYAR; retain historical fields dicairkan_pada and dicairkan_oleh_id as payment metadata to avoid needless destructive migration, add catatan_pembayaran VARCHAR(500) NULL. Unique sesi_id remains. Dosen sees ONLY own honor, admin all; students no amounts/tariffs. Payment method pay(actor,id,input=[]), DB row lock rejects duplicate. Filters status,dosen_id,dari,sampai.

## Controller contract
New controllers construct with (PDO $db, ?array $actor). Route closures return function(Router $router, Controller $controller): void and register own paths. Root will instantiate via public/index.php, not agents.
Use Response::view($view,$title,$data,$actor), Response::redirect, e(), url(), csrf_field(). Every mutation POST requires Session::verify; use existing 409/422 errors and _SESSION flash/errors/old handling. NEVER put password values in old, flash, audit, URL. Auth::current() must return nim and invalidate stale auth_version on change/deactivation. existing login delegated to Auth; root retains WebController::login.
- accounts: GET/POST /daftar, GET/POST /profil, POST /profil/password, GET /pengguna, POST /pengguna, GET /pengguna/{id}, POST /pengguna/{id}/ubah, POST /pengguna/{id}/reset, GET/POST /reset-password, GET /audit-log.
- help: GET /faq, GET/POST /kelola-faq, POST /kelola-faq/{id}, POST /kelola-faq/kategori, GET /pusat-bantuan, GET/POST /bantuan, GET /bantuan/{id}, POST /bantuan/{id}/balas, POST /bantuan/{id}/status, POST /bantuan/{id}/tugaskan.
- catalog: GET /katalog-modul (root replaces existing), GET /katalog-modul/{id}, GET/POST /kategori-akademik, POST /kategori-akademik/{type}/{id}. Existing /modul create/update/delete/stock stay root WebController calling ModulService; agent supplies own-scoped management views and service restrictions. CatalogController supplies catalog(), detail(id), categories(), createCategory(), updateCategory(type,id).
New views should reuse existing .panel .page-heading .field .button .data-table .empty-state classes; owners may supply namespaced additions to root separately. Only root edits global CSS/JS and navigation.

## Tests and runtime
C:/xampp/php/php.exe PHP8.2; MariaDB C:/xampp/mysql/bin. Never touch original DB. Root creates new local-only DB and server for this copy. Tests load tests/bootstrap.php and App/Core/Database.php config through ACADEMIC_CARE_DSN/user/password. Agents write meaningful red tests before implementation, save red and green outputs under evidence/v2/ (no secrets). Root supplies PDO test DB soon. SQL must support MariaDB10.4 and MySQL8.0.16+; safe one-way migration preflight and backup, no claims all DDL rollback. Schema installed twice: fresh and v1 upgrade, verify retained IDs/status/history/stock. Do not delete original data. No source config/password/runtime data in packages.

## Execution plan and acceptance
- [x] Audit all old source groups, blueprint T1–T11 and existing test evidence; snapshot exact baseline.
- [x] Add failing tests for registration ownership/role guards, published FAQ, ticket ownership, catalog hierarchy, personal honor access.
- [x] Build non-destructive migration + independent fresh schema/demo + verification/reset guarded CLI.
- [x] Implement account/security; FAQ/support; catalog/teacher ownership in parallel using contract above.
- [x] Root remaps all active roles, adapts existing scheduling/domain and honor payment, integrates routes/navigation/UI.
- [x] Test PHP lint, old T1–T11 regressions adapted only where requirements changed, v2 service/HTTP tests, hostile direct requests, fresh/upgrade DB parity and concurrency.
- [x] Browser test student registration + all role workspaces + CRUD + help/catalog at 390/768/1366/1920; record actual screenshots/console.
- [x] Fresh security/code review, resolve significant findings, rerun affected tests.
- [x] Update docs/ERD/data dictionary/migration guide/test report; package eight ZIPs + README, upgrade tied to exact v1 baseline hashes.

## Review focus
Privilege escalation via posted role; stale sessions after disable/reset/role change; last-active-admin concurrency; IDOR across FAQ/tickets/honor/modules; preservation of aggregate stock and one-honor-per-session under concurrent operations. These require executable tests, not only hidden menus.
