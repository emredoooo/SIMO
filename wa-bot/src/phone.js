/**
 * Normalisasi nomor HP Indonesia menjadi format internasional (628xxx) dan JID Baileys.
 */
export function normalizeIndoPhone(raw) {
  const digits = String(raw || '').replace(/\D+/g, '');
  if (!digits) return '';
  if (digits.startsWith('0')) return `62${digits.slice(1)}`;
  if (digits.startsWith('8')) return `62${digits}`;
  return digits;
}

export function toWhatsAppJid(raw) {
  const normalized = normalizeIndoPhone(raw);
  if (!normalized) {
    throw new Error('Nomor WhatsApp tidak valid.');
  }
  return `${normalized}@s.whatsapp.net`;
}

export function buildWaMeFallback(raw, message) {
  const normalized = normalizeIndoPhone(raw);
  return `https://wa.me/${normalized}?text=${encodeURIComponent(String(message || ''))}`;
}
