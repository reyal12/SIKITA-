@extends('dashboard.pasien.layout')

@section('content')
    <section class="patient-section-card patient-page-card">
        <div class="patient-section-heading">
            <div>
                <span class="patient-card-eyebrow">Agenda Anda</span>
                <h2>Detail Janji Temu</h2>
            </div>
            <span class="dashboard-badge dashboard-badge--{{ $appointment->status }}">
                {{ ['terjadwal' => 'Terjadwal', 'selesai' => 'Selesai', 'dibatalkan' => 'Dibatalkan'][$appointment->status] ?? $appointment->status }}
            </span>
        </div>

        <div class="patient-appointment-detail">
            <div class="patient-detail-number">
                <span class="patient-meta-label">Nomor janji temu</span>
                <strong>{{ $appointment->nomor_janji }}</strong>
            </div>
            <div class="patient-detail-grid">
                <div>
                    <span class="patient-meta-label">Dokter</span>
                    <strong>{{ $appointment->nama_dokter }}</strong>
                </div>
                <div>
                    <span class="patient-meta-label">Spesialis</span>
                    <strong>{{ $appointment->nama_spesialis }}</strong>
                </div>
                <div>
                    <span class="patient-meta-label">Tanggal kunjungan</span>
                    <strong>{{ \Illuminate\Support\Carbon::parse($appointment->tanggal_janji)->format('d M Y') }}</strong>
                </div>
                <div>
                    <span class="patient-meta-label">Waktu praktik</span>
                    <strong>{{ substr($appointment->waktu_mulai, 0, 5) }} WIB</strong>
                </div>
                <div>
                    <span class="patient-meta-label">Nomor antrean</span>
                    <strong>#{{ $appointment->nomor_antrean }}</strong>
                </div>
                <div>
                    <span class="patient-meta-label">Keluhan utama</span>
                    <strong>{{ $appointment->keluhan_utama ?: 'Tidak dicantumkan' }}</strong>
                </div>
            </div>

            @if ($appointment->catatan)
                <div class="patient-detail-notes">
                    <span class="patient-meta-label">Catatan klinik</span>
                    <p>{{ $appointment->catatan }}</p>
                </div>
            @endif
        </div>

        <div class="patient-card-actions">
            <a class="patient-button patient-button--light" href="{{ route('pasien.janji-temu') }}">Kembali ke Janji Temu</a>
            @if ($appointment->status === 'terjadwal')
                <form method="POST" action="{{ route('pasien.janji-temu.cancel', $appointment->id) }}" onsubmit="return confirm('Batalkan janji temu ini?')">
                    @csrf
                    <button class="patient-button patient-button--light" type="submit">Batalkan Janji Temu</button>
                </form>
            @endif
        </div>
    </section>
@endsection
