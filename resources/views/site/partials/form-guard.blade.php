{{-- Hidden fields and messages shared by the public forms. $form: "project" or "contact" --}}
          @csrf
          <input type="hidden" name="form" value="{{ $form }}">
          <input type="hidden" name="form_token" value="{{ \App\Services\Crm\EnquiryGuard::token() }}">
          <div class="skip-link" aria-hidden="true"><label>Leave this empty<input name="company_website" tabindex="-1" autocomplete="off"></label></div>
          @if (session('enquiry_sent') && session('enquiry_form') === $form)<p class="form-msg ok" role="status">{{ session('enquiry_sent') }}</p>@endif
          @if ($errors->getBag($form)->any())<p class="form-msg bad" role="alert">{{ $errors->getBag($form)->first() }}</p>@endif
