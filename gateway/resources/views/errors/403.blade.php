@extends('layouts.app')
@section('title', 'Không có quyền')
@section('content')
    <div class="panel mx-auto my-6 max-w-md text-center sm:my-12">
        <p class="text-5xl font-semibold text-fire">403</p>
        <h1 class="mt-3 text-2xl font-bold">Không có quyền</h1>
        <p class="mt-2 text-neutral-300">Vai trò của bạn không được phép thực hiện thao tác này.</p>
        <a href="{{ route('tickets.index') }}" class="btn btn-primary mt-6">Về danh sách phiếu</a>
    </div>
@endsection
