# Daftar perubahan dibandingkan MATRAS

Perhitungan file sumber/config dengan ekstensi PHP, JS, CSS, Python, JSON, XML, SH, CONF (tidak termasuk arsip dokumen, storage dan vendor).

- Diubah: 36
- Ditambahkan: 21
- Tidak berubah: 55

## File diubah
- `app/Http/Controllers/AcademicScheduleController.php`
- `app/Http/Controllers/AuthController.php`
- `app/Http/Controllers/BookingRequestController.php`
- `app/Http/Controllers/DashboardController.php`
- `app/Http/Controllers/LecturerController.php`
- `app/Http/Controllers/PJController.php`
- `app/Http/Controllers/PublicController.php`
- `app/Http/Controllers/RoomController.php`
- `app/Http/Controllers/ScheduleOccurrenceController.php`
- `app/Http/Controllers/SubjectController.php`
- `app/Http/Controllers/UserController.php`
- `app/Models/AcademicSchedule.php`
- `app/Models/Room.php`
- `app/Models/ScheduleOccurrence.php`
- `app/Providers/AppServiceProvider.php`
- `app/Support/FrontendData.php`
- `app/Support/OccurrenceFilters.php`
- `app/Support/OccurrenceWindow.php`
- `composer.json`
- `database/seeders/DatabaseSeeder.php`
- `phpunit.xml`
- `public/assets/css/style.css`
- `public/assets/js/auth.js`
- `public/assets/js/index.js`
- `public/assets/js/master-data.js`
- `public/assets/js/rooms.js`
- `public/assets/js/workflow.js`
- `resources/views/frontend/dashboard-admin.blade.php`
- `resources/views/frontend/dashboard-pj.blade.php`
- `resources/views/frontend/faq.blade.php`
- `resources/views/frontend/login-admin.blade.php`
- `resources/views/frontend/login-pj.blade.php`
- `routes/api.php`
- `routes/occurrence-expiry.php`
- `routes/web.php`
- `tests/TestCase.php`

## File ditambahkan
- `app/Http/Controllers/CalendarController.php`
- `app/Http/Controllers/PasswordController.php`
- `app/Http/Middleware/CheckPasswordSession.php`
- `app/Models/AuditLog.php`
- `app/Support/Audit.php`
- `app/Support/RoomAllocation.php`
- `database/migrations/2026_12_13_000001_add_building_and_floor_to_rooms_table.php`
- `database/migrations/2026_12_13_000002_extend_matra_room_management.php`
- `database/seeders/AdminSeeder.php`
- `database/seeders/DemoDataSeeder.php`
- `deploy/deploy.sh`
- `deploy/nginx.conf`
- `public/assets/js/extras.js`
- `public/assets/js/password.js`
- `resources/views/frontend/forgot-password.blade.php`
- `resources/views/frontend/reset-password.blade.php`
- `tests/Feature/PasswordManagementTest.php`
- `tests/Feature/RoomManagementTest.php`
- `tests/browser/concurrency.py`
- `tests/browser/e2e.py`
- `tests/browser/smoke_mock.py`
