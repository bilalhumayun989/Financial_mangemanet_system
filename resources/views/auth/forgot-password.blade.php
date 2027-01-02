<x-auth-page title="Forgot password">
  @if(session('sent_to'))
    <div class="lg-ok" role="status">We sent a link to <strong>{{ session('sent_to') }}</strong>. Open it within {{ config('auth.passwords.users.expire') }} minutes and set a new password.</div>
    <p class="lg-intro" style="margin-top:0">No email? Look in the spam folder. After one minute you can send it again below.</p>
  @else
    <p class="lg-intro">Type the email you log in with. We send you a link to set a new password.</p>
  @endif
  @if($errors->any())<div class="lg-error" id="email-error" role="alert">{{ $errors->first() }}</div>@endif
  {{-- novalidate: our own clear messages show instead of the browser's. --}}
  <form method="post" action="{{ route('password.email') }}" novalidate>
    @csrf
    <div class="lg-field">
      <label for="email">Email</label>
      <input class="lg-input" id="email" name="email" type="email" value="{{ old('email', session('sent_to')) }}" autocomplete="username" maxlength="255" required @if(! session('sent_to')) autofocus @endif placeholder="your@mail.com" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
    </div>
    <button class="lg-submit" type="submit">{{ session('sent_to') ? 'Send again' : 'Send link' }}</button>
  </form>
  <p class="lg-back"><a class="lg-link" href="{{ route('login') }}">Back to Log in</a></p>
</x-auth-page>
