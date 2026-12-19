@extends('layout')
@section('content')
<main class="auth-shell">
    <section class="auth-brand">
        <a class="auth-logo" href="{{ route('login') }}">
            <span class="auth-logo-mark"><i class="fas fa-graduation-cap"></i></span>
            ST<span class="brand-vip">VIP</span>
        </a>
        <div class="auth-content">
            <h1>Học tập thông minh, thi cử chủ động.</h1>
            <p>Nền tảng quản lý bài thi và điểm danh dành cho sinh viên, giảng viên và quản trị viên.</p>
        </div>
    </section>
    <section class="auth-panel">
        <div class="auth-card">
            <h2>Chào mừng trở lại</h2>
            <p class="subtitle">Đăng nhập để tiếp tục vào hệ thống.</p>
            @if ($errors->any())
                <div class="alert alert-danger" role="alert">
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif
            <form method="POST" action="{{ route('login') }}">
                @csrf
                <div class="mb-3">
                    <label for="email" class="form-label">Email, tên đăng nhập hoặc mã sinh viên</label>
                    <input id="email" name="email" class="form-control" value="{{ old('email') }}" autocomplete="username" required autofocus>
                </div>
                <div class="mb-4">
                    <label for="password" class="form-label">Mật khẩu</label>
                    <input id="password" name="password" type="password" class="form-control" autocomplete="current-password" required>
                </div>
                <button class="btn btn-primary" type="submit">Đăng nhập</button>
            </form>
            <p class="text-center mt-4 mb-0" style="color:#64748b">
                Chưa có tài khoản?
                <a class="auth-link" href="{{ route('register') }}">Đăng ký ngay</a>
            </p>
        </div>
    </section>
</main>
@endsection