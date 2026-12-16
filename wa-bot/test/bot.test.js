import test from 'node:test';
import assert from 'node:assert/strict';
import { buildWaMeFallback, normalizeIndoPhone, toWhatsAppJid } from '../src/phone.js';
import { AntiBanQueue } from '../src/queue.js';
import { createBotServer } from '../server.js';

test('normalizeIndoPhone & toWhatsAppJid format Indonesian numbers accurately', () => {
  assert.equal(normalizeIndoPhone('0812-7890-1234'), '6281278901234');
  assert.equal(normalizeIndoPhone('85211223344'), '6285211223344');
  assert.equal(normalizeIndoPhone('+62 813 6621 9911'), '6281366219911');
  assert.equal(toWhatsAppJid('081278901234'), '6281278901234@s.whatsapp.net');
  assert.throws(() => toWhatsAppJid('---'));

  const url = buildWaMeFallback('081278901234', 'Nota #AO-048');
  assert.equal(url, 'https://wa.me/6281278901234?text=Nota%20%23AO-048');
});

test('AntiBanQueue processes jobs sequentially with delay between items', async () => {
  const timestamps = [];
  const sent = [];
  const queue = new AntiBanQueue({
    minDelayMs: 40,
    maxDelayMs: 60,
    sender: async (job) => {
      timestamps.push(Date.now());
      sent.push(job.phone);
    },
  });

  queue.enqueue([
    { phone: '08120001', message: 'Halo 1' },
    { phone: '08120002', message: 'Halo 2' },
    { phone: '08120003', message: 'Halo 3' },
  ]);

  await new Promise((r) => setTimeout(r, 220));
  assert.deepEqual(sent, ['08120001', '08120002', '08120003']);
  assert.equal(queue.processedCount, 3);
  assert.ok(timestamps[1] - timestamps[0] >= 30);
  assert.ok(timestamps[2] - timestamps[1] >= 30);
});

test('HTTP server enforces X-API-Key and sends messages in mock mode', async () => {
  const { server, client } = createBotServer({
    apiKey: 'test-secret',
    mockMode: true,
    minDelayMs: 5,
    maxDelayMs: 10,
  });
  await client.init();

  await new Promise((resolve) => server.listen(0, '127.0.0.1', resolve));
  const addr = server.address();
  const baseUrl = `http://127.0.0.1:${addr.port}`;

  try {
    // 1. Health check (public)
    const healthRes = await fetch(`${baseUrl}/health`);
    assert.equal(healthRes.status, 200);
    const healthJson = await healthRes.json();
    assert.equal(healthJson.ok, true);

    // 2. Unauthorized without API key
    const unauthRes = await fetch(`${baseUrl}/status`);
    assert.equal(unauthRes.status, 401);

    // 3. Status with API key
    const statusRes = await fetch(`${baseUrl}/status`, {
      headers: { 'X-API-Key': 'test-secret' },
    });
    assert.equal(statusRes.status, 200);
    const statusJson = await statusRes.json();
    assert.equal(statusJson.connected, true);
    assert.equal(statusJson.mode, 'mock');

    // 4. Send single message
    const sendRes = await fetch(`${baseUrl}/send`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-API-Key': 'test-secret',
      },
      body: JSON.stringify({
        phone: '081278901234',
        message: 'Nota Alfa Optik #AO-2612-048',
      }),
    });
    assert.equal(sendRes.status, 200);
    const sendJson = await sendRes.json();
    assert.equal(sendJson.ok, true);
    assert.equal(sendJson.jid, '6281278901234@s.whatsapp.net');

    // 5. Send bulk 6-month reminders
    const bulkRes = await fetch(`${baseUrl}/send-bulk`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-API-Key': 'test-secret',
      },
      body: JSON.stringify({
        items: [
          { phone: '081288776655', message: 'Pengingat 6 bulan 1' },
          { phone: '085211223344', message: 'Pengingat 6 bulan 2' },
        ],
      }),
    });
    assert.equal(bulkRes.status, 202);
    const bulkJson = await bulkRes.json();
    assert.equal(bulkJson.enqueued, 2);

    await new Promise((r) => setTimeout(r, 80));
    assert.equal(client.sentMessages.length, 3);
  } finally {
    await new Promise((resolve) => server.close(resolve));
  }
});
