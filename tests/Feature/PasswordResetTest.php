<?php

namespace Tests\Feature;

use App\Database\FieldCipher;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    protected bool $signInAsOwner = false;

    private function person(array $values = []): User
    {
        return User::factory()->owner()->create(['name' => 'Ali', 'email' => 'ali@example.com', 'password' => 'old-password', ...$values]);
    }

    private function ask(string $email)
    {
        return $this->from(route('password.request'))->post(route('password.email'), ['email' => $email]);
    }

    /**
     * @param  array<string, string>  $values
     */
    private function save(string $token, array $values = [])
    {
        return $this->post(route('password.update'), [
            'token' => $token, 'email' => 'ali@example.com',
            'password' => 'new-password', 'password_confirmation' => 'new-password', ...$values,
        ]);
    }

    public function test_a_person_gets_a_link_by_email_and_sets_a_new_password(): void
    {
        config(['app.url' => 'https://qyh.example.com']);
        $user = $this->person();
        $this->get(route('login'))->assertOk()->assertSee(route('password.request'));
        $this->get(route('password.request'))->assertOk()->assertSee('Send link');

        // A faked address in the request must not get into the email.
        $this->withHeader('Host', 'evil.example.net')->ask('Ali@Example.com')->assertSessionHasNoErrors()->assertSessionHas('sent_to', 'ali@example.com');

        $message = Mail::mailer()->getSymfonyTransport()->messages()->sole()->getOriginalMessage();
        $this->assertSame('ali@example.com', $message->getTo()[0]->getAddress());
        $this->assertStringContainsString('Hello Ali', $message->getHtmlBody());
        $this->assertSame(1, preg_match('~https://qyh\.example\.com(/reset-password/(\w+)\?email=ali%40example\.com)~', $message->getTextBody(), $link));

        $this->flushHeaders()->get($link[1])->assertOk()->assertSee('Save new password')->assertSee('ali@example.com');
        $this->save($link[2])->assertRedirect(route('login'))->assertSessionHas('status');
        $this->get(route('login'))->assertSee('Your new password is saved')->assertSee('value="ali@example.com"', false);

        $this->assertTrue(Hash::check('new-password', $user->fresh()->password));
        $this->post(route('login.store'), ['email' => 'ali@example.com', 'password' => 'old-password'])->assertSessionHasErrors('email');
        $this->post(route('login.store'), ['email' => 'ali@example.com', 'password' => 'new-password'])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_wrong_emails_get_a_clear_message_and_no_link(): void
    {
        Notification::fake();
        $this->person(['email' => 'off@example.com', 'is_active' => false]);

        foreach ([
            '' => 'Type your email.',
            'ali.example' => 'This is not a valid email. Type it like name@gmail.com.',
            'nobody@example.com' => 'Invalid email. No login exists with this email. Check the spelling or ask the owner.',
            'off@example.com' => 'This login has been turned off. Ask the owner.',
        ] as $email => $message) {
            $this->ask($email)->assertRedirect(route('password.request'))->assertSessionHasErrors(['email' => $message]);
            $this->followingRedirects()->ask($email)->assertOk()->assertSee('role="alert">'.$message, false);
        }

        Notification::assertNothingSent();
        $this->assertSame(0, DB::table('password_reset_tokens')->count());
    }

    public function test_a_second_link_waits_a_minute_and_makes_the_first_one_useless(): void
    {
        Notification::fake();
        $user = $this->person();
        $this->ask($user->email)->assertSessionHasNoErrors();
        $this->ask($user->email)->assertSessionHasErrors('email');
        $this->travel(61)->seconds();
        $this->ask($user->email)->assertSessionHasNoErrors();

        $tokens = Notification::sent($user, ResetPassword::class)->pluck('token');
        $this->assertCount(2, $tokens);
        $this->get(route('password.reset', [$tokens[0], 'email' => $user->email]))->assertSee('used or too old')->assertDontSee('Save new password');
        $this->get(route('password.reset', [$tokens[1], 'email' => $user->email]))->assertSee('Save new password');
    }

    public function test_a_link_works_once_and_for_an_hour_only_for_its_own_email(): void
    {
        $user = $this->person();
        $this->person(['email' => 'other@example.com']);

        $token = Password::createToken($user);
        $this->save('wrong-token')->assertSessionHasErrors('password');
        $this->save($token, ['email' => 'other@example.com'])->assertSessionHasErrors('password');
        $this->save($token)->assertSessionHasNoErrors();
        $this->save($token, ['password' => 'third-password', 'password_confirmation' => 'third-password'])->assertSessionHasErrors('password');

        $late = Password::createToken($user);
        $this->travel(61)->minutes();
        $this->get(route('password.reset', [$late, 'email' => $user->email]))->assertSee('used or too old');
        $this->save($late, ['password' => 'third-password', 'password_confirmation' => 'third-password'])->assertSessionHasErrors('password');
        $this->assertTrue(Hash::check('new-password', $user->fresh()->password));
    }

    public function test_a_login_turned_off_after_asking_cannot_use_its_link(): void
    {
        $user = $this->person();
        $token = Password::createToken($user);
        $user->update(['is_active' => false]);

        $this->get(route('password.reset', [$token, 'email' => $user->email]))->assertSee('used or too old');
        $this->save($token)->assertSessionHasErrors('password');
        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));
    }

    public function test_the_new_password_is_checked(): void
    {
        $token = Password::createToken($this->person());

        $this->save($token, ['password' => '', 'password_confirmation' => ''])->assertSessionHasErrors(['password' => 'Type a new password.']);
        $this->save($token, ['password' => 'short', 'password_confirmation' => 'short'])->assertSessionHasErrors(['password' => 'The password needs at least 8 characters.']);
        $this->save($token, ['password_confirmation' => 'different-one'])->assertSessionHasErrors(['password' => 'The two passwords are not the same. Type them again.']);
        $this->save($token)->assertSessionHasNoErrors();
    }

    public function test_a_new_password_logs_out_other_browsers_and_ends_the_wait_after_wrong_tries(): void
    {
        $user = $this->person();
        foreach (range(1, 5) as $try) {
            $this->post(route('login.store'), ['email' => $user->email, 'password' => 'wrong']);
        }
        $rememberToken = $user->fresh()->remember_token;
        $this->save(Password::createToken($user))->assertSessionHasNoErrors();
        $this->assertNotSame($rememberToken, $user->fresh()->remember_token);
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'new-password'])->assertRedirect(route('dashboard'));
        $this->get(route('dashboard'))->assertOk();

        // The same change made by a link opened in another browser.
        $user->fresh()->forceFill(['password' => 'changed-elsewhere'])->save();
        $this->app['auth']->forgetGuards();
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_trouble_with_sending_is_said_plainly_and_can_be_tried_again(): void
    {
        $user = $this->person();
        config(['mail.default' => 'log']);
        $this->ask($user->email)->assertSessionHasErrors(['email' => 'Emails are not set up on this software yet, so no link can be sent. Ask the owner for a new password.']);

        config(['mail.default' => 'array']);
        Notification::shouldReceive('send')->andThrow(new TransportException('Connection refused'));
        foreach (range(1, 2) as $try) {
            $this->ask($user->email)->assertSessionHasErrors(['email' => 'The email could not be sent. Check the internet and try again, or ask the owner.']);
        }
        $this->assertSame(0, DB::table('password_reset_tokens')->count());
    }

    public function test_ten_tries_in_ten_minutes_are_enough(): void
    {
        foreach (range(1, 10) as $try) {
            $this->ask("nobody{$try}@example.com")->assertSessionHasErrors('email');
        }
        $this->person();
        $this->ask('ali@example.com')->assertSessionHasErrors(['email' => 'Too many tries. Wait 10 minutes and try again.']);
        $this->travel(11)->minutes();
        $this->ask('ali@example.com')->assertSessionHasNoErrors();
    }

    public function test_the_email_of_a_link_is_locked_in_the_table(): void
    {
        Password::createToken($this->person());

        $saved = DB::connection()->getPdo()->query('select email, token from password_reset_tokens')->fetch(\PDO::FETCH_ASSOC);
        $this->assertStringStartsWith(FieldCipher::PREFIX, $saved['email']);
        $this->assertStringStartsWith('$2y$', $saved['token']);
    }
}
