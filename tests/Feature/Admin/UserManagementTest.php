<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admins_cannot_open_admin_pages(): void
    {
        foreach ([$this->employee(), $this->technician()] as $user) {
            $this->actingAs($user)->get('/admin/users')->assertForbidden();
            $this->actingAs($user)->get('/admin/categories')->assertForbidden();
            $this->actingAs($user)->post('/admin/users', [])->assertForbidden();
        }
    }

    public function test_admin_creates_account(): void
    {
        $this->actingAs($this->admin())->post('/admin/users', [
            'name' => 'Dian Sastro',
            'email' => 'dian@helpdesk.test',
            'department' => 'Keuangan',
            'role' => Role::Teknisi->value,
            'is_active' => 1,
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect('/admin/users');

        $user = User::where('email', 'dian@helpdesk.test')->sole();
        $this->assertSame(Role::Teknisi, $user->role);
        $this->assertTrue(Hash::check('rahasia123', $user->password));
    }

    public function test_weak_password_is_rejected(): void
    {
        $this->actingAs($this->admin())->post('/admin/users', [
            'name' => 'Lemah',
            'email' => 'lemah@helpdesk.test',
            'role' => Role::Karyawan->value,
            'password' => 'abcdefgh',
            'password_confirmation' => 'abcdefgh',
        ])->assertSessionHasErrors('password');
    }

    public function test_admin_can_deactivate_user_who_then_cannot_log_in(): void
    {
        $admin = $this->admin();
        $employee = $this->employee();

        $this->actingAs($admin)->put(route('admin.users.update', $employee), [
            'name' => $employee->name,
            'email' => $employee->email,
            'role' => Role::Karyawan->value,
            'is_active' => 0,
        ])->assertRedirect('/admin/users');

        $this->assertFalse($employee->fresh()->is_active);
        $this->assertTrue(Hash::check('password', $employee->fresh()->password), 'Kata sandi kosong tidak boleh mengubah kata sandi');

        auth()->logout();
        $this->post('/login', ['email' => $employee->email, 'password' => 'password'])->assertSessionHasErrors('email');
    }

    public function test_admin_cannot_lock_themselves_out(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->put(route('admin.users.update', $admin), [
            'name' => $admin->name,
            'email' => $admin->email,
            'role' => Role::Karyawan->value,
            'is_active' => 0,
        ]);

        $this->assertSame(Role::Admin, $admin->fresh()->role);
        $this->assertTrue($admin->fresh()->is_active);
    }

    public function test_inactive_category_is_hidden_from_ticket_form(): void
    {
        $admin = $this->admin();
        $category = Category::factory()->create(['name' => 'Telepon Kantor']);

        $offered = fn ($categories) => $categories->contains('id', $category->id);

        $this->actingAs($admin)->get('/tickets/create')->assertViewHas('categories', $offered);

        // Checkbox "aktif" tidak dicentang -> kategori dinonaktifkan.
        $this->actingAs($admin)->patch(route('admin.categories.update', $category), ['name' => 'Telepon Kantor'])->assertSessionHas('success');

        $this->assertFalse($category->fresh()->is_active);
        $this->actingAs($admin)->get('/tickets/create')->assertViewHas('categories', fn ($categories) => ! $offered($categories));
    }
}
