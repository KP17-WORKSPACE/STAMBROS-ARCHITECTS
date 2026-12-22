@extends('admin.auth.layout')
@section('title', 'Forgot password')
@section('content')
<form method="post" action="{{ route('password.email') }}">@csrf<div class="field"><label for="email">Email</label><input id="email" type="email" name="email" required autofocus></div><button class="btn wide">Send link</button></form><p><a href="{{ route('login') }}">Back to sign in</a></p>
@endsection
