<?php
declare(strict_types=1);
require __DIR__.'/intake.php';
require __DIR__.'/booking.php';
if (PHP_SAPI !== 'cli' || getenv('MEGA_SYNTHETIC_TEST') !== 'yes') exit(2);
$db = new PDO((string)getenv('MEGA_TEST_DSN'), (string)getenv('MEGA_TEST_USER'), (string)getenv('MEGA_TEST_PASSWORD'), [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
function verify(bool $ok, string $label): void {
    if (!$ok) throw new RuntimeException($label);
    echo "PASS: $label\n";
}
foreach (['mega_demo_lead','mega_demo_consent','mega_demo_booking'] as $table) {
    if ((int)$db->query("SELECT COUNT(*) FROM $table")->fetchColumn() !== 0) throw new RuntimeException('Use an empty disposable database');
}
$ids = [];
try {
    $ids[] = $a = megaDemoInsert($db, 9101, 'google', 'organic', 'synthetic');
    $ids[] = $b = megaDemoInsert($db, 9102, 'direct', 'direct', 'synthetic');
    megaDemoBookingChange($db, $a, 'demo-slot-1');
    try { megaDemoBookingChange($db, $b, 'demo-slot-1'); throw new RuntimeException('duplicate slot accepted'); }
    catch (PDOException $e) { verify($e->getCode() === '23000', 'duplicate slot rejected'); }
    verify(!$db->inTransaction(), 'rollback closed transaction');
    megaDemoBookingChange($db, $a, null);
    verify((int)$db->query('SELECT COUNT(*) FROM mega_demo_booking')->fetchColumn() === 0, 'withdrawal releases slot');
    try { megaDemoBookingChange($db, $a, 'demo-slot-2'); throw new RuntimeException('withdrawn lead accepted'); }
    catch (DomainException $e) { verify($e->getMessage() === 'consent_required', 'withdrawn lead blocked'); }
    megaDemoBookingChange($db, $a, null);
    verify((int)$db->query("SELECT COUNT(*) FROM mega_demo_consent WHERE lead_id = $a AND event_type = 'withdrawn'")->fetchColumn() === 1, 'withdrawal idempotent');
    megaDemoBookingChange($db, $b, 'demo-slot-1');
    verify((int)$db->query("SELECT COUNT(*) FROM mega_demo_booking WHERE lead_id = $b")->fetchColumn() === 1, 'released slot reusable');
} finally {
    foreach ($ids as $id) {
        foreach (['mega_demo_booking','mega_demo_consent','mega_demo_lead'] as $table) {
            $column = $table === 'mega_demo_lead' ? 'id' : 'lead_id';
            $db->prepare("DELETE FROM $table WHERE $column = ?")->execute([$id]);
        }
    }
}
