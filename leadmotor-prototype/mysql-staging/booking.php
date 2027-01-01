<?php
declare(strict_types=1);
// Synthetic CLI library only; no HTTP endpoint.
function megaDemoBookingChange(PDO $db, int $id, ?string $slot): void {
    if (PHP_SAPI !== 'cli' || getenv('MEGA_SYNTHETIC_TEST') !== 'yes') throw new LogicException('demo_only');
    if ($id < 1 || ($slot !== null && !in_array($slot, ['demo-slot-1','demo-slot-2'], true))) throw new InvalidArgumentException('invalid_demo_booking');
    if ($db->inTransaction()) throw new LogicException('nested_transaction');
    $db->beginTransaction();
    try {
        $q = $db->prepare('SELECT id FROM mega_demo_lead WHERE id = ? FOR UPDATE');
        $q->execute([$id]);
        if (!$q->fetchColumn()) throw new DomainException('unknown_lead');
        $q = $db->prepare('SELECT event_type FROM mega_demo_consent WHERE lead_id = ? ORDER BY id DESC LIMIT 1 FOR UPDATE');
        $q->execute([$id]);
        $consent = $q->fetchColumn();
        if ($slot === null) {
            if ($consent === 'granted') {
                $q = $db->prepare("INSERT INTO mega_demo_consent (lead_id,event_type,text_version) VALUES (?,'withdrawn','synthetic-v1')");
                $q->execute([$id]);
            }
            $q = $db->prepare('DELETE FROM mega_demo_booking WHERE lead_id = ?');
            $q->execute([$id]);
        } else {
            if ($consent !== 'granted') throw new DomainException('consent_required');
            $q = $db->prepare('INSERT INTO mega_demo_booking (lead_id,slot_id) VALUES (?,?)');
            $q->execute([$id,$slot]);
        }
        $db->commit();
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        throw $e;
    }
}
