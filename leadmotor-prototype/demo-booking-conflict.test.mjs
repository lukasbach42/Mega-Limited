import test from 'node:test';
import assert from 'node:assert/strict';
import { createDemoCRM } from './demo-core.mjs';
import { buildSyntheticLead } from './demo-flow.mjs';

test('booking conflict preserves second lead and original attribution', () => {
  const crm = createDemoCRM({makeId: (() => { let n = 0; return () => 'demo-' + ++n; })()});
  const lead = (testNumber, campaign) => buildSyntheticLead({
    testNumber, contactWindow: 'formiddag', consent: true,
    search: '?utm_medium=organic&utm_campaign=' + campaign
  });
  const a = crm.submit(lead(1, 'first'));
  const b = crm.submit(lead(2, 'second'));
  crm.book(a.leadId, 'demo-slot-1');
  assert.throws(() => crm.book(b.leadId, 'demo-slot-1'), /SLOT_TAKEN/);
  assert.equal(crm.getLead(b.leadId).status, 'new');
  assert.equal(crm.getLead(b.leadId).booking, null);
  assert.deepEqual(crm.submit(lead(2, 'duplicate')), {duplicate:true, leadId:b.leadId});
  assert.equal(crm.getLead(b.leadId).utm.campaign, 'second');
  assert.equal(crm.getLead(b.leadId).events.filter(e => e.type === 'consent_recorded').length, 1);
  crm.recordEvent(a.leadId, 'consent_withdrawn');
  assert.throws(() => crm.recordEvent(a.leadId, 'contacted'), /CONSENT_WITHDRAWN/);
  crm.book(b.leadId, 'demo-slot-1');
  assert.equal(crm.getLead(b.leadId).status, 'booked');
  assert.equal(crm.kpi().leads, 2);
  assert.equal(crm.kpi().withdrawn, 1);
  assert.equal(crm.kpi().byChannel['organic/duplicate'], undefined);
});
