@extends('layouts.app')

@section('title', 'Bot WhatsApp & Reminder 6 Bulan — SIMO Alfa Optik')

@section('content')
<div class="bg-[#014AAD] text-white px-4 py-4">
    <div class="max-w-4xl mx-auto flex items-center justify-between">
        <div>
            <h1 class="text-lg font-extrabold">Bot WhatsApp & Reminder</h1>
            <p class="text-xs text-blue-100">Node.js Baileys • Nota, Notif Sales & Kontrol 6 Bulan</p>
        </div>
        <span class="px-3 py-1 rounded-full text-xs font-bold {{ ($botStatus['connected'] ?? false) ? 'bg-emerald-600 text-white' : 'bg-amber-500 text-white' }}">
            {{ ($botStatus['connected'] ?? false) ? 'Connected' : 'Offline / Scan QR' }}
        </span>
    </div>
</div>

<div class="max-w-4xl mx-auto p-4 space-y-4">
    @if(!empty($botStatus['qr']))
        <div class="bg-white rounded-2xl border border-slate-200 p-4 text-center space-y-2">
            <div class="text-xs font-bold text-[#014AAD]">Scan QR Code ini di WhatsApp (Perangkat Tertaut)</div>
            <pre class="text-[8px] leading-none bg-slate-900 text-white p-3 rounded-xl overflow-x-auto inline-block">{{ $botStatus['qr'] }}</pre>
        </div>
    @endif

    <!-- Pengingat Kontrol Mata 6 Bulan -->
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm space-y-3">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-sm font-bold text-slate-900">Pelanggan Jatuh Tempo Kontrol 6 Bulan</h2>
                <p class="text-[11px] text-slate-400">Otomatis dikirim harian jam 09:00 WIB dengan jeda acak 5-10 detik (anti-ban)</p>
            </div>
            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-700">
                {{ $dueCustomers->count() }} Pelanggan
            </span>
        </div>

        <div class="space-y-2">
            @forelse($dueCustomers as $row)
                @php $c = $row['customer']; @endphp
                <div class="bg-slate-50 rounded-xl p-3 flex items-center justify-between gap-2 text-xs">
                    <div>
                        <div class="font-bold text-slate-900">{{ $c->name }} ({{ $c->phone }})</div>
                        <div class="text-[10px] text-slate-400">Transaksi terakhir: {{ $c->last_transaction_at?->format('d M Y') }}</div>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold {{ $row['already_reminded'] ? 'bg-emerald-100 text-emerald-700' : 'bg-[#E8F0FE] text-[#014AAD]' }}">
                            {{ $row['already_reminded'] ? 'Terkirim' : 'Siap Antri' }}
                        </span>
                        <a href="{{ $row['fallback_url'] }}" target="_blank" class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white text-[10px] font-bold text-slate-600">
                            wa.me
                        </a>
                    </div>
                </div>
            @empty
                <div class="text-xs text-slate-400 py-3 text-center">Belum ada pelanggan yang melewati 6 bulan dari transaksi terakhir.</div>
            @endforelse
        </div>

        <form action="{{ route('whatsapp.send-reminders') }}" method="POST">
            @csrf
            <button type="submit" class="w-full bg-emerald-700 hover:bg-emerald-800 text-white font-bold py-3 rounded-xl text-xs">
                Kirim Antrian Pengingat 6 Bulan Sekarang (Anti-Ban Queue)
            </button>
        </form>
    </div>

    <!-- Log Pengiriman WA -->
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm space-y-2">
        <h2 class="text-sm font-bold text-slate-900">Riwayat Pesan WhatsApp Terbaru</h2>
        @forelse($logs as $log)
            <div class="bg-slate-50 rounded-xl p-3 text-xs space-y-1">
                <div class="flex justify-between">
                    <span class="font-bold text-slate-800">{{ $log->phone }} • {{ strtoupper($log->message_type) }}</span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $log->status === 'sent' ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700' }}">
                        {{ strtoupper($log->status) }}
                    </span>
                </div>
                <div class="text-[11px] text-slate-600 whitespace-pre-line">{{ \Illuminate\Support\Str::limit($log->message, 160) }}</div>
            </div>
        @empty
            <div class="text-xs text-slate-400">Belum ada log pesan WhatsApp.</div>
        @endforelse
    </div>
</div>
@endsection
