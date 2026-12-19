<?php

namespace App\Http\Controllers;

use App\Models\Option;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\ExamAttempt;
use App\Models\AttemptAnswer;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExamController extends Controller
{
    public function dashboard()
    {
        $quizzes = Quiz::where('is_published', true)
            ->withCount('questions')
            ->orderByDesc('id')
            ->get();
        return view('student.dashboard', compact('quizzes'));
    }

    public function startExam(Request $request, $id)
    {
        $quiz = Quiz::where('is_published', true)->findOrFail($id);
        $user = Auth::user();

        $maxAttempts = 3;
        $attemptCount = ExamAttempt::where('user_id', $user->id)
            ->where('quiz_id', $id)
            ->where('status', 'completed')
            ->count();

        if ($attemptCount >= $maxAttempts) {
            return back()->with('error', 'Bạn đã vượt quá số lần thi cho phép!');
        }

        $totalQuestions = $quiz->questions()->count();
        $numQuestions = min(10, $totalQuestions);

        $questions = Question::where('quiz_id', $id)
            ->inRandomOrder()
            ->take($numQuestions)
            ->with(['options' => function($query) {
                $query->inRandomOrder(); 
            }])
            ->get();

        if ($questions->isEmpty()) {
            return back()->with('error', 'Đề thi này chưa có câu hỏi!');
        }

        $attempt = DB::transaction(function () use ($questions, $user, $id, $request) {
            $attempt = ExamAttempt::create([
                'user_id' => $user->id,
                'quiz_id' => $id,
                'status' => 'doing',
                'start_time' => now(),
                'score' => 0,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'cheat_warnings' => 0,
            ]);

            DB::table('attempt_questions')->insert(
                $questions->map(fn (Question $question) => [
                    'attempt_id' => $attempt->id,
                    'question_id' => $question->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ])->all()
            );

            return $attempt;
        });

        return view('student.exam', compact('quiz', 'questions', 'attempt'));
    }

    public function submitExam(Request $request)
    {
        $validated = $request->validate([
            'attempt_id' => ['required', 'integer', 'exists:exam_attempts,id'],
            'answers' => ['nullable', 'array'],
            'answers.*' => ['nullable', 'integer'],
        ]);

        [$score, $correctCount, $totalQuestions] = DB::transaction(function () use ($validated) {
            $attempt = ExamAttempt::where('id', $validated['attempt_id'])
                ->where('user_id', Auth::id())
                ->lockForUpdate()
                ->firstOrFail();

            if ($attempt->status !== 'doing') {
                throw ValidationException::withMessages([
                    'attempt_id' => 'Bài thi này đã được nộp.',
                ]);
            }

            $questionIds = DB::table('attempt_questions')
                ->where('attempt_id', $attempt->id)
                ->pluck('question_id')
                ->map(fn ($id) => (int) $id)
                ->all();
            $userAnswers = $validated['answers'] ?? [];

            if (array_diff(array_map('intval', array_keys($userAnswers)), $questionIds)) {
                throw ValidationException::withMessages([
                    'answers' => 'Bài làm chứa câu hỏi không thuộc đề thi này.',
                ]);
            }

            $questions = Question::whereIn('id', $questionIds)->with('options')->get();
            if ($questions->isEmpty()) {
                throw ValidationException::withMessages([
                    'attempt_id' => 'Không tìm thấy câu hỏi của bài thi.',
                ]);
            }

            $totalMarks = 0.0;
            $earnedMarks = 0.0;
            $correctCount = 0;

            foreach ($questions as $question) {
                $selectedOptionId = $userAnswers[$question->id] ?? null;
                $selectedOption = null;

                if ($selectedOptionId !== null) {
                    $selectedOption = $question->options->firstWhere('id', (int) $selectedOptionId);
                    if (!$selectedOption) {
                        throw ValidationException::withMessages([
                            'answers' => 'Đáp án đã chọn không hợp lệ.',
                        ]);
                    }
                }

                $isCorrect = $selectedOption !== null && $selectedOption->is_correct;
                $marks = (float) ($question->marks ?? 1);
                $questionEarnedMarks = $isCorrect ? $marks : 0;
                $totalMarks += $marks;
                $earnedMarks += $questionEarnedMarks;
                $correctCount += $isCorrect ? 1 : 0;

                AttemptAnswer::create([
                    'attempt_id' => $attempt->id,
                    'question_id' => $question->id,
                    'option_id' => $selectedOptionId,
                    'is_correct' => $isCorrect,
                    'earned_marks' => $questionEarnedMarks,
                ]);
            }

            $score = $totalMarks > 0 ? ($earnedMarks / $totalMarks) * 10 : 0;
            $attempt->update([
                'end_time' => now(),
                'status' => 'completed',
                'score' => round($score, 2),
            ]);

            DB::table('results')->insert([
                'user_id' => $attempt->user_id,
                'quiz_id' => $attempt->quiz_id,
                'attempt_id' => $attempt->id,
                'score' => round($score, 2),
                'is_passed' => $score >= ($attempt->quiz->pass_score ?? 5.0),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return [$score, $correctCount, $questions->count()];
        });

        return redirect('/history')->with('success', 
            'Nộp bài thành công! Điểm của bạn là: ' . round($score, 2) . '/10 (' . $correctCount . '/' . $totalQuestions . ' câu đúng)'
        );
    }

    public function history()
    {
        $user = Auth::user();
        
        $attempts = ExamAttempt::where('user_id', $user->id)
            ->with('quiz')
            ->where('status', 'completed')
            ->orderBy('end_time', 'desc')
            ->paginate(15);

        return view('student.history', compact('attempts'));
    }

    /**
     * SỬA Ở ĐÂY: DÙNG CHUNG CHO CẢ ADMIN VÀ STUDENT
     */
    public function examDetail($attemptId)
    {
        $isAdmin = session()->has('admin');
        $user = Auth::user() ?? session('user');

        if (!$isAdmin && !$user) {
            return redirect('/login')->with('error', 'Vui lòng đăng nhập để xem chi tiết.');
        }

        $query = ExamAttempt::where('id', $attemptId)
            ->with(['quiz', 'attemptAnswers.question.options', 'attemptAnswers.option']);

        // Nếu là sinh viên thì chỉ được xem bài của mình
        if (!$isAdmin) {
            $query->where('user_id', $user->id);
        }

        $attempt = $query->firstOrFail();

        return view('student.exam-detail', compact('attempt'));
    }

}