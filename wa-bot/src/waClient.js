import { toWhatsAppJid } from './phone.js';

/**
 * Adapter WhatsApp Client: mendukung Baileys asli atau WA_MOCK_MODE=true untuk pengujian.
 */
export class WaClient {
  constructor({ mockMode = false, authDir = './auth_info' } = {}) {
    this.mockMode = mockMode;
    this.authDir = authDir;
    this.connected = mockMode;
    this.qr = null;
    this.phone = mockMode ? '6281200000000' : null;
    this.sock = null;
    this.sentMessages = [];
  }

  async init() {
    if (this.mockMode) {
      this.connected = true;
      return;
    }

    const [{ default: makeWASocket, useMultiFileAuthState, DisconnectReason }, { default: pino }, QRCode] =
      await Promise.all([
        import('@whiskeysockets/baileys'),
        import('pino'),
        import('qrcode'),
      ]);

    const { state, saveCreds } = await useMultiFileAuthState(this.authDir);

    const startSocket = () => {
      this.sock = makeWASocket({
        auth: state,
        logger: pino({ level: 'silent' }),
        printQRInTerminal: true,
      });

      this.sock.ev.on('creds.update', saveCreds);

      this.sock.ev.on('connection.update', async (update) => {
        const { connection, lastDisconnect, qr } = update;
        if (qr) {
          this.qr = await QRCode.toString(qr, { type: 'terminal', small: true });
        }
        if (connection === 'open') {
          this.connected = true;
          this.qr = null;
          this.phone = this.sock.user?.id?.split(':')[0] || null;
        }
        if (connection === 'close') {
          this.connected = false;
          const statusCode = lastDisconnect?.error?.output?.statusCode;
          if (statusCode !== DisconnectReason.loggedOut) {
            setTimeout(startSocket, 3000);
          }
        }
      });
    };

    startSocket();
  }

  getStatus() {
    return {
      connected: this.connected,
      mode: this.mockMode ? 'mock' : 'baileys',
      qr: this.qr,
      phone: this.phone,
    };
  }

  async sendText(rawPhone, message) {
    const jid = toWhatsAppJid(rawPhone);

    if (this.mockMode) {
      const record = { jid, message, sentAt: new Date().toISOString() };
      this.sentMessages.push(record);
      return record;
    }

    if (!this.sock || !this.connected) {
      throw new Error('WhatsApp Bot belum terhubung. Silakan scan QR terlebih dahulu.');
    }

    await this.sock.sendMessage(jid, { text: String(message) });
    return { jid, message, sentAt: new Date().toISOString() };
  }
}
