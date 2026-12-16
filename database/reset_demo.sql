-- Direct SQL resets are blocked in V2. Use the guarded CLI:
-- php database/reset_demo.php --database=academic_care_v2_demo --confirm=ERASE_DEMO_academic_care_v2_demo
SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Use the guarded database/reset_demo.php CLI; direct SQL reset is disabled.';
