<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pembayaran &bull; SIKITA</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="admin-app-body">
    <div class="admin-app-shell">
        @include('dashboard.admin.partials.sidebar', ['activePage' => 'pembayaran'])
        <main class="admin-main">
            @include('dashboard.admin.partials.topbar', ['pageTitle' => 'Manajemen Pembayaran'])
            <div class="admin-page-content">
                @if (session('sukses'))
                    <div class="dashboard-alert" role="status">{{ session('sukses') }}</div>
                @endif
                @if ($errors->any())
                    <div class="dashboard-alert dashboard-alert--error" role="alert">
                        <strong>Periksa kembali data yang dimasukkan.</strong>
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <section class="sikita-card dashboard-card admin-patient-card" style="margin-bottom: 1.5rem;">
                    <div class="section-heading">
                        <div>
                            <h2>Catat tagihan baru</h2>
                            <p class="muted">Buat tagihan layanan atau klaim BPJS Kesehatan untuk pasien secara manual.</p>
                        </div>
                    </div>

                    <form class="dashboard-form" method="POST" action="{{ route('admin.pembayaran.store') }}">
                        @csrf
                        <div class="dashboard-form-grid">
                            <div class="dashboard-field">
                                <label for="patient_id">Pasien</label>
                                <select class="sikita-input" id="patient_id" name="patient_id" required>
                                    <option value="">Pilih pasien</option>
                                    @foreach ($patients as $patient)
                                        <option value="{{ $patient->id }}" @selected((int) old('patient_id') === (int) $patient->id)>
                                            {{ $patient->nama_lengkap }} ({{ $patient->nomor_pasien }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="dashboard-field">
                                <label for="appointment_id">Janji temu (opsional)</label>
                                <select class="sikita-input" id="appointment_id" name="appointment_id">
                                    <option value="">Tidak terikat janji temu</option>
                                    @foreach ($appointments as $appointment)
                                        <option value="{{ $appointment->id }}" @selected((int) old('appointment_id') === (int) $appointment->id)>
                                            {{ $appointment->nomor_janji }} &bull; {{ $appointment->nama_pasien }} ({{ \Illuminate\Support\Carbon::parse($appointment->tanggal_janji)->format('d M Y') }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="dashboard-field">
                                <label for="payment_method">Metode pembayaran</label>
                                <select class="sikita-input" id="payment_method" name="payment_method" required>
                                    <option value="tunai" @selected(old('payment_method', 'tunai') === 'tunai')>Tunai</option>
                                    <option value="transfer_bank" @selected(old('payment_method') === 'transfer_bank')>Transfer bank</option>
                                    <option value="kartu" @selected(old('payment_method') === 'kartu')>Kartu</option>
                                    <option value="dompet_digital" @selected(old('payment_method') === 'dompet_digital')>Dompet digital</option>
                                    <option value="bpjs" @selected(old('payment_method') === 'bpjs')>BPJS Kesehatan (Ditanggung)</option>
                                </select>
                            </div>
                            <div class="dashboard-field">
                                <label for="amount">Jumlah tagihan (Rp)</label>
                                <input class="sikita-input" id="amount" name="amount" type="number" min="0" step="100" value="{{ old('amount', 0) }}" required>
                            </div>
                            <div class="dashboard-field">
                                <label for="status">Status</label>
                                <select class="sikita-input" id="status" name="status" required>
                                    <option value="menunggu" @selected(old('status', 'menunggu') === 'menunggu')>Menunggu Pembayaran</option>
                                    <option value="dibayar" @selected(old('status') === 'dibayar')>Lunas</option>
                                    <option value="gagal" @selected(old('status') === 'gagal')>Gagal</option>
                                    <option value="dikembalikan" @selected(old('status') === 'dikembalikan')>Dikembalikan</option>
                                </select>
                            </div>
                            <div class="dashboard-field">
                                <label for="notes">Catatan / rincian</label>
                                <input class="sikita-input" id="notes" name="notes" maxlength="2000" value="{{ old('notes') }}" placeholder="Contoh: Biaya konsultasi &amp; obat / No. BPJS">
                            </div>
                        </div>
                        <button class="sikita-btn-primer" type="submit">Catat Tagihan</button>
                    </form>
                </section>

                <section class="sikita-card dashboard-card admin-patient-card">
                    <div class="section-heading">
                        <div>
                            <h2>Daftar tagihan pasien</h2>
                            <p class="muted">Pantau dan verifikasi status pembayaran layanan klinik.</p>
                        </div>
                    </div>

                    <form class="admin-filter-form admin-registration-filter" method="GET" action="{{ route('admin.pembayaran.index') }}">
                        <div class="dashboard-field">
                            <label for="search">Cari tagihan / pasien</label>
                            <input class="sikita-input" id="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="No. tagihan atau nama pasien" maxlength="100">
                        </div>
                        <div class="dashboard-field">
                            <label for="filter_status">Status</label>
                            <select class="sikita-input" id="filter_status" name="status">
                                <option value="">Semua status</option>
                                <option value="menunggu" @selected(($filters['status'] ?? '') === 'menunggu')>Menunggu Pembayaran</option>
                                <option value="dibayar" @selected(($filters['status'] ?? '') === 'dibayar')>Lunas</option>
                                <option value="gagal" @selected(($filters['status'] ?? '') === 'gagal')>Gagal</option>
                                <option value="dikembalikan" @selected(($filters['status'] ?? '') === 'dikembalikan')>Dikembalikan</option>
                            </select>
                        </div>
                        <button class="sikita-btn-primer" type="submit">Filter</button>
                    </form>

                    @if ($payments->isEmpty())
                        <p class="dashboard-empty">Belum ada data tagihan yang sesuai.</p>
                    @else
                        <div class="dashboard-table-wrap">
                            <table class="dashboard-table">
                                <thead>
                                    <tr>
                                        <th>No. Tagihan</th>
                                        <th>Pasien</th>
                                        <th>Tanggal</th>
                                        <th>Rincian</th>
                                        <th>Jumlah</th>
                                        <th>Metode</th>
                                        <th>Status</th>
                                        <th>Ubah Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($payments as $payment)
                                        <tr>
                                            <td>{{ $payment->nomor_pembayaran }}@if ($payment->nomor_janji)<br><span class="muted">{{ $payment->nomor_janji }}</span>@endif</td>
                                            <td><strong>{{ $payment->nama_pasien }}</strong><br><span class="muted">{{ $payment->nomor_pasien }}</span></td>
                                            <td>{{ \Illuminate\Support\Carbon::parse($payment->created_at)->format('d M Y') }}</td>
                                            <td>{{ $payment->catatan ?: '—' }}</td>
                                            <td>
                                                @if ($payment->metode_pembayaran === 'bpjs')
                                                    Rp0 <span class="muted">(BPJS)</span>
                                                @else
                                                    Rp{{ number_format((float) $payment->jumlah, 0, ',', '.') }}
                                                @endif
                                            </td>
                                            <td>{{ ['tunai' => 'Tunai', 'transfer_bank' => 'Transfer bank', 'kartu' => 'Kartu', 'dompet_digital' => 'Dompet digital', 'bpjs' => 'BPJS Kesehatan'][$payment->metode_pembayaran] ?? $payment->metode_pembayaran }}</td>
                                            <td><span class="dashboard-badge dashboard-badge--{{ $payment->status }}">{{ ['menunggu' => 'Menunggu Pembayaran', 'dibayar' => 'Lunas', 'gagal' => 'Gagal', 'dikembalikan' => 'Dikembalikan'][$payment->status] ?? $payment->status }}</span></td>
                                            <td>
                                                <form class="inline-actions" method="POST" action="{{ route('admin.pembayaran.status', $payment->id) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <select class="sikita-input" name="status" aria-label="Status pembayaran {{ $payment->nomor_pembayaran }}">
                                                        <option value="menunggu" @selected($payment->status === 'menunggu')>Menunggu</option>
                                                        <option value="dibayar" @selected($payment->status === 'dibayar')>Lunas</option>
                                                        <option value="gagal" @selected($payment->status === 'gagal')>Gagal</option>
                                                        <option value="dikembalikan" @selected($payment->status === 'dikembalikan')>Dikembalikan</option>
                                                    </select>
                                                    <button class="sikita-btn-outline" type="submit">Simpan</button>
                                                </form>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="admin-patient-pagination">{{ $payments->links() }}</div>
                    @endif
                </section>
            </div>
        </main>
    </div>
</body>
</html>
