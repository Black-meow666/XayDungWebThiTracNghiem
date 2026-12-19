<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ExamWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_exam_submission_is_graded_only_against_questions_assigned_to_the_attempt(): void
    {
        $student = User::create([
            'name' => 'Student',
            'email' => 'student@example.test',
            'student_code' => 'SV001',
            'password' => bcrypt('secret123'),
            'role' => 'student',
            'is_active' => true,
        ]);
        $quizId = DB::table('quiz')->insertGetId([
            'title' => 'Practice',
            'duration' => 30,
            'pass_score' => 5,
            'is_published' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        for ($index = 1; $index <= 11; $index++) {
            $questionId = DB::table('questions')->insertGetId([
                'quiz_id' => $quizId,
                'question' => "Question {$index}",
                'type' => 'single',
                'difficulty' => 'easy',
                'marks' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('options')->insert([
                [
                    'question_id' => $questionId,
                    'option_text' => 'Correct',
                    'is_correct' => true,
                    'order' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'question_id' => $questionId,
                    'option_text' => 'Incorrect',
                    'is_correct' => false,
                    'order' => 2,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            ]);
        }

        $exam = $this->actingAs($student)->get("/exam/{$quizId}");
        $exam->assertOk()
            ->assertDontSee('CẢNH BÁO!')
            ->assertDontSee('exam/log-cheat');
        $attempt = $exam->viewData('attempt');
        $questions = $exam->viewData('questions');
        $this->assertCount(10, $questions);
        $this->assertSame(10, DB::table('attempt_questions')->where('attempt_id', $attempt->id)->count());

        $answers = [];
        foreach ($questions as $question) {
            $answers[$question->id] = $question->options->firstWhere('is_correct', true)->id;
        }

        $this->post('/exam/submit', [
            'attempt_id' => $attempt->id,
            'answers' => $answers,
        ])->assertRedirect('/history');

        $this->assertSame(10.0, (float) DB::table('exam_attempts')->where('id', $attempt->id)->value('score'));
        $this->assertSame(10, DB::table('attempt_answers')->where('attempt_id', $attempt->id)->count());
        $this->get('/history')
            ->assertOk()
            ->assertSee('Practice')
            ->assertSee('10.00');
    }

    public function test_student_cannot_submit_another_students_attempt(): void
    {
        $student = User::create([
            'name' => 'Student',
            'email' => 'student@example.test',
            'student_code' => 'SV001',
            'password' => bcrypt('secret123'),
            'role' => 'student',
            'is_active' => true,
        ]);
        $otherStudent = User::create([
            'name' => 'Other Student',
            'email' => 'other@example.test',
            'student_code' => 'SV002',
            'password' => bcrypt('secret123'),
            'role' => 'student',
            'is_active' => true,
        ]);
        $quizId = DB::table('quiz')->insertGetId([
            'title' => 'Practice',
            'duration' => 30,
            'is_published' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $attemptId = DB::table('exam_attempts')->insertGetId([
            'user_id' => $otherStudent->id,
            'quiz_id' => $quizId,
            'status' => 'doing',
            'start_time' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($student)->post('/exam/submit', [
            'attempt_id' => $attemptId,
            'answers' => [],
        ])->assertNotFound();

        $this->assertSame('doing', DB::table('exam_attempts')->where('id', $attemptId)->value('status'));
    }

    public function test_student_can_attend_once_using_a_qr_token_and_open_its_link_directly(): void
    {
        $student = User::create([
            'name' => 'Student',
            'email' => 'student@example.test',
            'student_code' => 'SV001',
            'password' => bcrypt('secret123'),
            'role' => 'student',
            'is_active' => true,
        ]);
        $sessionId = DB::table('attendance_sessions')->insertGetId([
            'title' => 'Morning class',
            'qr_token' => 'test-qr-token',
            'expiry_time' => now()->addMinutes(10),
            'created_by' => 1,
            'created_by_role' => 'teacher',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($student)
            ->get('/attendance/scan/test-qr-token')
            ->assertOk()
            ->assertSee('test-qr-token');

        $this->postJson('/attendance/submit', ['qr_token' => 'test-qr-token'])
            ->assertOk()
            ->assertJson(['success' => true]);
        $this->postJson('/attendance/submit', ['qr_token' => 'test-qr-token'])
            ->assertOk()
            ->assertJson(['success' => false]);

        $this->assertDatabaseHas('attendance_records', [
            'session_id' => $sessionId,
            'user_id' => $student->id,
        ]);
        $this->get('/attendance/history')
            ->assertOk()
            ->assertSee('Morning class');
    }

    public function test_teacher_can_create_qr_and_only_sees_their_own_attendance_sessions(): void
    {
        DB::table('attendance_sessions')->insert([
            'title' => 'Administrator session',
            'qr_token' => 'admin-token',
            'expiry_time' => now()->addMinutes(10),
            'created_by' => 1,
            'created_by_role' => 'admin',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $teacherSession = (object) [
            'id' => 1,
            'name' => 'Teacher',
            'role' => 'teacher',
        ];

        $this->withSession(['admin' => $teacherSession])
            ->from('/admin/attendance')
            ->post('/admin/attendance/generate', [
                'title' => 'Teacher class',
                'duration' => 30,
            ])
            ->assertRedirect('/admin/attendance');

        $this->assertDatabaseHas('attendance_sessions', [
            'title' => 'Teacher class',
            'created_by' => 1,
            'created_by_role' => 'teacher',
        ]);
        $sessionId = DB::table('attendance_sessions')->where('title', 'Teacher class')->value('id');

        $this->withSession(['admin' => $teacherSession])
            ->get('/admin/attendance')
            ->assertOk()
            ->assertSee('Teacher class')
            ->assertDontSee('Administrator session');

        $this->withSession(['admin' => $teacherSession])
            ->get("/admin/attendance/{$sessionId}")
            ->assertOk()
            ->assertSee('Teacher class');
    }

    public function test_admin_can_create_and_remove_quiz_questions(): void
    {
        $admin = (object) [
            'id' => 1,
            'name' => 'Admin',
            'role' => 'admin',
        ];
        $quizId = DB::table('quiz')->insertGetId([
            'title' => 'Practice',
            'duration' => 30,
            'is_published' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->withSession(['admin' => $admin])->get('/admin/quizzes')->assertOk();
        $this->withSession(['admin' => $admin])->get("/admin/quiz/{$quizId}")->assertOk();

        $this->withSession(['admin' => $admin])
            ->post("/admin/quiz/{$quizId}/questions", [
                'question' => '2 + 2 = ?',
                'options' => ['3', '4', '5', '6'],
                'correct' => 1,
                'difficulty' => 'easy',
                'marks' => 1,
            ])
            ->assertRedirect();

        $questionId = DB::table('questions')->where('quiz_id', $quizId)->value('id');
        $this->assertNotNull($questionId);
        $this->assertSame(1, DB::table('options')
            ->where('question_id', $questionId)
            ->where('is_correct', true)
            ->count());

        $this->withSession(['admin' => $admin])
            ->delete("/admin/questions/{$questionId}")
            ->assertRedirect();

        $this->assertDatabaseMissing('questions', ['id' => $questionId]);
        $this->assertDatabaseMissing('options', ['question_id' => $questionId]);

        $this->withSession(['admin' => $admin])
            ->delete("/admin/quizzes/{$quizId}")
            ->assertRedirect();

        $this->assertNotNull(DB::table('quiz')->where('id', $quizId)->value('deleted_at'));
        $this->withSession(['admin' => $admin])
            ->get('/admin/quizzes')
            ->assertOk()
            ->assertDontSee('Practice');
    }

    public function test_student_dashboard_keeps_exam_and_attendance_links_without_metric_cards(): void
    {
        $student = User::create([
            'name' => 'Student',
            'email' => 'student@example.test',
            'student_code' => 'SV001',
            'password' => bcrypt('secret123'),
            'role' => 'student',
            'is_active' => true,
        ]);
        DB::table('quiz')->insert([
            'title' => 'Practice',
            'duration' => 30,
            'is_published' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($student)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Danh Sách Đề Thi Có Sẵn')
            ->assertSee('Điểm Danh')
            ->assertDontSee('Điểm TB')
            ->assertDontSee('Xếp Hạng');
    }
}
