<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\ExamController;

// PUBLIC ROUTES 
Route::get('/', function () {
    return redirect('/login');
})->name('home');

Route::get('/login', [AuthController::class, 'loginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::get('/register', [AuthController::class, 'registerForm'])->name('register');
Route::post('/register', [AuthController::class, 'register']);
Route::get('/logout', [AuthController::class, 'logout'])->name('logout');

// STUDENT ROUTES 
Route::middleware('student')->group(function () {
    Route::get('/dashboard', [ExamController::class, 'dashboard'])->name('dashboard');

    // Bài thi
    Route::get('/exam/{id}', [ExamController::class, 'startExam'])->name('exam.start');
    Route::post('/exam/submit', [ExamController::class, 'submitExam'])->name('exam.submit');
    Route::get('/history', [ExamController::class, 'history'])->name('exam.history');

    // Điểm danh QR
    Route::get('/attendance/scan/{token?}', [AttendanceController::class, 'showScanner'])->name('attendance.scan');
    Route::post('/attendance/submit', [AttendanceController::class, 'submitAttendance'])->name('attendance.submit');
    Route::get('/attendance/history', [AttendanceController::class, 'history'])->name('attendance.history');
});


// ADMIN & TEACHER ROUTES 
Route::prefix('admin')
    ->name('admin.')
    ->middleware('admin')
    ->group(function () {
        // Quản lý sinh viên
        Route::get('/users', [AdminController::class, 'users'])->name('users');
        Route::post('/users', [AdminController::class, 'storeUser'])->name('users.store');
        Route::put('/users/{id}', [AdminController::class, 'updateUser'])->name('users.update');
        Route::delete('/users/{id}', [AdminController::class, 'deleteUser'])->name('users.delete');
        Route::post('/teachers', [AdminController::class, 'storeTeacher'])->name('teachers.store');
        Route::put('/teachers/{id}', [AdminController::class, 'updateTeacher'])->name('teachers.update');
        Route::delete('/teachers/{id}', [AdminController::class, 'deleteTeacher'])->name('teachers.delete');

        // Quản lý đề thi
        Route::get('/quizzes', [AdminController::class, 'quizzes'])->name('quizzes');
        Route::post('/quizzes', [AdminController::class, 'storeQuiz'])->name('quizzes.store');
        Route::put('/quizzes/{id}', [AdminController::class, 'updateQuiz'])->name('quizzes.update');
        Route::delete('/quizzes/{id}', [AdminController::class, 'destroyQuiz'])->name('quizzes.destroy');
        
        // Quản lý câu hỏi
        Route::get('/get-questions-by-subject/{subjectId}', [AdminController::class, 'getQuestionsBySubject'])->name('questions.by-subject');
        Route::get('/quiz/{id}', [AdminController::class, 'questions'])->name('quiz.questions');
        Route::post('/quiz/{id}/questions', [AdminController::class, 'storeQuestion'])->name('questions.store');
        Route::delete('/questions/{id}', [AdminController::class, 'deleteQuestion'])->name('questions.delete');

        // Điểm danh
        Route::get('/attendance', [AdminController::class, 'attendance'])->name('attendance');
        Route::post('/attendance/generate', [AttendanceController::class, 'generateQr'])->name('attendance.generate');
        Route::get('/attendance/{id}', [AdminController::class, 'attendanceDetail'])->name('attendance.detail');

    });


// CHUNG (ADMIN + STUDENT) 
// Đưa route xem chi tiết ra đây để Admin bấm vào không bị văng ra Login
Route::get('/exam/{attemptId}/detail', [ExamController::class, 'examDetail'])->name('exam.detail');