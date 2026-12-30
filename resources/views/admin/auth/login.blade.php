@extends('admin.layouts.guest')

@section('title', 'Login')

@section('content')
<div class="account-pages my-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-xl-10">
                <div class="card">
                    <div class="card-body p-0">
                        <div class="row">
                            <div class="col-md-6 p-5">
                                <div class="mx-auto mb-5">
                                    <img src="{{ asset('assets/images/logo.png') }}" alt="" height="24" />
                                    <h3 class="d-inline align-middle ml-1 text-logo">{{ config('app.name') }}</h3>
                                </div>

                                <h6 class="h5 mb-0 mt-4">Welcome back!</h6>
                                <p class="text-muted mt-1 mb-4">Enter your email address and password to access the admin panel.</p>

                                <form action="{{ route('admin.login.store') }}" method="POST" class="authentication-form">
                                    @csrf

                                    <div class="form-group">
                                        <label class="form-control-label" for="email">Email Address</label>
                                        <div class="input-group input-group-merge">
                                            <div class="input-group-prepend">
                                                <span class="input-group-text"><i class="icon-dual" data-feather="mail"></i></span>
                                            </div>
                                            <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus
                                                class="form-control @error('email') is-invalid @enderror">
                                            @error('email')
                                                <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                                            @enderror
                                        </div>
                                    </div>

                                    <div class="form-group mt-4">
                                        <label class="form-control-label" for="password">Password</label>
                                        <div class="input-group input-group-merge">
                                            <div class="input-group-prepend">
                                                <span class="input-group-text"><i class="icon-dual" data-feather="lock"></i></span>
                                            </div>
                                            <input type="password" id="password" name="password" required
                                                class="form-control @error('password') is-invalid @enderror">
                                            @error('password')
                                                <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                                            @enderror
                                        </div>
                                    </div>

                                    <div class="form-group mb-4">
                                        <div class="custom-control custom-checkbox">
                                            <input type="checkbox" class="custom-control-input" id="remember" name="remember" value="1">
                                            <label class="custom-control-label" for="remember">Remember me</label>
                                        </div>
                                    </div>

                                    <div class="form-group mb-0 text-center">
                                        <button class="btn btn-primary btn-block" type="submit">Log In</button>
                                    </div>

                                    <p class="text-muted text-center mt-3 mb-0">
                                        Don't have an account? <a href="{{ route('admin.register') }}" class="text-primary font-weight-bold ml-1">Sign Up</a>
                                    </p>
                                </form>
                            </div>
                            <div class="col-lg-6 d-none d-md-inline-block">
                                <div class="auth-page-sidebar">
                                    <div class="overlay"></div>
                                    <div class="auth-user-testimonial">
                                        <p class="font-size-24 font-weight-bold text-white mb-1">{{ config('app.name') }}</p>
                                        <p class="lead">Admin Panel</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
