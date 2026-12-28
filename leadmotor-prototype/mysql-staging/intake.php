<?php
declare(strict_types=1);
// CLI/library only: synthetic records, no HTTP endpoint or production credentials.
function megaDemoInsert(PDO $db, int $number, string $source, string $medium, string $campaign): int {
    if ($number < 1 || $number > 9999 ||
        !in_array($medium, ['test','organic','direct','referral'], true)) {
        throw new InvalidArgumentException('invalid_demo_input');
    }
    foreach ([$source, $campaign] as $tag) {
        if (!preg_match('/\A[a-z0-9_-]{1,64}\z/D', $tag)) {
            throw new InvalidArgumentException('invalid_demo_tag');
        }
    }
    if ($db->inTransaction()) throw new LogicException('nested_transaction');
    $db->beginTransaction();
    try {
        $stmt = $db->prepare('INSERT INTO mega_demo_lead (test_number, utm_source, utm_medium, utm_campaign) VALUES (?, ?, ?, ?)');
        $stmt->execute([$number, $source, $medium, $campaign]);
        $id = (int)$db->lastInsertId();
        $stmt = $db->prepare("INSERT INTO mega_demo_consent (lead_id, event_type, text_version) VALUES (?, 'granted', 'synthetic-v1')");
        $stmt->execute([$id]);
        $db->commit();
        return $id;
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        throw $e;
    }
}
