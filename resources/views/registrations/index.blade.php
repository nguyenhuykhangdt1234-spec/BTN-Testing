@extends('layouts.app')
@section('title', 'Đăng ký của tôi')
@section('section', 'ĐĂNG KÝ HỌC PHẦN')
@section('heading', 'Đăng ký của tôi · '.($term?->name ?? 'Chưa có học kỳ đang hoạt động'))
@section('content')
<section class="panel card shadow-sm table-panel">
    <div class="panel-head">
        <div><span class="eyebrow">ĐĂNG KÝ TRONG HỌC KỲ</span><h2>Các học phần của tôi</h2></div>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-outline-primary btn-sm small" href="{{ route('sections.index') }}">+ Thêm lớp</a>
            @if($term)
                <a class="btn btn-primary btn-sm" href="{{ route('registrations.export', $term) }}">Xuất phiếu đăng ký</a>
            @endif
        </div>
    </div>
    <div class="table-wrap">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Học phần</th><th>Lịch học</th><th>Ngày đăng ký</th><th>Trạng thái</th><th></th></tr></thead>
            <tbody>
            @forelse($registrations as $registration)
                <tr>
                    <td><span class="course-code">{{ $registration->section->section_code }}</span><strong>{{ $registration->section->course->name }}</strong><small>{{ $registration->section->course->credits }} tín chỉ</small></td>
                    <td>Thứ {{ $registration->section->weekday + 1 }}<small>{{ substr($registration->section->start_time,0,5) }}–{{ substr($registration->section->end_time,0,5) }}</small></td>
                    <td>{{ $registration->created_at->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y') }}<small>{{ $registration->created_at->timezone('Asia/Ho_Chi_Minh')->format('H:i') }}</small></td>
                    <td><span class="badge {{ $registration->status === 'active' ? 'green' : 'neutral' }}">{{ strtoupper($registration->status) }}</span></td>
                    <td class="action-cell">
                        @if($registration->status === 'active')
                            <form method="post" action="{{ route('registrations.destroy',$registration) }}" onsubmit="return confirm('Hủy học phần này?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-link text-danger link-danger" type="submit">Hủy đăng ký</button>
                            </form>
                        @else
                            <span class="muted">Đã hủy {{ $registration->cancelled_at?->format('d/m') }}</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5"><div class="empty">Chưa có đăng ký trong học kỳ này.</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
