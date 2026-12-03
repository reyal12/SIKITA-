@extends('dashboard.pasien.layout')

@section('content')
    <section class="patient-section-card patient-page-card">
        <div class="patient-section-heading">
            <div>
                <span class="patient-card-eyebrow">Tagihan layanan</span>
                <h2>Pembayaran</h2>
            </div>
        </div>
        @if ($payments->isEmpty())
            <p class="dashboard-empty">Belum ada tagihan.</p>
        @else
            <div class="dashboard-table-wrap">
                <table class="dashboard-table">
                    <thead>
                        <tr><th>Nomor tagihan</th><th>Tanggal</th><th>Rincian</th><th>Jumlah</th><th>Metode</th><th>Status</th><th>Aksi</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($payments as $payment)
                            @php($items = $payment->janji_temu_id ? $prescriptionItemsByAppointment->get($payment->janji_temu_id, collect()) : collect())
                            <tr>
                                <td>{{ $payment->nomor_pembayaran }}</td>
                                <td>{{ \Illuminate\Support\Carbon::parse($payment->created_at)->format('d M Y') }}</td>
                                <td>
                                    @if ($items->isNotEmpty())
                                        <ul style="margin: 0 0 0.25rem 1rem; padding: 0; font-size: 0.85rem;">
                                            @foreach ($items as $item)
                                                <li>{{ $item->nama_obat }} ({{ $item->jumlah }} {{ $item->satuan }} &times; Rp{{ number_format((float) $item->harga_satuan, 0, ',', '.') }})</li>
                                            @endforeach
                                        </ul>
                                    @endif
                                    @if ($payment->catatan)
                                        <span class="muted" style="font-size: 0.82rem;">{{ $payment->catatan }}</span>
                                    @elseif ($items->isEmpty())
                                        <span class="muted">Layanan klinik</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($payment->metode_pembayaran === 'bpjs')
                                        <strong>Rp0</strong><br><span class="muted" style="font-size: 0.8rem;">Ditanggung BPJS</span>
                                    @else
                                        <strong>Rp{{ number_format((float) $payment->jumlah, 0, ',', '.') }}</strong>
                                    @endif
                                </td>
                                <td>{{ ['tunai' => 'Tunai', 'transfer_bank' => 'Transfer bank', 'kartu' => 'Kartu', 'dompet_digital' => 'Dompet digital', 'bpjs' => 'BPJS Kesehatan'][$payment->metode_pembayaran] ?? $payment->metode_pembayaran }}</td>
                                <td><span class="dashboard-badge dashboard-badge--{{ $payment->status }}">{{ ['menunggu' => 'Menunggu Pembayaran', 'dibayar' => 'Lunas', 'gagal' => 'Gagal', 'dikembalikan' => 'Dikembalikan'][$payment->status] ?? $payment->status }}</span></td>
                                <td>
                                    @if ($payment->status === 'menunggu')
                                        <form class="dashboard-form" method="POST" action="{{ route('pasien.pembayaran.bayar', $payment->id) }}" style="min-width: 210px; gap: 0.45rem;">
                                            @csrf
                                            <select class="sikita-input" name="payment_method" aria-label="Pilih metode pembayaran" data-payment-method>
                                                <option value="tunai" @selected($payment->metode_pembayaran === 'tunai')>Tunai (di Kasir)</option>
                                                <option value="transfer_bank" @selected($payment->metode_pembayaran === 'transfer_bank')>Transfer Bank</option>
                                                <option value="kartu" @selected($payment->metode_pembayaran === 'kartu')>Kartu Debit/Kredit</option>
                                                <option value="dompet_digital" @selected($payment->metode_pembayaran === 'dompet_digital')>Dompet Digital (QRIS)</option>
                                                <option value="bpjs" @selected($payment->metode_pembayaran === 'bpjs')>BPJS Kesehatan</option>
                                            </select>
                                            <input class="sikita-input" type="text" name="bpjs_number" maxlength="50" placeholder="No. Kartu BPJS (jika BPJS)" value="{{ old('bpjs_number') }}">
                                            <button class="patient-button patient-button--primary" type="submit">Konfirmasi Metode</button>
                                        </form>
                                    @else
                                        —
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
