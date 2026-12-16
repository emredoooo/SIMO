/**
 * Antrian sekuensial dengan jeda acak (anti-ban) untuk pengiriman pesan massal
 * seperti pengingat kontrol mata 6 bulan.
 */
export class AntiBanQueue {
  constructor({ minDelayMs = 5000, maxDelayMs = 10000, sender }) {
    this.minDelayMs = minDelayMs;
    this.maxDelayMs = maxDelayMs;
    this.sender = sender;
    this.items = [];
    this.running = false;
    this.processedCount = 0;
  }

  enqueue(items) {
    const list = Array.isArray(items) ? items : [items];
    this.items.push(...list);
    if (!this.running) {
      this._processLoop();
    }
    return this.items.length;
  }

  _nextDelayMs() {
    const span = Math.max(0, this.maxDelayMs - this.minDelayMs);
    return this.minDelayMs + Math.floor(Math.random() * (span + 1));
  }

  async _processLoop() {
    this.running = true;
    try {
      while (this.items.length > 0) {
        const job = this.items.shift();
        await this.sender(job);
        this.processedCount++;
        if (this.items.length > 0 && this.maxDelayMs > 0) {
          await new Promise((resolve) => setTimeout(resolve, this._nextDelayMs()));
        }
      }
    } finally {
      this.running = false;
    }
  }
}
