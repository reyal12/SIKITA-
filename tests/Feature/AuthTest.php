<?php

namespace Tests\Feature;

use App\Models\Peran;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PeranSeeder::class);
    }

    public function test_halaman_login_dan_registrasi_dapat_dibuka_oleh_tamu(): void
    {
        $responseLogin = $this->get('/login');
        $responseLogin->assertStatus(200);
        $responseLogin->assertSee('Masuk ke Akun');

        $responseRegister = $this->get('/register');
        $responseRegister->assertStatus(200);
        $responseRegister->assertSee('Daftar Akun Pasien');
    }

    public function test_registrasi_pasien_baru_berhasil_dan_diarahkan_kembali_ke_halaman_login(): void
    {
        $payload = [
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ];

        $response = $this->post('/register', $payload);

        // Setelah daftar, dialihkan kembali ke halaman login dengan pesan sukses
        $response->assertRedirect(route('login'));
        $response->assertSessionHas('sukses');

        // Pengguna tetap sebagai tamu (belum otomatis login)
        $this->assertGuest();

        // Akun terdaftar di tabel users
        $this->assertDatabaseHas('users', [
            'email' => 'budi@example.com',
            'name' => 'Budi Santoso',
        ]);

        $user = User::where('email', 'budi@example.com')->first();
        $this->assertNotNull($user);

        // Peran pasien otomatis ditugaskan
        $this->assertTrue($user->punyaPeran('pasien'));

        // Tidak boleh membuat baris di tabel pasien (sesuai instruksi)
        $this->assertEquals(0, DB::table('pasien')->count());
    }

    public function test_dokter_dapat_mendaftar_dan_masuk_dengan_portal_dokter(): void
    {
        $this->get(route('login.dokter'))
            ->assertOk()
            ->assertSee('Masuk Dokter')
            ->assertDontSee(route('register.dokter'))
            ->assertSee('Akun dokter didaftarkan oleh administrator klinik.');

        $this->post(route('register.dokter.store'), [
            'name' => 'Dr. Sari',
            'email' => 'sari.dokter@example.com',
            'phone' => '08123456789',
            'license_number' => 'SIP-TEST-001',
            'specialty' => 'Dokter Umum',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('login.dokter'));

        $doctor = User::where('email', 'sari.dokter@example.com')->firstOrFail();
        $this->assertTrue($doctor->punyaPeran('dokter'));
        $this->assertDatabaseHas('dokter', [
            'pengguna_id' => $doctor->id,
            'nama_lengkap' => 'Dr. Sari',
            'nomor_izin_praktik' => 'SIP-TEST-001',
            'aktif' => true,
        ]);

        $this->post(route('login.dokter.store'), [
            'email' => 'sari.dokter@example.com',
            'password' => 'password123',
        ])->assertRedirect(route('dokter.dashboard'));

        $this->assertAuthenticatedAs($doctor);
    }

    public function test_pasien_tidak_dapat_menggunakan_portal_login_dokter(): void
    {
        $patient = $this->createPatientUser();

        $this->from(route('login.dokter'))
            ->post(route('login.dokter.store'), [
                'email' => $patient->email,
                'password' => 'password123',
            ])
            ->assertRedirect(route('login.dokter'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_admin_dari_seeder_berhasil_dan_masuk_ke_dashboard_admin(): void
    {
        $this->seed(DatabaseSeeder::class);

        $adminEmail = config('sikita.admin.email', 'admin@sikita.test');
        $adminPassword = config('sikita.admin.password', 'admin12345');

        $response = $this->post('/login', [
            'email' => $adminEmail,
            'password' => $adminPassword,
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticated();

        // Admin dapat membuka dashboard admin
        $dashboardResponse = $this->get('/admin/dashboard');
        $dashboardResponse->assertStatus(200);
        $dashboardResponse->assertSee('Panel Administrator Klinik');
        $dashboardResponse->assertSee($adminEmail);
        $dashboardResponse->assertSee('Navigasi administrator');
        $dashboardResponse->assertSee('Dashboard');
        $dashboardResponse->assertSee('Pasien');
        $dashboardResponse->assertSee('Dokter');
        $dashboardResponse->assertSee('Jadwal Dokter');
        $dashboardResponse->assertSee('Obat');
        $dashboardResponse->assertSee('Akun');
        $dashboardResponse->assertSee('Pantau Pendaftaran & Pelayanan');
        $dashboardResponse->assertSee('href="'.route('admin.pasien.index').'"', false);
        $dashboardResponse->assertSee('href="'.route('admin.dokter.index').'"', false);
        $dashboardResponse->assertSee('href="'.route('admin.jadwal-dokter.index').'"', false);
        $dashboardResponse->assertDontSee('href="/admin/spesialis"', false);
        $dashboardResponse->assertSee('href="'.route('admin.akun.index').'"', false);
        $dashboardResponse->assertSee('href="'.route('admin.obat.index').'"', false);
        $dashboardResponse->assertSee('href="'.route('admin.pemantauan.pendaftaran.index').'"', false);
        $dashboardResponse->assertDontSee('Informasi Klinik');
        $dashboardResponse->assertDontSee('Laporan');
        $dashboardResponse->assertDontSee('Catat tagihan');
        $dashboardResponse->assertDontSee('Riwayat pembayaran');
        $dashboardResponse->assertDontSee('Tagihan menunggu');
    }

    public function test_pasien_membuka_dashboard_admin_menghasilkan_error_403_berbahasa_indonesia(): void
    {
        $pasien = User::create([
            'name' => 'Pasien Uji',
            'email' => 'pasien@example.com',
            'password' => Hash::make('password123'),
        ]);
        $peranPasien = Peran::where('kode', 'pasien')->first();
        $pasien->peran()->attach($peranPasien->id);

        $response = $this->actingAs($pasien)->get('/admin/dashboard');

        $response->assertStatus(403);
        $response->assertSee('Akses Ditolak');
        $response->assertSee('Anda tidak memiliki hak akses untuk membuka halaman ini.');
    }

    public function test_doctor_and_patient_are_denied_access_to_admin_routes(): void
    {
        foreach (['dokter', 'pasien'] as $role) {
            $user = User::factory()->create();
            $user->peran()->attach(Peran::where('kode', $role)->value('id'));

            foreach ([
                '/admin/dashboard',
                '/admin/pasien',
                '/admin/dokter',
                '/admin/jadwal-dokter',
                '/admin/obat',
                '/admin/akun',
                '/admin/pemantauan/pendaftaran',
                '/admin/pemantauan/pelayanan',
            ] as $uri) {
                $this->actingAs($user)->get($uri)->assertForbidden();
            }
        }
    }

    public function test_every_admin_route_uses_authentication_and_admin_role_middleware(): void
    {
        $adminRoutes = array_filter(
            app('router')->getRoutes()->getRoutes(),
            static fn (Route $route): bool => str_starts_with($route->uri(), 'admin/'),
        );

        $this->assertNotEmpty($adminRoutes);

        foreach ($adminRoutes as $route) {
            $this->assertContains('auth', $route->middleware(), $route->uri());
            $this->assertContains('peran:admin', $route->middleware(), $route->uri());
        }
    }

    public function test_admin_sidebar_highlights_the_current_menu_on_all_seven_sections(): void
    {
        $admin = User::factory()->create();
        $admin->peran()->attach(Peran::where('kode', 'admin')->value('id'));

        foreach ([
            'admin.dashboard',
            'admin.pasien.index',
            'admin.dokter.index',
            'admin.jadwal-dokter.index',
            'admin.obat.index',
            'admin.akun.index',
            'admin.pemantauan.pendaftaran.index',
            'admin.pemantauan.pelayanan.index',
        ] as $routeName) {
            $response = $this->actingAs($admin)->get(route($routeName))->assertOk();

            $this->assertSame(1, substr_count($response->getContent(), 'aria-current="page"'), $routeName);
        }
    }

    public function test_pengguna_yang_sudah_login_diarahkan_ke_dashboard_saat_membuka_halaman_login_atau_register(): void
    {
        $admin = User::create([
            'name' => 'Admin Test',
            'email' => 'admin_test@example.com',
            'password' => Hash::make('password123'),
        ]);
        $peranAdmin = Peran::where('kode', 'admin')->first();
        $admin->peran()->attach($peranAdmin->id);

        $responseLogin = $this->actingAs($admin)->get('/login');
        $responseLogin->assertRedirect(route('admin.dashboard'));

        $responseRegister = $this->actingAs($admin)->get('/register');
        $responseRegister->assertRedirect(route('admin.dashboard'));
    }

    public function test_logout_hanya_bisa_lewat_post_dan_menghapus_sesi(): void
    {
        $user = User::create([
            'name' => 'User Keluar',
            'email' => 'keluar@example.com',
            'password' => Hash::make('password123'),
        ]);
        $peranPasien = Peran::where('kode', 'pasien')->first();
        $user->peran()->attach($peranPasien->id);

        // GET /logout tidak diizinkan
        $this->actingAs($user)->get('/logout')->assertStatus(405);

        // POST /logout berhasil
        $response = $this->actingAs($user)->post('/logout');
        $response->assertRedirect(route('login'));
        $this->assertGuest();

        // Setelah logout, tidak dapat membuka dashboard pasien lagi
        $this->get('/pasien/dashboard')->assertRedirect(route('login'));
    }

    public function test_prioritas_redirect_dashboard_admin_lebih_tinggi_dari_dokter_dan_pasien(): void
    {
        $multiUser = User::create([
            'name' => 'Dokter dan Admin',
            'email' => 'multirole@example.com',
            'password' => Hash::make('password123'),
        ]);
        $peranAdmin = Peran::where('kode', 'admin')->first();
        $peranDokter = Peran::where('kode', 'dokter')->first();

        // Pengguna memiliki peran admin dan dokter
        $multiUser->peran()->attach([$peranAdmin->id, $peranDokter->id]);

        $this->assertEquals('admin.dashboard', $multiUser->dashboardRoute());

        $response = $this->post('/login', [
            'email' => 'multirole@example.com',
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
    }

    public function test_rate_limiting_login_maksimal_5_kali_percobaan(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'email' => 'salah@example.com',
                'password' => 'passwordsalah',
            ]);
        }

        // Percobaan ke-6 harus ditolak oleh rate limiter (throttling)
        $responseKeenam = $this->post('/login', [
            'email' => 'salah@example.com',
            'password' => 'passwordsalah',
        ]);

        $responseKeenam->assertSessionHasErrors('email');
        $this->assertStringContainsString('Terlalu banyak percobaan login', session('errors')->first('email'));
    }

    public function test_pasien_yang_mendaftar_dapat_langsung_login_dan_mengakses_dashboard_pasien_tanpa_error_403(): void
    {
        $payload = [
            'name' => 'Siti Nurhaliza',
            'email' => 'siti@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ];

        // 1. Pasien mendaftar
        $registerResponse = $this->post('/register', $payload);
        $registerResponse->assertRedirect(route('login'));

        // 2. Pasien login dengan kredensial yang baru didaftarkan
        $loginResponse = $this->post('/login', [
            'email' => 'siti@example.com',
            'password' => 'password123',
        ]);

        $loginResponse->assertRedirect(route('pasien.dashboard'));
        $this->assertAuthenticated();

        // 3. Pasien dapat membuka dashboard pasien tanpa error 403 Akses Ditolak
        $dashboardResponse = $this->get('/pasien/dashboard');
        $dashboardResponse->assertStatus(200);
        $dashboardResponse->assertSee('Selamat Datang, Siti Nurhaliza!');
        $dashboardResponse->assertDontSee('Akses Ditolak');
    }

    public function test_pengguna_tanpa_peran_otomatis_diberikan_peran_pasien_saat_login_atau_buka_dashboard(): void
    {
        $userTanpaPeran = User::create([
            'name' => 'Akun Yatim',
            'email' => 'yatim@example.com',
            'password' => Hash::make('password123'),
        ]);

        // Verifikasi awal: akun belum memiliki peran apa pun
        $this->assertSame(0, $userTanpaPeran->peran()->count());

        // Login dengan akun tersebut
        $loginResponse = $this->post('/login', [
            'email' => 'yatim@example.com',
            'password' => 'password123',
        ]);

        $loginResponse->assertRedirect(route('pasien.dashboard'));
        $this->assertAuthenticated();

        // Peran pasien otomatis ditugaskan
        $this->assertTrue($userTanpaPeran->fresh()->punyaPeran('pasien'));

        // Dashboard dapat diakses dengan sukses
        $dashboardResponse = $this->get('/pasien/dashboard');
        $dashboardResponse->assertStatus(200);
        $dashboardResponse->assertDontSee('Akses Ditolak');
    }

    private function createPatientUser(): User
    {
        $patient = User::factory()->create(['password' => 'password123']);
        $patient->peran()->attach(Peran::where('kode', 'pasien')->value('id'));

        return $patient;
    }
}
