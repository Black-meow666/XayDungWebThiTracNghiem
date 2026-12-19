<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Quiz;
use App\Models\Question;
use App\Models\Option;
use App\Models\Subject;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class AdminController extends Controller implements HasMiddleware {

    public static function middleware(): array {
        return [
            function ($request, $next) {
                if (!session()->has('admin')) {
                    return redirect('/login')->with('error', 'Vui lòng đăng nhập quyền Admin hoặc Giảng viên.');
                }
                return $next($request);
            },
        ];
    }

    // QUẢN LÝ SINH VIÊN
  
   public function users() {
        $admin = session('admin');
        if (!in_array($admin->role ?? '', ['admin', 'teacher'])) {
            return back()->with('error', 'Bạn không có quyền xem danh sách sinh viên.');
        }
        
        
        $users = User::orderBy('id', 'desc')->paginate(10);
        $teachers = $admin->role === 'admin'
            ? DB::table('giangvien')
                ->select('id', 'name', 'username', 'email', 'department')
                ->orderByDesc('id')
                ->get()
            : collect();

        return view('admin.users', compact('users', 'teachers'));
    }
    public function storeUser(Request $r) {
        if (session('admin')->role !== 'admin') {
            return back()->with('error', 'Chỉ Admin mới được thêm sinh viên.');
        }

        $r->validate([
            'student_code' => 'required|string|max:50|unique:users,student_code',
            'name'         => 'required|string|max:255',
            'email'        => 'required|email|unique:users,email',
            'password'     => 'required|min:6'
        ]);

        User::create([
            'student_code' => $r->student_code,
            'name'         => $r->name,
            'email'        => $r->email,
            'password'     => \Illuminate\Support\Facades\Hash::make($r->password),
            'role'         => 'student',
            'survey_done'  => 0
        ]);

        return back()->with('success', 'Đã thêm sinh viên mới thành công!');
    }

    public function updateUser(Request $r, $id) {
        if (session('admin')->role !== 'admin') {
            return back()->with('error', 'Chỉ Admin mới được sửa thông tin sinh viên.');
        }

        $user = User::findOrFail($id);
        $r->validate([
            'student_code' => 'required|string|max:20|unique:users,student_code,'.$id,
            'name'         => 'required|string|max:100',
            'email'        => 'required|email|max:100|unique:users,email,'.$id,
        ]);

        $user->student_code = $r->student_code;
        $user->name         = $r->name;
        $user->email        = $r->email;

        $user->save();
        return back()->with('success', 'Cập nhật thông tin sinh viên thành công!');
    }

    public function deleteUser($id) {
        if (session('admin')->role !== 'admin') {
            return back()->with('error', 'Chỉ Admin mới được xóa.');
        }
        User::destroy($id);
        return back()->with('success', 'Xóa người dùng thành công.');
    }

    public function deleteTeacher($id) {
        if (session('admin')->role !== 'admin') {
            return back()->with('error', 'Chỉ Admin mới được xóa tài khoản giảng viên.');
        }

        $deleted = DB::table('giangvien')->where('id', $id)->delete();
        if (!$deleted) {
            abort(404);
        }

        return back()->with('success', 'Đã xóa tài khoản giảng viên. Lịch sử điểm danh được giữ lại.');
    }

    public function storeTeacher(Request $request) {
        if (session('admin')->role !== 'admin') {
            return back()->with('error', 'Chỉ Admin mới được thêm tài khoản giảng viên.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'username' => ['required', 'string', 'max:50', Rule::unique('giangvien', 'username')],
            'email' => ['required', 'email', 'max:100', Rule::unique('giangvien', 'email')],
            'department' => 'nullable|string|max:100',
            'password' => 'required|string|min:6',
        ]);

        DB::table('giangvien')->insert([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'],
            'department' => $validated['department'] ?? null,
            'password' => \Illuminate\Support\Facades\Hash::make($validated['password']),
            'role' => 'teacher',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Đã thêm tài khoản giảng viên.');
    }

    public function updateTeacher(Request $request, $id) {
        if (session('admin')->role !== 'admin') {
            return back()->with('error', 'Chỉ Admin mới được sửa tài khoản giảng viên.');
        }

        $teacher = DB::table('giangvien')->where('id', $id)->first();
        if (!$teacher) {
            abort(404);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'username' => ['required', 'string', 'max:50', Rule::unique('giangvien', 'username')->ignore($teacher->id)],
            'email' => ['required', 'email', 'max:100', Rule::unique('giangvien', 'email')->ignore($teacher->id)],
            'department' => 'nullable|string|max:100',
        ]);

        $changes = [
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'],
            'department' => $validated['department'] ?? null,
            'updated_at' => now(),
        ];

        DB::table('giangvien')->where('id', $teacher->id)->update($changes);

        return back()->with('success', 'Đã cập nhật tài khoản giảng viên.');
    }
 
    // QUẢN LÝ ĐỀ THI

    public function quizzes() {
        $quizzes = Quiz::withCount(['questions', 'examAttempts'])
            ->orderBy('id', 'desc')
            ->get();
        
        // Load subjects with question count
        $subjects = \App\Models\Subject::withCount('questions')->get();
        
        return view('admin.quizzes', compact('quizzes', 'subjects'));
    }

    public function getQuestionsBySubject($subjectId) {
        $questions = \App\Models\Question::where('subject_id', $subjectId)
            ->select('id', 'question', 'difficulty', 'marks')
            ->get();
        
        return response()->json(['questions' => $questions]);
    }

    public function storeQuiz(Request $r) {
        $r->validate([
            'title'    => 'required|string|max:255',
            'duration' => 'required|integer|min:1',
            'pass_score' => 'nullable|numeric|min:0|max:10',
            'description' => 'nullable|string',
            'question_ids' => 'nullable|json'
        ]);

        $quiz = Quiz::create([
            'title'    => $r->title,
            'duration' => $r->duration,
            'pass_score' => $r->pass_score ?? 5.0,
            'description' => $r->description ?? '',
            'is_published' => 1
        ]);

        // Handle bulk question addition if question_ids are provided
        if ($r->question_ids) {
            try {
                $questionIds = json_decode($r->question_ids, true);
                if (is_array($questionIds) && count($questionIds) > 0) {
                    // Get selected questions from question bank and attach to quiz
                    $bankQuestions = \App\Models\Question::whereIn('id', $questionIds)->get();
                    foreach ($bankQuestions as $bankQuestion) {
                        // Create a new question linked to this quiz
                        $newQuestion = $quiz->questions()->create([
                            'subject_id' => $bankQuestion->subject_id,
                            'question' => $bankQuestion->question,
                            'type' => $bankQuestion->type,
                            'difficulty' => $bankQuestion->difficulty,
                            'marks' => $bankQuestion->marks,
                        ]);
                        
                        // Copy options from bank question
                        foreach ($bankQuestion->options as $option) {
                            $newQuestion->options()->create([
                                'option_text' => $option->option_text,
                                'is_correct'  => $option->is_correct,
                                'order' => $option->order
                            ]);
                        }
                    }
                }
            } catch (\Exception $e) {
                // Log error but don't fail quiz creation
                Log::error('Error adding questions to quiz: ' . $e->getMessage());
            }
        }

        return back()->with('success', 'Tạo đề thi mới thành công!');
    }

    public function updateQuiz(Request $r, $id) {
        $quiz = Quiz::findOrFail($id);
        $r->validate([
            'title'    => 'required|string|max:255',
            'duration' => 'required|integer|min:1',
            'pass_score' => 'nullable|numeric|min:0|max:10',
            'description' => 'nullable|string'
        ]);
        
        $quiz->update([
            'title'    => $r->title,
            'duration' => $r->duration,
            'pass_score' => $r->pass_score ?? $quiz->pass_score,
            'description' => $r->description ?? $quiz->description,
        ]);

        return back()->with('success', 'Cập nhật đề thi thành công!');
    }

    public function destroyQuiz($id) {
        $quiz = Quiz::findOrFail($id);
        $quiz->delete();

        return back()->with('success', 'Đã xóa đề thi thành công!');
    }

    public function questions($id) {
        $quiz = Quiz::with('questions.options')->findOrFail($id);
        return view('admin.question', compact('quiz'));
    }

    public function storeQuestion(Request $r, $id) {
        $r->validate([
            'question'   => 'required|string',
            'options'    => 'required|array|min:2',
            'options.*'  => 'required|string',
            'correct'    => 'required|integer',
            'difficulty' => 'nullable|in:easy,medium,hard',
            'marks'      => 'nullable|numeric|min:0.5|max:10'
        ]);

        $q = Question::create([
            'quiz_id'  => $id,
            'question' => $r->question,
            'difficulty' => $r->difficulty ?? 'medium',
            'marks' => $r->marks ?? 1.0,
        ]);

        foreach ($r->options as $key => $text) {
            Option::create([
                'question_id' => $q->id,
                'option_text' => $text,
                'is_correct'  => ($key == $r->correct),
                'order' => $key + 1
            ]);
        }

        return back()->with('success', 'Thêm câu hỏi thành công!');
    }

    /**
     * Xóa câu hỏi
     */
    public function deleteQuestion($id) {
        $question = Question::findOrFail($id);

        $isUsedInAttempt = DB::table('attempt_questions')->where('question_id', $id)->exists()
            || DB::table('attempt_answers')->where('question_id', $id)->exists();

        if ($isUsedInAttempt) {
            return back()->with('error', 'Không thể xóa câu hỏi đã được dùng trong bài thi.');
        }

        DB::transaction(function () use ($question, $id) {
            Option::where('question_id', $id)->delete();
            $question->delete();
        });

        return back()->with('success', 'Đã xóa câu hỏi thành công!');
    }


    // ĐIỂM DANH
 
 public function attendance()
    {
        $admin = session('admin');
        $query = DB::table('attendance_sessions')
            ->select('attendance_sessions.*')
            ->selectRaw('(SELECT COUNT(*) FROM attendance_records WHERE attendance_records.session_id = attendance_sessions.id) as records_count');

        if ($admin->role === 'teacher') {
            $query->where('created_by', $admin->id)
                ->where('created_by_role', 'teacher');
        }

        $sessions = $query->orderBy('created_at', 'desc')->get();
        return view('admin.attendance', compact('sessions'));
    }
public function attendanceDetail($id)
    {
        $admin = session('admin');
        $session = DB::table('attendance_sessions')->where('id', $id)->first();
        
        if (!$session) return back()->with('error', 'Không tìm thấy phiên điểm danh');

        if ($admin->role === 'teacher'
            && ((int) $session->created_by !== (int) $admin->id || $session->created_by_role !== 'teacher')) {
            return back()->with('error', 'Bạn không có quyền xem chi tiết phiên điểm danh này!');
        }

        $records = DB::table('attendance_records')
            ->join('users', 'attendance_records.user_id', '=', 'users.id')
            ->where('attendance_records.session_id', $id)
            ->select('attendance_records.*', 'users.name', 'users.student_code', 'users.email')
            ->orderBy('attendance_records.scan_time', 'asc')
            ->get();

        return view('admin.attendance-detail', compact('session', 'records'));
    }

}