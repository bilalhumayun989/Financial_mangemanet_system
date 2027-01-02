<x-auth-page title="Set a new password">
  @if(! $isUsable)
    <div class="lg-error" role="alert">This link is used or too old. A link works once, for {{ config('auth.passwords.users.expire') }} minutes, and only the newest one works.</div>
    <a class="lg-submit" href="{{ route('password.request') }}">Get a new link</a>
  @else
    @if($errors->any())<div class="lg-error" id="password-error" role="alert">{{ $errors->first() }}</div>@endif
    <form method="post" action="{{ route('password.update') }}" novalidate>
      @csrf
      <input type="hidden" name="token" value="{{ $token }}">
      <div class="lg-field">
        <label for="email">Email</label>
        <input class="lg-input" id="email" name="email" type="email" value="{{ $email }}" autocomplete="username" readonly>
      </div>
      <div class="lg-field">
        <label for="password">New password (at least 8 characters)</label>
        <div class="lg-password">
          <input class="lg-input" id="password" name="password" type="password" autocomplete="new-password" minlength="8" maxlength="72" required autofocus placeholder="New password" @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
          <button class="lg-show" type="button" aria-controls="password" aria-pressed="false">Show</button>
        </div>
      </div>
      <div class="lg-field">
        <label for="password_confirmation">New password again</label>
        <div class="lg-password">
          <input class="lg-input" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" maxlength="72" required placeholder="Same password">
          <button class="lg-show" type="button" aria-controls="password_confirmation" aria-pressed="false">Show</button>
        </div>
      </div>
      <button class="lg-submit" type="submit">Save new password</button>
    </form>
  @endif
  <p class="lg-back"><a class="lg-link" href="{{ route('login') }}">Back to Log in</a></p>
</x-auth-page>
