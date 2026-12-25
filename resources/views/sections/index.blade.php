@extends('layouts.app')
@section('title', 'Tìm lớp học phần')
@section('section', 'HỌC PHẦN')
@section('heading', 'Tìm lớp học phần · '.($term?->name ?? 'Chưa có học kỳ đang hoạt động'))
@section('content')
<section class="panel card shadow-sm search-panel">
    <form method="get" class="search-form">
        <label><span>Tìm theo mã lớp, mã hoặc tên môn</span><input class="form-control" name="q" value="{{ request('q') }}" placeholder="Ví dụ: HP101 hoặc Kiểm thử"></label>
        <button class="btn btn-primary primary" type="submit">Tìm kiếm</button>
        <a class="btn btn-outline-secondary ghost" href="{{ route('sections.index') }}">Xóa lọc</a>
    </form>
</section>
<section class="panel card shadow-sm table-panel">
    <div class="panel-head">
        <div><span class="eyebrow">DANH MỤC HỌC KỲ</span><h2>{{ $sections->total() }} lớp học phần</h2></div>
        <div class="legend"><i class="dot green-dot"></i>Còn chỗ <i class="dot red-dot"></i>Đã đầy</div>
    </div>
    <div class="table-wrap">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Lớp học phần</th><th>Lịch học</th><th>Tín chỉ</th><th>Sĩ số</th><th>Trạng thái</th><th></th></tr></thead>
            <tbody>
            @forelse($sections as $section)
                <tr>
                    <td><span class="course-code">{{ $section->section_code }}</span><strong>{{ $section->course->name }}</strong><small>{{ $section->course->code }} · {{ $section->room }}</small></td>
                    <td>Thứ {{ $section->weekday + 1 }}<small>{{ substr($section->start_time,0,5) }}–{{ substr($section->end_time,0,5) }}</small></td>
                    <td><strong>{{ $section->course->credits }}</strong></td>
                    <td><strong>{{ $section->active_registrations_count }}/{{ $section->capacity }}</strong><div class="capacity"><i style="width:{{ min(100,($section->active_registrations_count/$section->capacity)*100) }}%"></i></div></td>
                    <td>@if($section->active_registrations_count >= $section->capacity)<span class="badge red">Đã đầy</span>@else<span class="badge green">Còn chỗ</span>@endif</td>
                    <td class="action-cell">
                        @if(in_array($section->id,$registeredIds))
                            <span class="badge neutral">Đã đăng ký</span>
                        @else
                            <form method="post" action="{{ route('registrations.store',$section) }}">
                                @csrf
                                <input type="hidden" name="request_id" value="reg-{{ auth()->id() }}-{{ $section->id }}">
                                <button class="btn btn-outline-primary btn-sm small" type="submit" {{ $section->active_registrations_count >= $section->capacity ? 'disabled' : '' }}>Đăng ký</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6"><div class="empty">Không tìm thấy lớp phù hợp.</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination">{{ $sections->links() }}</div>
</section>
@endsection
