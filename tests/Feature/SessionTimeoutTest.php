<?php

namespace Tests\Feature;

use App\Models\Peran;
use App\Models\User;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SessionTimeoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PeranSeeder::class);
    }

    public function test_pengguna_aktif_dapat_mengakses_halaman_dan_waktu_aktif_diperbarui(): void
    {
        $patient = $this->createPatientUser();

        $response = $this->actingAs($patient)->get(route('pasien.dashboard'));

        $response->assertOk();
        $this->assertAuthenticatedAs($patient);
        $this->assertNotNull(session('last_activity_time'));
    }

    public function test_pengguna_di_logout_otomatis_jika_inaktif_melebihi_batas_waktu(): void
    {
        $patient = $this->createPatientUser();

        // Simulasikan aktivitas terakhir 70 detik yang lalu (timeout 60 detik / 1 menit)
        $expiredTime = time() - 70;

        $response = $this->actingAs($patient)
            ->withSession(['last_activity_time' => $expiredTime])
            ->get(route('pasien.dashboard'));

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('peringatan');
        $this->assertGuest();
    }

    public function test_dokter_di_logout_dan_diarahkan_ke_portal_dokter_jika_timeout(): void
    {
        $doctor = $this->createDoctorUser();

        $expiredTime = time() - 70;

        $response = $this->actingAs($doctor)
            ->withSession(['last_activity_time' => $expiredTime])
            ->get(route('dokter.dashboard'));

        $response->assertRedirect(route('login.dokter'));
        $response->assertSessionHas('peringatan');
        $this->assertGuest();
    }

    public function test_request_json_menerima_status_401_saat_timeout(): void
    {
        $patient = $this->createPatientUser();
        $expiredTime = time() - 70;

        $response = $this->actingAs($patient)
            ->withSession(['last_activity_time' => $expiredTime])
            ->getJson(route('pasien.dashboard'));

        $response->assertStatus(401);
        $this->assertGuest();
    }

    private function createPatientUser(): User
    {
        $patient = User::factory()->create(['password' => 'password123']);
        $patient->peran()->attach(Peran::where('kode', 'pasien')->value('id'));

        return $patient;
    }

    private function createDoctorUser(): User
    {
        $doctorUser = User::factory()->create(['password' => 'password123']);
        $doctorUser->peran()->attach(Peran::where('kode', 'dokter')->value('id'));

        $specialtyId = DB::table('spesialis')->insertGetId([
            'nama' => 'Spesialis Umum',
            'kode' => 'SP-UMUM',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('dokter')->insert([
            'pengguna_id' => $doctorUser->id,
            'spesialis_id' => $specialtyId,
            'nomor_dokter' => 'DR-001',
            'nama_lengkap' => $doctorUser->name,
            'nomor_izin_praktik' => 'SIP-001',
            'aktif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $doctorUser;
    }
}
