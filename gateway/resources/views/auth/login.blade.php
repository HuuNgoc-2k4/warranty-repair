@extends('layouts.app')
@section('title', 'Đăng nhập')
@section('content')
    <div class="max-w-sm mx-auto mt-8 sm:mt-20">
        <div class="flex flex-col items-center gap-3 mb-6 font-semibold text-lg">
            @include('layouts.partials.logo', ['class' => 'size-14'])
            Bảo hành &amp; sửa chữa
        </div>
        <form method="POST" action="{{ url('/login') }}" class="card p-5 space-y-4">
            @csrf
            <div>
                <label class="label" for="email">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus class="input">
            </div>
            <div>
                <label class="label" for="password">Mật khẩu</label>
                <input id="password" name="password" type="password" required class="input">
            </div>
            <button class="btn btn-primary w-full">Đăng nhập</button>
        </form>
        <p class="mt-4 text-sm text-center"><a href="{{ route('track') }}" class="text-indigo-700 inline-block py-3">Khách hàng tra cứu phiếu bảo hành</a></p>
    </div>
@endsection
