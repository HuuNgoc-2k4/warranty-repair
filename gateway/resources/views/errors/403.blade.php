@extends('layouts.app')
@section('title', 'Không có quyền')
@section('content')
    <div class="max-w-sm mx-auto mt-10 card p-6 text-center">
        <h1 class="text-lg font-semibold mb-1">Không có quyền</h1>
        <p class="text-sm text-slate-600 mb-4">Vai trò của bạn không được phép thực hiện thao tác này.</p>
        <a href="{{ route('tickets.index') }}" class="btn btn-primary">Về danh sách phiếu bảo hành</a>
    </div>
@endsection
