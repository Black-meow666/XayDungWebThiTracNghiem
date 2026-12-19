@extends('layout')
@section('content')
<main class="auth-shell">
    <section class="auth-brand">
        <a class="auth-logo" href="{{ route('login') }}">
            <span class="auth-logo-mark"><i class="fas fa-graduation-cap"></i></span>
            ST<span class="brand-vip">VIP</span>
        </a>
        <div class="auth-content">
            <h1>Tạo tài khoản và bắt đầu học ngay.</h1>
            <p>Quản lý lịch thi, theo dõi kết quả và tham gia điểm danh nhanh chóng chỉ trong một tài khoản.</p>
        </div>
    </section>
    <section class="auth-panel">
        <div class="auth-card">
            <h2>Đăng ký sinh viên</h2>
            <p class="subtitle">Điền đầy đủ thông tin để tạo tài khoản.</p>
            @if ($errors->any())
                <div class="alert alert-danger">
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif
            <form method="POST" action="{{ route('register') }}">
                @csrf
                <div class="mb-3">
                    <label>Họ tên</label>
                    <input name="name" class="form-control" placeholder="Nguyễn Văn An" required value="{{ old('name') }}">
                </div>
                <div class="mb-3">
                    <label>Email</label>
                    <input name="email" type="email" class="form-control" placeholder="sv@gmail.com" required value="{{ old('email') }}">
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-sm-6">
                        <label>Mã sinh viên</label>
                        <input name="student_code" class="form-control" placeholder="DH52201373" required value="{{ old('student_code') }}">
                    </div>
                    <div class="col-sm-6">
                        <label>Lớp</label>
                        <input name="class" class="form-control" placeholder="D22_TH01" required value="{{ old('class') }}">
                    </div>
                </div>
                <div class="row g-3 mb-4">
                    <div class="col-sm-6">
                        <label>Mật khẩu</label>
                        <input name="password" type="password" class="form-control" autocomplete="new-password" required>
                    </div>
                    <div class="col-sm-6">
                        <label>Nhập lại mật khẩu</label>
                        <input name="password_confirmation" type="password" class="form-control" autocomplete="new-password" required>
                    </div>
                </div>
                <button class="btn btn-primary" type="submit">Tạo tài khoản</button>
            </form>
            <p class="text-center mt-4 mb-0" style="color:#64748b">
                Đã có tài khoản?
                <a class="auth-link" href="{{ route('login') }}">Đăng nhập</a>
            </p>
        </div>
    </section>
</main>
@endsection