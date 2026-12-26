<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FlipPlayApiTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role = 'user'): User
    {
        $user = User::create([
            'name' => 'Mahasiswa Demo',
            'email' => uniqid('mahasiswa_', true).'@example.test',
            'password' => 'password-demo',
        ]);

        if ($role !== 'user') {
            $user->forceFill(['role' => $role])->save();
        }

        return $user->refresh();
    }

    private function mediaPayload(string $title = 'Cahaya Kota'): array
    {
        return [
            'title' => $title,
            'type' => 'film',
            'genre' => 'Drama',
            'release_year' => 2026,
            'description' => 'Contoh media FlipPlay Modul 5',
        ];
    }

    private function tokenFor(User $user): string
    {
        return auth('api')->login($user);
    }

    public function test_register_login_me_logout_dan_token_tidak_dapat_dipakai_lagi(): void
    {
        $payload = [
            'name' => 'Pengguna Baru',
            'email' => 'pengguna-baru@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ];

        $this->postJson('/api/auth/register', $payload)
            ->assertCreated()
            ->assertJsonPath('data.role', 'user');

        $login = $this->postJson('/api/auth/login', [
            'email' => $payload['email'],
            'password' => $payload['password'],
        ])->assertOk();

        $token = $login->json('token');
        $this->assertNotEmpty($token);

        $this->withToken($token)->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('data.email', $payload['email']);

        $this->withToken($token)->postJson('/api/auth/logout')->assertOk();

        $this->withToken($token)->getJson('/api/auth/me')->assertUnauthorized();
    }

    public function test_register_menolak_role_yang_dikirim_client(): void
    {
        $this->postJson('/api/auth/register', [
            'name' => 'Percobaan Creator',
            'email' => 'percobaan-creator@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'creator',
        ])->assertUnprocessable()->assertJsonValidationErrors('role');

        $this->assertDatabaseMissing('users', ['email' => 'percobaan-creator@example.test']);
    }

    public function test_login_dengan_kredensial_salah_mengembalikan_401(): void
    {
        $user = $this->makeUser();

        $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'password-salah',
        ])->assertUnauthorized();
    }

    public function test_creator_studio_menolak_tanpa_token_dan_role_user(): void
    {
        $this->getJson('/api/creator/media')->assertUnauthorized();

        $userToken = $this->tokenFor($this->makeUser('user'));
        $this->withToken($userToken)->getJson('/api/creator/media')->assertForbidden();

        $creatorToken = $this->tokenFor($this->makeUser('creator'));
        $this->withToken($creatorToken)->getJson('/api/creator/media')->assertOk();
    }

    public function test_creator_dapat_melakukan_crud_media_dan_katalog_tetap_public(): void
    {
        $creatorToken = $this->tokenFor($this->makeUser('creator'));

        $created = $this->withToken($creatorToken)
            ->postJson('/api/creator/media', $this->mediaPayload())
            ->assertCreated()
            ->assertJsonPath('data.title', 'Cahaya Kota');

        $mediaId = $created->json('data.id');

        $this->getJson('/api/media/'.$mediaId)
            ->assertOk()
            ->assertJsonPath('data.title', 'Cahaya Kota');

        $this->withToken($creatorToken)
            ->patchJson('/api/creator/media/'.$mediaId, ['genre' => 'Komedi'])
            ->assertOk()
            ->assertJsonPath('data.genre', 'Komedi');

        $this->withToken($creatorToken)
            ->deleteJson('/api/creator/media/'.$mediaId)
            ->assertOk()
            ->assertJsonPath('data', null);

        $this->getJson('/api/media/'.$mediaId)->assertNotFound();
    }

    public function test_thumbnail_disimpan_di_public_storage_dan_url_dikembalikan(): void
    {
        Storage::fake('public');
        $creatorToken = $this->tokenFor($this->makeUser('creator'));

        $response = $this->withToken($creatorToken)->post('/api/creator/media', [
            ...$this->mediaPayload('Konten dengan Thumbnail'),
            'thumbnail' => UploadedFile::fake()->image('thumbnail.jpg'),
        ], ['Accept' => 'application/json']);

        $response->assertCreated();
        $path = $response->json('data.thumbnail_path');
        $this->assertNotEmpty($path);
        $this->assertNotEmpty($response->json('data.thumbnail_url'));
        Storage::disk('public')->assertExists($path);
    }

    public function test_upload_thumbnail_menerapkan_validasi_tipe_file(): void
    {
        Storage::fake('public');
        $creatorToken = $this->tokenFor($this->makeUser('creator'));

        $response = $this->withToken($creatorToken)->post('/api/creator/media', [
            ...$this->mediaPayload('Konten File Salah'),
            'thumbnail' => UploadedFile::fake()->create('script.txt', 10, 'text/plain'),
        ], ['Accept' => 'application/json']);

        $response->assertUnprocessable()->assertJsonValidationErrors('thumbnail');
    }

    public function test_user_hanya_dapat_mengelola_koleksi_miliknya_sendiri(): void
    {
        $owner = $this->makeUser('user');
        $otherUser = $this->makeUser('user');
        $token = $this->tokenFor($owner);

        $this->withToken($token)->getJson('/api/users/'.$otherUser->id)
            ->assertForbidden();

        $this->withToken($token)->getJson('/api/users/'.$owner->id.'/collection')
            ->assertOk();
    }
}
