<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hệ Thống Thi Trắc Nghiệm</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    @if(session('success'))
        <div class="alert alert-success position-fixed top-0 start-50 translate-middle-x mt-3" style="z-index:1000">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger position-fixed top-0 start-50 translate-middle-x mt-3" style="z-index:1000">{{ session('error') }}</div>
    @endif
    @yield('content')
</body>
</html>