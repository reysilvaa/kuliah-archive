<?php

namespace Tests\Unit\Models;

use App\Models\MstAnggota;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test model uses correct table and primary key
     */
    public function test_uses_correct_table_and_primary_key(): void
    {
        $model = new User;

        $this->assertEquals('users', $model->getTable());
        $this->assertEquals('username', $model->getKeyName());
    }

    /**
     * Test password is automatically hashed
     */
    public function test_password_automatically_hashed(): void
    {
        $user = User::factory()->create([
            'password' => 'plainpassword',
        ]);

        $this->assertNotEquals('plainpassword', $user->password);
        $this->assertTrue(Hash::check('plainpassword', $user->password));
    }

    /**
     * Test model fillable attributes
     */
    public function test_fillable_attributes(): void
    {
        $model = new User;
        $fillable = $model->getFillable();

        $this->assertContains('username', $fillable);
        $this->assertContains('firstname', $fillable);
        $this->assertContains('lastname', $fillable);
        $this->assertContains('email', $fillable);
        $this->assertContains('password', $fillable);
        $this->assertContains('idroles', $fillable);
    }

    /**
     * Test hidden attributes
     */
    public function test_hidden_attributes(): void
    {
        $user = User::factory()->create();
        $array = $user->toArray();

        $this->assertArrayNotHasKey('password', $array);
        $this->assertArrayNotHasKey('remember_token', $array);
    }

    /**
     * Test mst_anggota relationship
     */
    public function test_mst_anggota_relationship(): void
    {
        $user = User::factory()->create(['username' => 'testuser']);
        $anggota = MstAnggota::factory()->create([
            'nik' => 'TEST001',
            'user_id' => $user->id, // Menggunakan id dari database untuk foreign key
        ]);

        // Test bahwa foreign key tersimpan dengan benar
        $this->assertEquals($user->id, $anggota->user_id);
        
        // Test bahwa kita bisa mencari anggota berdasarkan user_id
        $foundAnggota = MstAnggota::where('user_id', $user->id)->first();
        $this->assertNotNull($foundAnggota);
        $this->assertEquals($anggota->nik, $foundAnggota->nik);
    }

    /**
     * Test can create user
     */
    public function test_can_create_user(): void
    {
        $user = User::create([
            'username' => 'testuser',
            'firstname' => 'Test',
            'lastname' => 'User',
            'email' => 'test@example.com',
            'password' => 'password123',
            'idroles' => 'anggot',
            'isactive' => '1',
        ]);

        $this->assertDatabaseHas('users', [
            'username' => 'testuser',
            'email' => 'test@example.com',
        ]);
    }
}
