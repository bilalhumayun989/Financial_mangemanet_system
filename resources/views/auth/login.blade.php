<x-auth-page title="Log in">
  @if(session('status'))<div class="lg-ok" role="status">{{ session('status') }}</div>@endif
  @if($errors->any())<div class="lg-error" role="alert">{{ $errors->first() }}</div>@endif
  <form method="post" action="{{ route('login.store') }}">
    @csrf
    <div class="lg-field">
      <label for="email">Email</label>
      <input class="lg-input" id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" maxlength="255" required @if(! old('email')) autofocus @endif placeholder="your@mail.com">
    </div>
    <div class="lg-field">
      <div class="lg-row">
        <label for="password">Password</label>
        <a class="lg-link" href="{{ route('password.request') }}">Forgot password?</a>
      </div>
      <div class="lg-password">
        <input class="lg-input" id="password" name="password" type="password" autocomplete="current-password" maxlength="255" required @if(old('email')) autofocus @endif placeholder="Your password">
        <button class="lg-show" type="button" aria-controls="password" aria-pressed="false">Show</button>
      </div>
    </div>
    <button class="lg-submit" type="submit">Log in</button>
  </form>
  <p class="lg-help">No login yet? Ask the owner.</p>
</x-auth-page>
