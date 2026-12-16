import http from 'node:http';
import { pathToFileURL } from 'node:url';
import { buildWaMeFallback } from './src/phone.js';
import { AntiBanQueue } from './src/queue.js';
import { WaClient } from './src/waClient.js';

function readJsonBody(req) {
  return new Promise((resolve, reject) => {
    let raw = '';
    req.on('data', (chunk) => {
      raw += chunk;
      if (raw.length > 1_000_000) {
        reject(new Error('Payload terlalu besar'));
      }
    });
    req.on('end', () => {
      if (!raw) return resolve({});
      try {
        resolve(JSON.parse(raw));
      } catch {
        reject(new Error('JSON tidak valid'));
      }
    });
    req.on('error', reject);
  });
}

function sendJson(res, status, data) {
  const body = JSON.stringify(data);
  res.writeHead(status, {
    'Content-Type': 'application/json',
    'Content-Length': Buffer.byteLength(body),
  });
  res.end(body);
}

export function createBotServer(options = {}) {
  const apiKey = options.apiKey ?? process.env.API_KEY ?? 'simo-secret-key';
  const mockMode = options.mockMode ?? process.env.WA_MOCK_MODE === 'true';
  const minDelayMs = Number(options.minDelayMs ?? process.env.MIN_DELAY_MS ?? 5000);
  const maxDelayMs = Number(options.maxDelayMs ?? process.env.MAX_DELAY_MS ?? 10000);

  const client = options.client ?? new WaClient({ mockMode });
  const queue = options.queue ?? new AntiBanQueue({
    minDelayMs,
    maxDelayMs,
    sender: async (job) => client.sendText(job.phone, job.message),
  });

  const server = http.createServer(async (req, res) => {
    const url = new URL(req.url || '/', 'http://localhost');

    if (req.method === 'GET' && url.pathname === '/health') {
      return sendJson(res, 200, { ok: true, service: 'simo-wa-bot' });
    }

    // Semua endpoint selain /health dilindungi X-API-Key
    if (req.headers['x-api-key'] !== apiKey) {
      return sendJson(res, 401, { error: 'Unauthorized: X-API-Key tidak valid' });
    }

    if (req.method === 'GET' && url.pathname === '/status') {
      return sendJson(res, 200, {
        ...client.getStatus(),
        queued: queue.items.length,
        processedCount: queue.processedCount,
      });
    }

    if (req.method === 'POST' && url.pathname === '/send') {
      try {
        const body = await readJsonBody(req);
        if (!body.phone || !body.message) {
          return sendJson(res, 422, { error: 'Field phone dan message wajib diisi' });
        }
        const result = await client.sendText(body.phone, body.message);
        return sendJson(res, 200, {
          ok: true,
          ...result,
          fallbackUrl: buildWaMeFallback(body.phone, body.message),
        });
      } catch (err) {
        return sendJson(res, 500, { error: err.message });
      }
    }

    if (req.method === 'POST' && url.pathname === '/send-bulk') {
      try {
        const body = await readJsonBody(req);
        const items = Array.isArray(body.items) ? body.items : [];
        if (items.length === 0) {
          return sendJson(res, 422, { error: 'Field items harus berupa array non-kosong' });
        }
        const queueLength = queue.enqueue(items);
        return sendJson(res, 202, {
          ok: true,
          enqueued: items.length,
          queueLength,
        });
      } catch (err) {
        return sendJson(res, 400, { error: err.message });
      }
    }

    return sendJson(res, 404, { error: 'Endpoint tidak ditemukan' });
  });

  return { server, client, queue };
}

const isMain = process.argv[1] && import.meta.url === pathToFileURL(process.argv[1]).href;
if (isMain) {
  const port = Number(process.env.PORT || 3001);
  const { server, client } = createBotServer();
  await client.init();
  server.listen(port, () => {
    console.log(`[simo-wa-bot] Listening on http://0.0.0.0:${port} (mode=${client.getStatus().mode})`);
  });
}
