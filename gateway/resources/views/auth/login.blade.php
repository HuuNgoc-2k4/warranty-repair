@extends('layouts.app')
@section('title', 'Đăng nhập')
@section('content')
    <div class="panel mx-auto my-6 max-w-md sm:my-12">
        <h1 class="text-3xl font-bold">Đăng nhập nhân viên</h1>
        <form method="POST" action="{{ url('/login') }}" class="form-stack mt-6">
            @csrf
            <div>
                <label class="label" for="email">Email</label>
                <input id="email" name="email" type="email" class="input" value="{{ old('email') }}" required autofocus autocomplete="username">
            </div>
            <div>
                <label class="label" for="password">Mật khẩu</label>
                <input id="password" name="password" type="password" class="input" autocomplete="current-password" required>
                <button type="button" class="mt-1 inline-flex min-h-[44px] items-center text-sm font-semibold text-fire hover:underline" data-password hidden>Hiện mật khẩu</button>
            </div>
            <button class="btn btn-primary btn-lg w-full">Đăng nhập</button>
        </form>
    </div>
@endsection
