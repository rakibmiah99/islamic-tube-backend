@extends('admin.layouts.guest')

@section('title', 'Sign Up')

@section('content')
<div class="account-pages my-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-xl-10">
                <div class="card">
                    <div class="card-body p-0">
                        <div class="row">
                            <div class="col-md-6 p-5">
                                <div class="mx-auto mb-4">
                                    <img src="{{ asset('assets/images/logo.png') }}" alt="" height="24" />
                                    <h3 class="d-inline align-middle ml-1 text-logo">{{ config('app.name') }}</h3>
                                </div>

                                <h6 class="h5 mb-0 mt-4">Create an admin account</h6>
                                <p class="text-muted mt-1 mb-4">Fill in your details to access the admin panel.</p>

                                <form action="{{ route('admin.register.store') }}" method="POST" class="authentication-form">
                                    @csrf

                                    @foreach ([
                                        'name' => ['label' => 'Name', 'type' => 'text', 'icon' => 'user'],
                                        'email' => ['label' => 'Email Address', 'type' => 'email', 'icon' => 'mail'],
                                        'password' => ['label' => 'Password', 'type' => 'password', 'icon' => 'lock'],
                                        'password_confirmation' => ['label' => 'Confirm Password', 'type' => 'password', 'icon' => 'lock'],
                                    ] as $field => $input)
                                        <div class="form-group">
                                            <label class="form-control-label" for="{{ $field }}">{{ $input['label'] }}</label>
                                            <div class="input-group input-group-merge">
                                                <div class="input-group-prepend">
                                                    <span class="input-group-text"><i class="icon-dual" data-feather="{{ $input['icon'] }}"></i></span>
                                                </div>
                                                <input type="{{ $input['type'] }}" id="{{ $field }}" name="{{ $field }}" required
                                                    value="{{ $input['type'] === 'password' ? '' : old($field) }}"
                                                    class="form-control @error($field) is-invalid @enderror">
                                                @error($field)
                                                    <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                                                @enderror
                                            </div>
                                        </div>
                                    @endforeach

                                    <div class="form-group mb-0 mt-4 text-center">
                                        <button class="btn btn-primary btn-block" type="submit">Sign Up</button>
                                    </div>

                                    <p class="text-muted text-center mt-3 mb-0">
                                        Already have an account? <a href="{{ route('admin.login') }}" class="text-primary font-weight-bold ml-1">Log In</a>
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
