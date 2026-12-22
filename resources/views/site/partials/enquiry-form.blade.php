@php
    $carry = ['project_category', 'service', 'project_area', 'project_location'];
    $value = function ($name) {
        $v = old($name, request()->query($name));
        return is_string($v) ? \Illuminate\Support\Str::limit($v, 3000, '') : '';
    };
@endphp
        <form class="contact-form" id="contact-form" method="post" action="{{ route('enquiry.store') }}"><p class="eyebrow">{{ $c['form_title'] ?? 'Send an enquiry' }}</p>
          @csrf
          <input type="hidden" name="form_token" value="{{ \App\Services\Crm\EnquiryGuard::token() }}">
          <input type="hidden" name="page_url" value="{{ url()->current() }}">
          @foreach ($carry as $name)<input type="hidden" name="{{ $name }}" value="{{ $value($name) }}">@endforeach
          <div class="skip-link" aria-hidden="true"><label>Leave this empty<input name="company_website" tabindex="-1" autocomplete="off"></label></div>
          @if (session('enquiry_sent'))<p class="form-msg ok" role="status">{{ session('enquiry_sent') }}</p>@endif
          @if ($errors->any())<p class="form-msg bad" role="alert">{{ $errors->first() }}</p>@endif
          <label>Your name<input name="name" required maxlength="120" autocomplete="name" placeholder="Full name" value="{{ $value('name') }}"></label><label>Email address<input name="email" type="email" required maxlength="190" autocomplete="email" placeholder="you@example.com" value="{{ $value('email') }}"></label><label>Phone number<input name="phone" type="tel" maxlength="25" autocomplete="tel" placeholder="+91" value="{{ $value('phone') }}"></label><label>How can we help?<textarea name="message" rows="3" required maxlength="3000" placeholder="Tell us about your project">{{ $value('message') }}</textarea></label><button class="btn btn-dark" type="submit">{{ $c['button_label'] ?? 'Send enquiry' }} <span>↗</span></button><p class="form-hint">{{ $c['hint'] ?? '' }}</p></form>
