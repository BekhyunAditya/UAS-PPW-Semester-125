# Perubahan Academic Care V2

## Sebelum dan sesudah
| V1 | V2 |
|---|---|
| Akun demo tanpa registrasi | Registrasi mahasiswa+profil+password+admin akun/reset aman |
| Empat role operasional | Tiga role MAHASISWA/DOSEN/ADMIN_MASTER dan ownership ketat |
| Belum ada FAQ/tiket | FAQ dinamis+draf+publikasi, bantuan/tiket/assignment/percakapan |
| Katalog modul umum | Semester → mata kuliah → modul cetak, kategori dan stok |
| Honor hanya admin keuangan, status lama | Admin Master+dosen pribadi, filterWIB, status BELUM_DIBAYAR/SUDAH_DIBAYAR |
| Alur pengajuan/sesi/stok/REST | Dipertahankan, aktor dan enum disesuaikan serta diuji regresi |

Tidak ditemukan checkout/payment-gateway mahasiswa dalam baseline untuk dihapus; V2 secara eksplisit menyatakan gratis dan tetap memisahkan honor internal. Tidak ada fitur domain v1 yang dihapus. Namespaces MVC, public assets dan kontrak empat REST dipertahankan.

## File baseline yang berubah
- README.md
- app/Controllers/Api/ApiController.php
- app/Controllers/Web/WebController.php
- app/Middleware/Auth.php
- app/Middleware/Session.php
- app/Models/HonorModel.php
- app/Models/ModulModel.php
- app/Models/SesiModel.php
- app/Services/DomainService.php
- app/Services/HonorService.php
- app/Services/ModulService.php
- app/Services/PengajuanService.php
- app/Services/SesiService.php
- app/Views/application-form.php
- app/Views/application.php
- app/Views/applications.php
- app/Views/catalog.php
- app/Views/components/application-table.php
- app/Views/components/honor-table.php
- app/Views/components/module-fields.php
- app/Views/components/presentation.php
- app/Views/components/session-table.php
- app/Views/dashboard.php
- app/Views/home.php
- app/Views/honor.php
- app/Views/honors.php
- app/Views/hub.php
- app/Views/layouts/main.php
- app/Views/login.php
- app/Views/module.php
- app/Views/modules.php
- app/Views/session.php
- app/Views/sessions.php
- config/database.example.php
- database/demo.sql
- database/reset_demo.sql
- database/skema.sql
- database/verification.sql
- docs/API_DOCUMENTATION.md
- docs/ARCHITECTURE.md
- docs/BACKEND_GUIDE.md
- docs/BUG_REPORT.md
- docs/DATABASE.md
- docs/DEMO_GUIDE.md
- docs/FRONTEND_GUIDE.md
- docs/IMPLEMENTATION_PLAN.md
- docs/INTEGRATION_GUIDE.md
- docs/TECHNICAL_DECISIONS.md
- docs/TEST_REPORT.md
- postman/Academic_Care.postman_collection.json
- postman/Academic_Care.postman_environment.json
- public/css/academic-care.css
- public/index.php
- public/js/academic-care.js
- routes/web.php
- tests/e2e/browser.mjs
- tests/integration/domain.php
- tests/integration/http.mjs

## File baru
- app/Controllers/Web/AccountController.php
- app/Controllers/Web/CatalogController.php
- app/Controllers/Web/HelpController.php
- app/Services/AccountService.php
- app/Services/AuditService.php
- app/Services/CatalogService.php
- app/Services/FaqService.php
- app/Services/RateLimiter.php
- app/Services/SupportService.php
- app/Views/audit.php
- app/Views/catalog-detail.php
- app/Views/categories.php
- app/Views/faq-manage.php
- app/Views/faq.php
- app/Views/help.php
- app/Views/profile.php
- app/Views/register.php
- app/Views/reset-password.php
- app/Views/ticket.php
- app/Views/tickets.php
- app/Views/user.php
- app/Views/users.php
- database/migrate_v2.php
- database/migrations/002_academic_care_v2.sql
- database/reset_demo.php
- database/v2_additional_tables.sql
- docs/ADMIN_GUIDE.md
- docs/DATABASE_MIGRATION_GUIDE.md
- docs/ROLE_PERMISSION_MATRIX.md
- docs/USER_GUIDE.md
- docs/V2_REQUIREMENTS.txt
- docs/V2_SHARED_CONTRACT.md
- public/assets/favicon.svg
- routes/accounts.php
- routes/catalog.php
- routes/help.php
- tests/e2e/final-captures.mjs
- tests/e2e/v2-crud.mjs
- tests/e2e/v2.mjs
- tests/integration/accounts-v2.php
- tests/integration/admin-concurrency-v2.php
- tests/integration/catalog-v2.php
- tests/integration/database.php
- tests/integration/help-v2.php
- tests/integration/honor-v2.php
- tests/integration/login-old-v2.php
- tests/integration/migration-guard-v2.php
- tests/integration/migration-v2.php
- tests/unit/accounts-v2.php
- tests/unit/roles-v2.php
