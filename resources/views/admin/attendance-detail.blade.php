@extends('layouts.admin')

@section('content')
<div class="container-fluid px-6 py-8">
    <div class="flex justify-between items-center mb-6">
        <div>
            <a href="{{ route('admin.attendance') }}" class="text-indigo-600 hover:underline mb-2 inline-block print:hidden">
                <i class="fas fa-arrow-left"></i> Quay lại
            </a>
            <h2 class="text-2xl font-bold text-gray-800">Chi tiết phiên: {{ $session->title }}</h2>
        </div>
        <button onclick="window.print()" class="bg-gray-800 text-white px-4 py-2 rounded-xl shadow hover:bg-gray-700 print:hidden">
            <i class="fas fa-print"></i> In danh sách
        </button>
    </div>

    <div class="bg-white rounded-xl shadow p-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-4">
            <h4 class="font-semibold text-lg">
                Danh sách Sinh viên có mặt (<span id="count">{{ count($records) }}</span> người)
            </h4>

            <div class="relative w-full sm:w-80 print:hidden">
                <i class="fas fa-search absolute left-3.5 top-1/2 -translate-y-1/2 text-indigo-600"></i>
                <input
                    type="text"
                    id="searchInput"
                    placeholder="Tìm Mã SV, Họ tên..."
                    autocomplete="off"
                    class="w-full pl-10 pr-9 py-2 text-sm border border-gray-200 rounded-xl shadow-sm focus:outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100"
                >
                <button type="button" id="clearBtn" class="hidden absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times-circle"></i>
                </button>
            </div>
        </div>

        <table class="w-full text-left border-collapse">
            <thead class="bg-gray-50 border-b">
                <tr>
                    <th class="py-3 px-4">STT</th>
                    <th class="py-3 px-4">Mã SV</th>
                    <th class="py-3 px-4">Họ và Tên</th>
                    <th class="py-3 px-4">Thời gian quét QR</th>
                    <th class="py-3 px-4 text-center">Trạng thái</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($records as $index => $r)
                <tr class="hover:bg-gray-50 student-row" data-key="{{ strtolower(\Illuminate\Support\Str::ascii(($r->student_code ?? '') . ' ' . $r->name)) }}">
                    <td class="py-3 px-4">{{ $index + 1 }}</td>
                    <td class="py-3 px-4 font-bold text-indigo-600">{{ $r->student_code ?? 'N/A' }}</td>
                    <td class="py-3 px-4">{{ $r->name }}</td>
                    <td class="py-3 px-4 text-gray-600">{{ date('H:i:s d/m/Y', strtotime($r->scan_time)) }}</td>
                    <td class="py-3 px-4 text-center">
                        <span class="bg-green-100 text-green-700 px-3 py-1 rounded-full text-xs font-bold">Có mặt</span>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="py-8 text-center text-gray-400">Chưa có sinh viên nào điểm danh.</td>
                </tr>
                @endforelse

                @if(count($records))
                <tr id="emptyRow" class="hidden">
                    <td colspan="5" class="py-8 text-center text-gray-400">Không tìm thấy sinh viên phù hợp.</td>
                </tr>
                @endif
            </tbody>
        </table>
    </div>
</div>

<script>
    const input = document.getElementById('searchInput');
    const clearBtn = document.getElementById('clearBtn');
    const rows = [...document.querySelectorAll('.student-row')];
    const emptyRow = document.getElementById('emptyRow');
    const countEl = document.getElementById('count');

    const normalize = s => s.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/g, 'd');

    const filter = () => {
        const q = input.value.trim();
        clearBtn.classList.toggle('hidden', !q);
        const keywords = normalize(q).split(/\s+/).filter(Boolean);
        let visible = 0;

        rows.forEach(row => {
            const match = keywords.every(kw => row.dataset.key.includes(kw));
            row.classList.toggle('hidden', !match);
            if (match) row.firstElementChild.textContent = ++visible;
        });

        countEl.textContent = visible;
        emptyRow?.classList.toggle('hidden', visible > 0);
    };

    input.addEventListener('input', filter);
    clearBtn.addEventListener('click', () => { input.value = ''; filter(); input.focus(); });
</script>
@endsection