@extends('admin.auth.layout')
@section('title', 'Set a new password')
@section('content')
<form method="post" action="{{ route('password.update') }}">@csrf<input type="hidden" name="token" value="{{ $token }}"><div class="field"><label for="email">Email</label><input id="email" type="email" name="email" value="{{ old('email', $email) }}" required></div><div class="field"><label for="p">New password</label><input id="p" type="password" name="password" minlength="10" required autocomplete="new-password"></div><div class="field"><label for="p2">Repeat it</label><input id="p2" type="password" name="password_confirmation" required autocomplete="new-password"></div><button class="btn wide">Save password</button></form>
@endsection
