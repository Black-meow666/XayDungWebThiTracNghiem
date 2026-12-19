@extends('layouts.admin')

@section('content')
<div class="container mx-auto">
    @if ($errors->any())
        <div class="bg-red-50 border-l-4 border-red-500 p-4 mb-6 rounded-r-lg shadow-sm">
            <div class="flex items-center mb-2">
                <i class="fas fa-exclamation-circle text-red-500 text-xl mr-3"></i>
                <h3 class="text-red-800 font-bold">Thao tác thất bại! Vui lòng kiểm tra lại:</h3>
            </div>
            <ul class="list-disc list-inside text-red-600 text-sm ml-8">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold text-gray-800">
            {{ session('admin')->role === 'admin' ? 'Quản Lý Tài Khoản' : 'Quản Lý Sinh Viên' }}
        </h1>
        @if(session('admin')->role === 'admin')
            <button onclick="openAddModal()" class="bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 rounded-lg font-bold transition shadow-sm flex items-center">
                <i class="fas fa-plus mr-2"></i> Thêm Sinh viên
            </button>
        @endif
    </div>

    <div class="bg-white rounded-xl shadow-sm overflow-hidden border border-gray-100">
        <!-- Khung tìm kiếm Sinh viên -->
        <div class="p-4 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <h2 class="font-semibold text-gray-700">
                Danh sách Sinh viên (<span id="studentCount">{{ $users->where('role', 'student')->count() }}</span>)
            </h2>
            <div class="relative w-full sm:w-80">
                <i class="fas fa-search absolute left-3.5 top-1/2 -translate-y-1/2 text-indigo-600"></i>
                <input
                    type="text"
                    id="studentSearchInput"
                    placeholder="Tìm Mã SV, Họ tên, Email..."
                    autocomplete="off"
                    class="w-full pl-10 pr-9 py-2 text-sm border border-gray-200 rounded-xl shadow-sm focus:outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100"
                >
                <button type="button" id="studentClearBtn" class="hidden absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times-circle"></i>
                </button>
            </div>
        </div>

        <table class="w-full text-left border-collapse">
            <thead class="bg-gray-50 border-b">
                <tr>
                    <th class="px-6 py-4 text-xs font-semibold text-gray-500 uppercase">ID</th>
                    <th class="px-6 py-4 text-xs font-semibold text-gray-500 uppercase">Mã Sinh Viên</th>
                    <th class="px-6 py-4 text-xs font-semibold text-gray-500 uppercase">Họ và Tên</th>
                    <th class="px-6 py-4 text-xs font-semibold text-gray-500 uppercase">Email</th>
                    @if(session('admin')->role === 'admin')
                        <th class="px-6 py-4 text-xs font-semibold text-gray-500 uppercase text-right">Thao tác</th>
                    @endif
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach($users as $u)
                    @if($u->role == 'student')
                    <tr class="hover:bg-gray-50 transition student-row" data-key="{{ strtolower(\Illuminate\Support\Str::ascii(($u->student_code ?? '') . ' ' . $u->name . ' ' . $u->email)) }}">
                        <td class="px-6 py-4 text-sm text-gray-500 font-mono">#{{ $u->id }}</td>
                        <td class="px-6 py-4 text-sm font-bold text-indigo-600">{{ $u->student_code ?? 'Chưa cập nhật' }}</td>
                        <td class="px-6 py-4 text-sm text-gray-800 font-medium">{{ $u->name }}</td>
                        <td class="px-6 py-4 text-sm text-gray-500">{{ $u->email }}</td>
                        @if(session('admin')->role === 'admin')
                            <td class="px-6 py-4 text-right flex justify-end gap-2">
                                <button
                                    type="button"
                                    data-id="{{ $u->id }}"
                                    data-code="{{ $u->student_code ?? '' }}"
                                    data-name="{{ $u->name }}"
                                    data-email="{{ $u->email }}"
                                    onclick="openEditModal(this)"
                                    class="text-blue-500 hover:text-blue-700 bg-blue-50 px-3 py-1.5 rounded-lg text-sm transition"
                                    title="Sửa thông tin sinh viên">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <form action="{{ route('admin.users.delete', $u->id) }}" method="POST" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="button" onclick="confirmDelete(this)" class="text-red-500 hover:text-red-700 bg-red-50 px-3 py-1.5 rounded-lg text-sm transition" title="Xóa sinh viên">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </form>
                            </td>
                        @endif
                    </tr>
                    @endif
                @endforeach

                @if($users->where('role', 'student')->isNotEmpty())
                <tr id="studentEmptyRow" class="hidden">
                    <td colspan="{{ session('admin')->role === 'admin' ? 5 : 4 }}" class="py-12 text-center text-gray-500">
                        Không tìm thấy sinh viên phù hợp.
                    </td>
                </tr>
                @endif
            </tbody>
        </table>
        
        @if($users->where('role', 'student')->isEmpty())
        <div class="py-12 text-center text-gray-500">
            Chưa có sinh viên nào đăng ký trong hệ thống.
        </div>
        @endif
    </div>

    @if(session('admin')->role === 'admin')
        <div class="mt-10 mb-6 flex justify-between items-center">
            <div>
                <h2 class="text-xl font-bold text-gray-800">Quản lý Giảng viên</h2>
                <p class="text-sm text-gray-500 mt-1">Chỉ Admin được thêm, sửa, xóa tài khoản giảng viên. Lịch sử điểm danh vẫn được giữ lại khi xóa.</p>
            </div>
            <button type="button" onclick="openAddTeacherModal()" class="bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 rounded-lg font-bold transition shadow-sm flex items-center">
                <i class="fas fa-plus mr-2"></i> Thêm Giảng viên
            </button>
        </div>

        <div class="bg-white rounded-xl shadow-sm overflow-hidden border border-gray-100">
            <!-- Khung tìm kiếm Giảng viên -->
            <div class="p-4 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <h3 class="font-semibold text-gray-700">
                    Danh sách Giảng viên (<span id="teacherCount">{{ count($teachers) }}</span>)
                </h3>
                <div class="relative w-full sm:w-80">
                    <i class="fas fa-search absolute left-3.5 top-1/2 -translate-y-1/2 text-indigo-600"></i>
                    <input
                        type="text"
                        id="teacherSearchInput"
                        placeholder="Tìm Họ tên, Tên ĐN, Email, Khoa..."
                        autocomplete="off"
                        class="w-full pl-10 pr-9 py-2 text-sm border border-gray-200 rounded-xl shadow-sm focus:outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100"
                    >
                    <button type="button" id="teacherClearBtn" class="hidden absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600">
                        <i class="fas fa-times-circle"></i>
                    </button>
                </div>
            </div>

            <table class="w-full text-left border-collapse">
                <thead class="bg-gray-50 border-b">
                    <tr>
                        <th class="px-6 py-4 text-xs font-semibold text-gray-500 uppercase">ID</th>
                        <th class="px-6 py-4 text-xs font-semibold text-gray-500 uppercase">Họ và Tên</th>
                        <th class="px-6 py-4 text-xs font-semibold text-gray-500 uppercase">Tên đăng nhập</th>
                        <th class="px-6 py-4 text-xs font-semibold text-gray-500 uppercase">Email</th>
                        <th class="px-6 py-4 text-xs font-semibold text-gray-500 uppercase">Khoa</th>
                        <th class="px-6 py-4 text-xs font-semibold text-gray-500 uppercase text-right">Thao tác</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($teachers as $teacher)
                        <tr class="hover:bg-gray-50 transition teacher-row" data-key="{{ strtolower(\Illuminate\Support\Str::ascii($teacher->name . ' ' . $teacher->username . ' ' . $teacher->email . ' ' . ($teacher->department ?? ''))) }}">
                            <td class="px-6 py-4 text-sm text-gray-500 font-mono">#{{ $teacher->id }}</td>
                            <td class="px-6 py-4 text-sm text-gray-800 font-medium">{{ $teacher->name }}</td>
                            <td class="px-6 py-4 text-sm text-gray-500">{{ $teacher->username }}</td>
                            <td class="px-6 py-4 text-sm text-gray-500">{{ $teacher->email }}</td>
                            <td class="px-6 py-4 text-sm text-gray-500">{{ $teacher->department ?? '-' }}</td>
                            <td class="px-6 py-4 text-right">
                                <button
                                    type="button"
                                    data-id="{{ $teacher->id }}"
                                    data-name="{{ $teacher->name }}"
                                    data-username="{{ $teacher->username }}"
                                    data-email="{{ $teacher->email }}"
                                    data-department="{{ $teacher->department ?? '' }}"
                                    onclick="openEditTeacherModal(this)"
                                    class="text-blue-500 hover:text-blue-700 bg-blue-50 px-3 py-1.5 rounded-lg text-sm transition mr-2"
                                    title="Sửa giảng viên">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <form action="{{ route('admin.teachers.delete', $teacher->id) }}" method="POST" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="button" onclick="confirmTeacherDelete(this)" class="text-red-500 hover:text-red-700 bg-red-50 px-3 py-1.5 rounded-lg text-sm transition" title="Xóa giảng viên">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center text-gray-500">Chưa có tài khoản giảng viên nào.</td>
                        </tr>
                    @endforelse

                    @if(count($teachers))
                    <tr id="teacherEmptyRow" class="hidden">
                        <td colspan="6" class="py-12 text-center text-gray-500">Không tìm thấy giảng viên phù hợp.</td>
                    </tr>
                    @endif
                </tbody>
            </table>
        </div>

        <div id="addTeacherModal" class="fixed inset-0 z-[60] hidden bg-black bg-opacity-50 flex items-center justify-center p-4">
            <div class="bg-white rounded-xl max-w-md w-full p-6 shadow-2xl">
                <h3 class="text-xl font-bold mb-4 text-gray-800 border-b pb-2">Thêm Giảng viên</h3>
                <form action="{{ route('admin.teachers.store') }}" method="POST">
                    @csrf
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium mb-1 text-gray-700">Họ và Tên *</label>
                            <input type="text" name="name" maxlength="100" class="w-full border-gray-300 rounded-lg focus:ring-indigo-500" required>
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1 text-gray-700">Tên đăng nhập *</label>
                            <input type="text" name="username" maxlength="50" class="w-full border-gray-300 rounded-lg focus:ring-indigo-500" required>
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1 text-gray-700">Email *</label>
                            <input type="email" name="email" maxlength="100" class="w-full border-gray-300 rounded-lg focus:ring-indigo-500" required>
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1 text-gray-700">Khoa</label>
                            <input type="text" name="department" maxlength="100" class="w-full border-gray-300 rounded-lg focus:ring-indigo-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1 text-gray-700">Mật khẩu *</label>
                            <input type="password" name="password" minlength="6" class="w-full border-gray-300 rounded-lg focus:ring-indigo-500" required>
                        </div>
                    </div>
                    <div class="flex justify-end gap-3 mt-6">
                        <button type="button" onclick="closeAddTeacherModal()" class="px-4 py-2 text-gray-500 hover:bg-gray-100 rounded-lg transition">Hủy</button>
                        <button type="submit" class="px-6 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg font-bold transition">Thêm ngay</button>
                    </div>
                </form>
            </div>
        </div>

        <div id="editTeacherModal" class="fixed inset-0 z-[60] hidden bg-black bg-opacity-50 flex items-center justify-center p-4">
            <div class="bg-white rounded-xl max-w-md w-full p-6 shadow-2xl">
                <h3 class="text-xl font-bold mb-4 text-gray-800 border-b pb-2">Chỉnh sửa Giảng viên</h3>
                <form id="editTeacherForm" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium mb-1 text-gray-700">Họ và Tên *</label>
                            <input type="text" name="name" id="editTeacherName" maxlength="100" class="w-full border-gray-300 rounded-lg focus:ring-indigo-500" required>
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1 text-gray-700">Tên đăng nhập *</label>
                            <input type="text" name="username" id="editTeacherUsername" maxlength="50" class="w-full border-gray-300 rounded-lg focus:ring-indigo-500" required>
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1 text-gray-700">Email *</label>
                            <input type="email" name="email" id="editTeacherEmail" maxlength="100" class="w-full border-gray-300 rounded-lg focus:ring-indigo-500" required>
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1 text-gray-700">Khoa</label>
                            <input type="text" name="department" id="editTeacherDepartment" maxlength="100" class="w-full border-gray-300 rounded-lg focus:ring-indigo-500">
                        </div>
                    </div>
                    <div class="flex justify-end gap-3 mt-6">
                        <button type="button" onclick="closeEditTeacherModal()" class="px-4 py-2 text-gray-500 hover:bg-gray-100 rounded-lg transition">Hủy</button>
                        <button type="submit" class="px-6 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg font-bold transition">Lưu thay đổi</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>

@if(session('admin')->role === 'admin')
<div id="addModal" class="fixed inset-0 z-[60] hidden bg-black bg-opacity-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-xl max-w-md w-full p-6 shadow-2xl">
        <h3 class="text-xl font-bold mb-4 text-gray-800 border-b pb-2">Thêm Sinh Viên Mới</h3>
        <form action="{{ route('admin.users.store') }}" method="POST">
            @csrf
            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium mb-1 text-gray-700">Mã Sinh Viên *</label>
                    <input type="text" name="student_code" class="w-full border-gray-300 rounded-lg focus:ring-indigo-500" placeholder="VD: DH520xxxxx" required>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1 text-gray-700">Họ và Tên *</label>
                    <input type="text" name="name" class="w-full border-gray-300 rounded-lg focus:ring-indigo-500" placeholder="Nguyễn Văn A" required>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1 text-gray-700">Email đăng nhập *</label>
                    <input type="email" name="email" class="w-full border-gray-300 rounded-lg focus:ring-indigo-500" placeholder="email@stu.edu.vn" required>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1 text-gray-700">Mật khẩu *</label>
                    <input type="password" name="password" class="w-full border-gray-300 rounded-lg focus:ring-indigo-500" placeholder="Ít nhất 6 ký tự" required minlength="6">
                </div>
            </div>
            <div class="flex justify-end gap-3 mt-6">
                <button type="button" onclick="closeAddModal()" class="px-4 py-2 text-gray-500 hover:bg-gray-100 rounded-lg transition">Hủy</button>
                <button type="submit" class="px-6 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg font-bold transition">Thêm ngay</button>
            </div>
        </form>
    </div>
</div>

<div id="editModal" class="fixed inset-0 z-[60] hidden bg-black bg-opacity-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-xl max-w-md w-full p-6 shadow-2xl">
        <h3 class="text-xl font-bold mb-4 text-gray-800 border-b pb-2">Chỉnh Sửa Thông Tin Sinh Viên</h3>
        <form id="editForm" method="POST">
            @csrf
            @method('PUT')
            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium mb-1 text-gray-700">Mã Sinh Viên *</label>
                    <input type="text" name="student_code" id="editCode" maxlength="20" class="w-full border-gray-300 rounded-lg focus:ring-indigo-500" required>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1 text-gray-700">Họ và Tên *</label>
                    <input type="text" name="name" id="editName" maxlength="100" class="w-full border-gray-300 rounded-lg focus:ring-indigo-500" required>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1 text-gray-700">Email *</label>
                    <input type="email" name="email" id="editEmail" maxlength="100" class="w-full border-gray-300 rounded-lg focus:ring-indigo-500" required>
                </div>
            </div>
            <div class="flex justify-end gap-3 mt-6">
                <button type="button" onclick="closeEditModal()" class="px-4 py-2 text-gray-500 hover:bg-gray-100 rounded-lg transition">Hủy</button>
                <button type="submit" class="px-6 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg font-bold transition">Lưu thay đổi</button>
            </div>
        </form>
    </div>
</div>
@endif

<script>
    const normalize = s => s.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/g, 'd');

    function initTableSearch(inputId, clearBtnId, rowSelector, emptyRowId, countId) {
        const input = document.getElementById(inputId);
        const clearBtn = document.getElementById(clearBtnId);
        if (!input) return;

        const rows = [...document.querySelectorAll(rowSelector)];
        const emptyRow = document.getElementById(emptyRowId);
        const countEl = document.getElementById(countId);

        const filter = () => {
            const q = input.value.trim();
            clearBtn?.classList.toggle('hidden', !q);
            const keywords = normalize(q).split(/\s+/).filter(Boolean);
            let visible = 0;

            rows.forEach(row => {
                const match = keywords.every(kw => row.dataset.key.includes(kw));
                row.classList.toggle('hidden', !match);
                if (match) visible++;
            });

            if (countEl) countEl.textContent = visible;
            emptyRow?.classList.toggle('hidden', visible > 0);
        };

        input.addEventListener('input', filter);
        clearBtn?.addEventListener('click', () => { input.value = ''; filter(); input.focus(); });
    }

    initTableSearch('studentSearchInput', 'studentClearBtn', '.student-row', 'studentEmptyRow', 'studentCount');
    initTableSearch('teacherSearchInput', 'teacherClearBtn', '.teacher-row', 'teacherEmptyRow', 'teacherCount');

    function openAddTeacherModal() { document.getElementById('addTeacherModal').classList.remove('hidden'); }
    function closeAddTeacherModal() { document.getElementById('addTeacherModal').classList.add('hidden'); }

    function openEditTeacherModal(button) {
        document.getElementById('editTeacherName').value = button.dataset.name;
        document.getElementById('editTeacherUsername').value = button.dataset.username;
        document.getElementById('editTeacherEmail').value = button.dataset.email;
        document.getElementById('editTeacherDepartment').value = button.dataset.department;
        document.getElementById('editTeacherForm').action = `/admin/teachers/${button.dataset.id}`;
        document.getElementById('editTeacherModal').classList.remove('hidden');
    }

    function closeEditTeacherModal() { document.getElementById('editTeacherModal').classList.add('hidden'); }

    // Xử lý Modal Thêm
    function openAddModal() { document.getElementById('addModal').classList.remove('hidden'); }
    function closeAddModal() { document.getElementById('addModal').classList.add('hidden'); }

    function openEditModal(button) {
        document.getElementById('editCode').value = button.dataset.code;
        document.getElementById('editName').value = button.dataset.name;
        document.getElementById('editEmail').value = button.dataset.email;
        document.getElementById('editForm').action = `/admin/users/${button.dataset.id}`;
        document.getElementById('editModal').classList.remove('hidden');
    }

    function closeEditModal() { document.getElementById('editModal').classList.add('hidden'); }

    function confirmDelete(button) {
        Swal.fire({
            title: 'Xóa sinh viên này?',
            text: 'Toàn bộ điểm thi của sinh viên sẽ bị mất vĩnh viễn!',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Vâng, Xóa!',
            cancelButtonText: 'Hủy'
        }).then((result) => {
            if (result.isConfirmed) {
                button.closest('form').submit();
            }
        });
    }

    function confirmTeacherDelete(button) {
        Swal.fire({
            title: 'Xóa tài khoản giảng viên này?',
            text: 'Tài khoản sẽ bị xóa, lịch sử điểm danh vẫn được giữ lại.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Vâng, Xóa!',
            cancelButtonText: 'Hủy'
        }).then((result) => {
            if (result.isConfirmed) {
                button.closest('form').submit();
            }
        });
    }
</script>
@endsection