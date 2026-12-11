<?php

namespace Tests\Feature;

use App\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class UpdatePasswordTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge('sqlite');

        Schema::create('users', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->string('email');
            $table->string('password');
            $table->boolean('admin')->default(false);
            $table->boolean('active')->default(true);
            $table->boolean('notify')->default(false);
            $table->rememberToken();
            $table->timestamps();
        });
    }

    public function testPasswordChangeCannotModifyOtherUserAttributes()
    {
        $user = User::create([
            'name' => 'Test user',
            'email' => 'user@example.test',
            'password' => Hash::make('original-password'),
            'admin' => false,
            'active' => true,
            'notify' => false,
        ]);

        $this->actingAs($user)->get('/users')->assertStatus(403);

        $this->post('/users/password', [
            'original_password' => 'original-password',
            'password' => 'new-password',
            'password2' => 'new-password',
            'admin' => 1,
            'active' => 0,
            'name' => 'Changed',
            'email' => 'changed@example.test',
            'notify' => 1,
        ])->assertRedirect()->assertSessionHas('status', 'Passwords updated!');

        $user->refresh();
        $this->assertTrue(Hash::check('new-password', $user->password));
        $this->assertEquals(0, $user->admin);
        $this->assertEquals(1, $user->active);
        $this->assertEquals(0, $user->notify);
        $this->assertSame('Test user', $user->name);
        $this->assertSame('user@example.test', $user->email);
        $this->get('/users')->assertStatus(403);
    }

    public function testIncorrectCurrentPasswordDoesNotChangePasswordOrPrivileges()
    {
        $user = User::create([
            'name' => 'Test user',
            'email' => 'user@example.test',
            'password' => Hash::make('original-password'),
            'admin' => false,
            'active' => true,
        ]);

        $this->actingAs($user)->post('/users/password', [
            'original_password' => 'incorrect',
            'password' => 'new-password',
            'password2' => 'new-password',
            'admin' => 1,
        ])->assertRedirect()->assertSessionHas('status', 'Invalid current password!');

        $user->refresh();
        $this->assertTrue(Hash::check('original-password', $user->password));
        $this->assertEquals(0, $user->admin);
    }
}
