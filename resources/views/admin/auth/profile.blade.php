@extends('admin.layout')
@section('title', 'Your account')
@section('content')
<form class="card narrow" method="post" action="{{ route('admin.profile.update') }}">@csrf @method('put')<h2>Change password</h2><p class="help">{{ auth()->user()->email }}. Other devices are signed out.</p><div class="field"><label for="c">Current password</label><input id="c" type="password" name="current_password" required autocomplete="current-password"></div><div class="field"><label for="p">New password</label><input id="p" type="password" name="password" minlength="10" required autocomplete="new-password"></div><div class="field"><label for="p2">Repeat it</label><input id="p2" type="password" name="password_confirmation" required autocomplete="new-password"></div><button class="btn">Change password</button></form>
@endsection
