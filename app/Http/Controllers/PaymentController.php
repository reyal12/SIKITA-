<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:menunggu,dibayar,gagal,dikembalikan'],
        ]);

        $search = trim((string) ($filters['search'] ?? ''));
        $status = $filters['status'] ?? '';

        $payments = DB::table('pembayaran as b')
            ->join('pasien as p', 'p.id', '=', 'b.pasien_id')
            ->leftJoin('janji_temu as j', 'j.id', '=', 'b.janji_temu_id')
            ->when($search !== '', function ($query) use ($search): void {
                $like = '%'.$search.'%';
                $query->where(function ($inner) use ($like): void {
                    $inner->where('b.nomor_pembayaran', 'like', $like)
                        ->orWhere('p.nama_lengkap', 'like', $like)
                        ->orWhere('p.nomor_pasien', 'like', $like);
                });
            })
            ->when($status !== '', fn ($query) => $query->where('b.status', $status))
            ->orderByDesc('b.created_at')
            ->paginate(15, [
                'b.*',
                'p.nama_lengkap as nama_pasien',
                'p.nomor_pasien',
                'j.nomor_janji',
                'j.tanggal_janji',
            ])
            ->withQueryString();

        $patients = DB::table('pasien')
            ->whereNull('deleted_at')
            ->orderBy('nama_lengkap')
            ->get(['id', 'nomor_pasien', 'nama_lengkap']);

        $appointments = DB::table('janji_temu as j')
            ->join('pasien as p', 'p.id', '=', 'j.pasien_id')
            ->whereNull('p.deleted_at')
            ->orderByDesc('j.tanggal_janji')
            ->limit(50)
            ->get([
                'j.id',
                'j.pasien_id',
                'j.nomor_janji',
                'j.tanggal_janji',
                'p.nama_lengkap as nama_pasien',
            ]);

        return view('dashboard.admin.pembayaran.index', [
            'user' => $request->user(),
            'payments' => $payments,
            'patients' => $patients,
            'appointments' => $appointments,
            'filters' => [
                'search' => $search,
                'status' => $status,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'patient_id' => ['required', 'integer', 'exists:pasien,id'],
            'appointment_id' => ['nullable', 'integer', 'exists:janji_temu,id'],
            'amount' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'payment_method' => ['required', 'in:tunai,transfer_bank,kartu,dompet_digital,bpjs'],
            'status' => ['required', 'in:menunggu,dibayar,gagal,dikembalikan'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        if ($validated['payment_method'] !== 'bpjs' && (float) $validated['amount'] <= 0) {
            throw ValidationException::withMessages([
                'amount' => 'Jumlah tagihan harus lebih dari 0 untuk metode pembayaran non-BPJS.',
            ]);
        }

        if (isset($validated['appointment_id'])) {
            $appointmentBelongsToPatient = DB::table('janji_temu')
                ->where('id', $validated['appointment_id'])
                ->where('pasien_id', $validated['patient_id'])
                ->exists();

            if (! $appointmentBelongsToPatient) {
                throw ValidationException::withMessages([
                    'appointment_id' => 'Janji temu tidak cocok dengan pasien yang dipilih.',
                ]);
            }
        }

        $amount = $validated['payment_method'] === 'bpjs' ? 0 : $validated['amount'];

        DB::table('pembayaran')->insert([
            'nomor_pembayaran' => 'BYR-'.Str::upper(Str::random(12)),
            'pasien_id' => $validated['patient_id'],
            'janji_temu_id' => $validated['appointment_id'] ?? null,
            'dibuat_oleh' => $request->user()->id,
            'jumlah' => $amount,
            'metode_pembayaran' => $validated['payment_method'],
            'status' => $validated['status'],
            'dibayar_pada' => $validated['status'] === 'dibayar' ? now() : null,
            'catatan' => $validated['notes'] ?? null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->route('admin.pembayaran.index')
            ->with('sukses', 'Tagihan berhasil dicatat.');
    }

    public function updateStatus(Request $request, int $payment): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:menunggu,dibayar,gagal,dikembalikan'],
        ]);

        $updated = DB::table('pembayaran')
            ->where('id', $payment)
            ->update([
                'status' => $validated['status'],
                'dibayar_pada' => $validated['status'] === 'dibayar' ? now() : null,
                'updated_at' => now(),
            ]);

        if ($updated === 0) {
            abort_unless(DB::table('pembayaran')->where('id', $payment)->exists(), 404);
        }

        return redirect()->route('admin.pembayaran.index')
            ->with('sukses', 'Status pembayaran berhasil diperbarui.');
    }

    public function payByPatient(Request $request, int $payment): RedirectResponse
    {
        $patient = DB::table('pasien')
            ->where('pengguna_id', $request->user()->id)
            ->whereNull('deleted_at')
            ->first();

        abort_if($patient === null, 404);

        $paymentData = DB::table('pembayaran')
            ->where('id', $payment)
            ->where('pasien_id', $patient->id)
            ->first();

        abort_if($paymentData === null, 404);

        if ($paymentData->status !== 'menunggu') {
            return redirect()->route('pasien.pembayaran')
                ->withErrors(['payment' => 'Tagihan ini sudah diproses dan tidak dapat diubah.']);
        }

        $validated = $request->validate([
            'payment_method' => ['required', 'in:tunai,transfer_bank,kartu,dompet_digital,bpjs'],
            'bpjs_number' => ['nullable', 'string', 'max:50'],
        ]);

        if ($validated['payment_method'] === 'bpjs' && blank($validated['bpjs_number'] ?? null)) {
            throw ValidationException::withMessages([
                'bpjs_number' => 'Nomor kartu BPJS Kesehatan wajib diisi jika memilih metode BPJS.',
            ]);
        }

        $noteParts = array_filter([
            $paymentData->catatan,
            $validated['payment_method'] === 'bpjs'
                ? 'Pengajuan BPJS Kesehatan (No. '.$validated['bpjs_number'].') — menunggu verifikasi admin.'
                : 'Konfirmasi metode '.$this->methodLabel($validated['payment_method']).' oleh pasien — menunggu verifikasi admin.',
        ]);

        DB::table('pembayaran')
            ->where('id', $payment)
            ->update([
                'metode_pembayaran' => $validated['payment_method'],
                'catatan' => implode(' | ', $noteParts),
                'updated_at' => now(),
            ]);

        return redirect()->route('pasien.pembayaran')
            ->with('sukses', 'Konfirmasi metode pembayaran berhasil dikirim. Menunggu verifikasi admin klinik.');
    }

    private function methodLabel(string $method): string
    {
        return [
            'tunai' => 'Tunai',
            'transfer_bank' => 'Transfer bank',
            'kartu' => 'Kartu',
            'dompet_digital' => 'Dompet digital',
            'bpjs' => 'BPJS Kesehatan',
        ][$method] ?? $method;
    }
}
