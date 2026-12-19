<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Session;

class AuthController extends Controller
{
    public function loginForm()
    {
        if (Auth::check()) {
            if (Auth::user()->role === 'student') {
                return redirect()->route('dashboard');
            }

            Auth::logout();
        }

        if (Session::has('admin')) {
            return redirect()->route('admin.quizzes');
        }

        return view('auth.login');
    }

    public function login(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $identifier = trim($validated['email']);
        $password = $validated['password'];

        $admin = DB::table('admins')->where('username', $identifier)->first();
        if ($admin && $this->passwordMatches($password, $admin->password)) {
            $this->rehashLegacyPassword('admins', $admin->id, $admin->password, $password);
            Session::put('admin', $admin);
            Session::regenerate();

            return redirect()->route('admin.quizzes')
                ->with('success', 'Đăng nhập thành công!');
        }

        $teacher = DB::table('giangvien')
            ->where('username', $identifier)
            ->orWhere('email', $identifier)
            ->first();

        if ($teacher && $this->passwordMatches($password, $teacher->password)) {
            $this->rehashLegacyPassword('giangvien', $teacher->id, $teacher->password, $password);
            Session::put('admin', $teacher);
            Session::regenerate();

            return redirect()->route('admin.quizzes')
                ->with('success', 'Đăng nhập Giảng viên thành công!');
        }

        $user = User::where('email', $identifier)
            ->orWhere('student_code', $identifier)
            ->first();

        if ($user && $user->is_active && $this->passwordMatches($password, $user->password)) {
            if ($this->isLegacyPassword($user->password)) {
                $user->password = Hash::make($password);
                $user->save();
            }

            Auth::login($user);
            Session::put('user', $user);
            Session::regenerate();

            return redirect()->route('dashboard')
                ->with('success', 'Đăng nhập thành công!');
        }

        return back()
            ->with('error', 'Tên đăng nhập, email, mã sinh viên hoặc mật khẩu không đúng!')
            ->withInput($request->only('email'));
    }

    public function registerForm()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:100', 'unique:users,email', 'unique:giangvien,email'],
            'student_code' => ['required', 'string', 'max:20', 'unique:users,student_code'],
            'class' => ['nullable', 'string', 'max:20'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);
        $password = Hash::make($validated['password']);

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'student_code' => $validated['student_code'],
            'class' => $validated['class'] ?? null,
            'password' => $password,
            'role' => 'student',
            'is_active' => true,
        ]);

        return redirect()->route('login')->with('success', 'Đăng ký thành công! Hãy đăng nhập.');
    }

    public function logout()
    {
        Auth::logout();
        Session::invalidate();
        Session::regenerateToken();

        return redirect()->route('login')->with('success', 'Đã đăng xuất!');
    }

    private function passwordMatches(string $plainText, string $storedPassword): bool
    {
        if (preg_match('/^[a-f0-9]{32}$/i', $storedPassword)) {
            return hash_equals(strtolower($storedPassword), md5($plainText));
        }

        if (str_starts_with($storedPassword, '$2y$') || str_starts_with($storedPassword, '$argon2')) {
            return Hash::check($plainText, $storedPassword);
        }

        return hash_equals($storedPassword, $plainText);
    }

    private function isLegacyPassword(string $storedPassword): bool
    {
        return (bool) preg_match('/^[a-f0-9]{32}$/i', $storedPassword)
            || (!str_starts_with($storedPassword, '$2y$')
                && !str_starts_with($storedPassword, '$argon2'));
    }

    private function rehashLegacyPassword(string $table, int $id, string $storedPassword, string $password): void
    {
        if ($this->isLegacyPassword($storedPassword)) {
            DB::table($table)->where('id', $id)->update([
                'password' => Hash::make($password),
                'updated_at' => now(),
            ]);
        }
    }
}
