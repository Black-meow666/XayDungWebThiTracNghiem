<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_register_and_sign_in_with_student_code(): void
    {
        $this->post('/register', [
            'name' => 'Nguyen Van A',
            'email' => 'student@example.test',
            'student_code' => 'SV001',
            'class' => 'D22_TH01',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertRedirect('/login');

        $this->assertDatabaseHas('users', [
            'email' => 'student@example.test',
            'student_code' => 'SV001',
            'class' => 'D22_TH01',
            'role' => 'student',
        ]);
        $this->assertTrue(Hash::check('secret123', DB::table('users')->where('email', 'student@example.test')->value('password')));

        $this->post('/login', [
            'email' => 'SV001',
            'password' => 'secret123',
        ])->assertRedirect('/dashboard');
    }

    public function test_teacher_cannot_self_register_but_existing_teacher_can_sign_in(): void
    {
        $this->post('/register', [
            'role' => 'teacher',
            'name' => 'Teacher One',
            'username' => 'teacher1',
            'email' => 'teacher@example.test',
            'department' => 'Mathematics',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertSessionHasErrors(['role', 'student_code']);

        $this->assertDatabaseMissing('giangvien', [
            'username' => 'teacher1',
            'email' => 'teacher@example.test',
        ]);

        DB::table('giangvien')->insert([
            'name' => 'Teacher One',
            'username' => 'teacher1',
            'email' => 'teacher@example.test',
            'department' => 'Mathematics',
            'password' => Hash::make('secret123'),
            'role' => 'teacher',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->post('/login', [
            'email' => 'teacher1',
            'password' => 'secret123',
        ])->assertRedirect('/admin/quizzes');

        $this->assertDatabaseHas('giangvien', [
            'username' => 'teacher1',
            'department' => 'Mathematics',
            'role' => 'teacher',
        ]);
    }

    public function test_legacy_admin_password_is_accepted_and_upgraded(): void
    {
        DB::table('admins')->insert([
            'name' => 'Administrator',
            'username' => 'admin1',
            'password' => md5('secret123'),
            'role' => 'admin',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->post('/login', [
            'email' => 'admin1',
            'password' => 'secret123',
        ])->assertRedirect('/admin/quizzes');

        $storedPassword = DB::table('admins')->where('username', 'admin1')->value('password');
        $this->assertTrue(Hash::check('secret123', $storedPassword));
    }

    public function test_admin_login_page_redirects_to_quiz_management(): void
    {
        $admin = (object) [
            'id' => 1,
            'name' => 'Admin',
            'role' => 'admin',
        ];

        $this->withSession(['admin' => $admin])
            ->get('/login')
            ->assertRedirect('/admin/quizzes');

        $this->get('/admin/dashboard')->assertNotFound();
    }

    public function test_authenticated_non_student_is_signed_out_before_login_form_is_shown(): void
    {
        $user = User::factory()->create(['role' => 'teacher']);

        $this->actingAs($user)
            ->get('/login')
            ->assertOk()
            ->assertSee('Đăng Nhập');

        $this->assertGuest();
    }

    public function test_registration_form_uses_the_requested_sample_values(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertSee('Phạm Ngọc Sơn')
            ->assertSee('son@gmail.com')
            ->assertSee('DH52201373');
    }

    public function test_admin_can_delete_student_using_post_method_override(): void
    {
        $student = User::create([
            'name' => 'Student',
            'email' => 'student@example.test',
            'student_code' => 'SV001',
            'password' => Hash::make('secret123'),
            'role' => 'student',
            'is_active' => true,
        ]);
        $admin = (object) [
            'id' => 1,
            'name' => 'Admin',
            'role' => 'admin',
        ];

        $this->withSession(['admin' => $admin])
            ->post("/admin/users/{$student->id}", ['_method' => 'DELETE'])
            ->assertRedirect();

        $this->assertDatabaseMissing('users', ['id' => $student->id]);
    }

    public function test_admin_can_create_and_update_student_accounts(): void
    {
        $admin = (object) [
            'id' => 1,
            'name' => 'Admin',
            'role' => 'admin',
        ];

        $this->withSession(['admin' => $admin])
            ->post('/admin/users', [
                'student_code' => 'SV002',
                'name' => 'Student Two',
                'email' => 'student2@example.test',
                'password' => 'secret123',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $student = User::where('student_code', 'SV002')->firstOrFail();
        $this->assertSame('student', $student->role);
        $this->assertTrue(Hash::check('secret123', $student->password));

        $this->put("/admin/users/{$student->id}", [
            'student_code' => 'SV003',
            'name' => 'Updated Student',
            'email' => 'updated-student@example.test',
            'password' => 'updated123',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $student->refresh();
        $this->assertSame('SV003', $student->student_code);
        $this->assertSame('Updated Student', $student->name);
        $this->assertSame('updated-student@example.test', $student->email);
        $this->assertTrue(Hash::check('updated123', $student->password));
    }

    public function test_teacher_cannot_create_or_update_student_accounts(): void
    {
        $student = User::create([
            'name' => 'Student',
            'email' => 'student@example.test',
            'student_code' => 'SV001',
            'password' => Hash::make('secret123'),
            'role' => 'student',
            'is_active' => true,
        ]);
        $teacher = (object) [
            'id' => 1,
            'name' => 'Teacher',
            'role' => 'teacher',
        ];

        $this->withSession(['admin' => $teacher])
            ->post('/admin/users', [
                'student_code' => 'SV002',
                'name' => 'Unauthorized',
                'email' => 'unauthorized@example.test',
                'password' => 'secret123',
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->withSession(['admin' => $teacher])
            ->put("/admin/users/{$student->id}", [
                'student_code' => 'SV003',
                'name' => 'Changed by teacher',
                'email' => 'changed@example.test',
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseMissing('users', ['student_code' => 'SV002']);
        $this->assertDatabaseHas('users', [
            'id' => $student->id,
            'student_code' => 'SV001',
            'name' => 'Student',
            'email' => 'student@example.test',
        ]);
    }

    public function test_teacher_cannot_delete_student_accounts(): void
    {
        $student = User::create([
            'name' => 'Student',
            'email' => 'student@example.test',
            'student_code' => 'SV001',
            'password' => Hash::make('secret123'),
            'role' => 'student',
            'is_active' => true,
        ]);
        $teacher = (object) [
            'id' => 1,
            'name' => 'Teacher',
            'role' => 'teacher',
        ];

        $this->withSession(['admin' => $teacher])
            ->post("/admin/users/{$student->id}", ['_method' => 'DELETE'])
            ->assertRedirect();

        $this->assertDatabaseHas('users', ['id' => $student->id]);
    }

    public function test_admin_can_delete_teacher_account_without_deleting_attendance_history(): void
    {
        $teacherId = DB::table('giangvien')->insertGetId([
            'name' => 'Teacher',
            'username' => 'teacher1',
            'email' => 'teacher@example.test',
            'password' => Hash::make('secret123'),
            'role' => 'teacher',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $attendanceId = DB::table('attendance_sessions')->insertGetId([
            'title' => 'Class attendance',
            'qr_token' => 'test-token',
            'expiry_time' => now()->addHour(),
            'created_by' => $teacherId,
            'created_by_role' => 'teacher',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $admin = (object) [
            'id' => 1,
            'name' => 'Admin',
            'role' => 'admin',
        ];

        $this->withSession(['admin' => $admin])
            ->post("/admin/teachers/{$teacherId}", ['_method' => 'DELETE'])
            ->assertRedirect();

        $this->assertDatabaseMissing('giangvien', ['id' => $teacherId]);
        $this->assertDatabaseHas('attendance_sessions', [
            'id' => $attendanceId,
            'created_by' => $teacherId,
            'created_by_role' => 'teacher',
        ]);
    }

    public function test_teacher_cannot_delete_teacher_accounts(): void
    {
        $teacherId = DB::table('giangvien')->insertGetId([
            'name' => 'Teacher',
            'username' => 'teacher1',
            'email' => 'teacher@example.test',
            'password' => Hash::make('secret123'),
            'role' => 'teacher',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $teacher = (object) [
            'id' => 1,
            'name' => 'Teacher',
            'role' => 'teacher',
        ];

        $this->withSession(['admin' => $teacher])
            ->post("/admin/teachers/{$teacherId}", ['_method' => 'DELETE'])
            ->assertRedirect();

        $this->assertDatabaseHas('giangvien', ['id' => $teacherId]);
    }

    public function test_admin_can_create_teacher_account_with_teacher_role_and_hashed_password(): void
    {
        $admin = (object) [
            'id' => 1,
            'name' => 'Admin',
            'role' => 'admin',
        ];

        $this->withSession(['admin' => $admin])
            ->post('/admin/teachers', [
                'name' => 'Teacher',
                'username' => 'teacher1',
                'email' => 'teacher@example.test',
                'department' => 'CNTT',
                'password' => 'secret123',
                'role' => 'admin',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('giangvien', [
            'name' => 'Teacher',
            'username' => 'teacher1',
            'email' => 'teacher@example.test',
            'department' => 'CNTT',
            'role' => 'teacher',
        ]);
        $this->assertTrue(Hash::check(
            'secret123',
            DB::table('giangvien')->where('username', 'teacher1')->value('password')
        ));
    }

    public function test_admin_can_update_teacher_details_and_password(): void
    {
        $teacherId = DB::table('giangvien')->insertGetId([
            'name' => 'Old Name',
            'username' => 'teacher1',
            'email' => 'teacher@example.test',
            'password' => Hash::make('oldpass1'),
            'role' => 'teacher',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $admin = (object) [
            'id' => 1,
            'name' => 'Admin',
            'role' => 'admin',
        ];

        $this->withSession(['admin' => $admin])
            ->put("/admin/teachers/{$teacherId}", [
                'name' => 'Updated Name',
                'username' => 'teacher1',
                'email' => 'teacher@example.test',
                'department' => 'Khoa CNTT',
                'password' => 'newpass1',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('giangvien', [
            'id' => $teacherId,
            'name' => 'Updated Name',
            'username' => 'teacher1',
            'email' => 'teacher@example.test',
            'department' => 'Khoa CNTT',
            'role' => 'teacher',
        ]);
        $this->assertTrue(Hash::check(
            'newpass1',
            DB::table('giangvien')->where('id', $teacherId)->value('password')
        ));
    }

    public function test_teacher_cannot_create_or_update_teacher_accounts(): void
    {
        $teacherId = DB::table('giangvien')->insertGetId([
            'name' => 'Teacher',
            'username' => 'teacher1',
            'email' => 'teacher@example.test',
            'password' => Hash::make('secret123'),
            'role' => 'teacher',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $teacher = (object) [
            'id' => $teacherId,
            'name' => 'Teacher',
            'role' => 'teacher',
        ];

        $this->withSession(['admin' => $teacher])
            ->post('/admin/teachers', [
                'name' => 'Unauthorized',
                'username' => 'unauthorized',
                'email' => 'unauthorized@example.test',
                'password' => 'secret123',
            ])
            ->assertRedirect();

        $this->withSession(['admin' => $teacher])
            ->put("/admin/teachers/{$teacherId}", [
                'name' => 'Changed by teacher',
                'username' => 'teacher1',
                'email' => 'teacher@example.test',
            ])
            ->assertRedirect();

        $this->assertDatabaseMissing('giangvien', ['username' => 'unauthorized']);
        $this->assertDatabaseHas('giangvien', [
            'id' => $teacherId,
            'name' => 'Teacher',
        ]);
    }

    public function test_account_management_page_only_shows_teacher_controls_to_admin(): void
    {
        $admin = (object) [
            'id' => 1,
            'name' => 'Admin',
            'role' => 'admin',
        ];
        $teacher = (object) [
            'id' => 1,
            'name' => 'Teacher',
            'role' => 'teacher',
        ];

        $this->withSession(['admin' => $admin])
            ->get('/admin/users')
            ->assertOk()
            ->assertSee('Quản Lý Tài Khoản')
            ->assertSee('Thêm Giảng viên')
            ->assertSee('>Thao tác</th>', false)
            ->assertSee('openEditModal', false)
            ->assertSee('confirmDelete', false)
            ->assertSee('name="_token"', false);

        $this->withSession(['admin' => $teacher])
            ->get('/admin/users')
            ->assertOk()
            ->assertSee('Quản Lý Sinh Viên')
            ->assertDontSee('Quản Lý Tài Khoản')
            ->assertDontSee('Thêm Giảng viên')
            ->assertDontSee('Quản lý Giảng viên')
            ->assertDontSee('Thêm Sinh viên')
            ->assertDontSee('>Thao tác</th>', false)
            ->assertDontSee('openEditModal', false)
            ->assertDontSee('confirmDelete', false)
            ->assertDontSee('id="addModal"', false)
            ->assertDontSee('id="editModal"', false);
    }
}
