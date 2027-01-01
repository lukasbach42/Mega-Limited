<?php
declare(strict_types=1);
// CLI only. Requires a disposable, empty MySQL staging database with schema.sql applied.
require __DIR__ . '/intake.php';
if (PHP_SAPI !== 'cli' || getenv('MEGA_SYNTHETIC_TEST') !== 'yes') exit(2);
$db = new PDO((string)getenv('MEGA_TEST_DSN'), (string)getenv('MEGA_TEST_USER'), (string)getenv('MEGA_TEST_PASSWORD'), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
function check(bool $ok, string $label): void {
    if (!$ok) throw new RuntimeException($label);
    echo "PASS: $label\n";
}
foreach (['mega_demo_lead','mega_demo_consent','mega_demo_booking'] as $table) {
    if ((int)$db->query("SELECT COUNT(*) FROM $table")->fetchColumn() !== 0) throw new RuntimeException('Use an empty disposable database');
}
try {
    $id = megaDemoInsert($db, 9001, 'google', 'organic', 'synthetic');
    check($id > 0, 'lead inserted');
    check((int)$db->query("SELECT COUNT(*) FROM mega_demo_consent WHERE lead_id = $id AND event_type = 'granted' AND text_version = 'synthetic-v1'")->fetchColumn() === 1, 'consent persisted');
    try { megaDemoInsert($db, 9001, 'google', 'organic', 'synthetic'); throw new RuntimeException('duplicate accepted'); }
    catch (PDOException $e) { check($e->getCode() === '23000', 'duplicate rejected'); }
    try { megaDemoInsert($db, 9002, 'invalid tag', 'organic', 'synthetic'); throw new RuntimeException('invalid tag accepted'); }
    catch (InvalidArgumentException $e) { check(true, 'invalid UTM rejected'); }
    check(!$db->inTransaction(), 'transaction closed');
    check((int)$db->query('SELECT COUNT(*) FROM mega_demo_lead')->fetchColumn() === 1, 'no extra leads');
    check((int)$db->query('SELECT COUNT(*) FROM mega_demo_consent')->fetchColumn() === 1, 'no extra consent');
} finally {
    $db->exec('DELETE FROM mega_demo_consent WHERE lead_id IN (SELECT id FROM mega_demo_lead WHERE test_number = 9001)');
    $db->exec('DELETE FROM mega_demo_lead WHERE test_number = 9001');
}
