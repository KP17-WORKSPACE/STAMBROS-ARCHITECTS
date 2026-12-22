@extends('admin.auth.layout')
@section('title', 'Sign in')
@section('content')
<form method="post" action="{{ route('login') }}">@csrf
<div class="field"><label for="email">Email</label><input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"></div>
<div class="field"><label for="password">Password</label><input id="password" type="password" name="password" required autocomplete="current-password"></div>
<label class="check"><input type="checkbox" name="remember" value="1"> Keep me signed in</label>
<button class="btn wide">Sign in</button></form><p><a href="{{ route('password.request') }}">Forgot password?</a></p>
@endsection
