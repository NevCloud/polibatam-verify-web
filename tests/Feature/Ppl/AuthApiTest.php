<?php

namespace Tests\Feature\Ppl;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Ppl\SiapkanDataPpl;
use Tests\TestCase;

/**
 * Praktikum PPL – Feature Test: controller tambahan API mobile, AuthController.
 * Login dua tahap (password → TOTP → token 12 jam), profil, dan logout (token dihapus).
 */
class AuthApiTest extends TestCase
{
    use RefreshDatabase;
    use SiapkanDataPpl;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_login_dua_tahap_menghasilkan_token_bearer(): void
    {
        $admin = buatPengguna('admin_silau');
        $rahasia = pasang2fa($admin);

        $tantangan = $this->postJson('/api/v1/auth/login', [
            'email' => $admin->email, 'password' => 'password', 'nama_perangkat' => 'Pixel Uji PPL',
        ])->assertOk()->json('data.challenge_token');

        $response = $this->postJson('/api/v1/auth/two-factor', ['challenge_token' => $tantangan, 'code' => kodeTotp($rahasia)]);

        $response->assertOk()
            ->assertJson(['data' => ['token_type' => 'Bearer', 'pengguna' => ['email' => $admin->email, 'role' => 'admin_silau']]]);
        $this->assertNotNull($response->json('data.token'));
        $this->assertDatabaseHas('personal_access_tokens', ['tokenable_id' => $admin->id, 'name' => 'Pixel Uji PPL']);
    }

    public function test_422_login_tanpa_isian(): void
    {
        $this->postJson('/api/v1/auth/login', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email', 'password', 'nama_perangkat']);
    }

    public function test_peserta_tidak_boleh_login_ke_aplikasi_mobile(): void
    {
        $peserta = buatPengguna('peserta');

        $this->postJson('/api/v1/auth/login', [
            'email' => $peserta->email, 'password' => 'password', 'nama_perangkat' => 'Pixel Uji PPL',
        ])->assertForbidden(); // BR-60: API hanya untuk Admin SILAU & Admin Keuangan

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_200_profil_admin(): void
    {
        $token = $this->tokenAdmin('admin_keuangan');

        $this->getJson('/api/v1/me', $this->bearer($token))
            ->assertOk()
            ->assertJsonPath('data.role', 'admin_keuangan');
    }

    public function test_logout_menghapus_token_perangkat(): void
    {
        $token = $this->tokenAdmin('admin_silau');
        $this->assertDatabaseCount('personal_access_tokens', 1);

        $this->postJson('/api/v1/auth/logout', [], $this->bearer($token))->assertNoContent();

        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->getJson('/api/v1/me', $this->bearer($token))->assertStatus(401); // token lama tidak berlaku lagi
    }
}
