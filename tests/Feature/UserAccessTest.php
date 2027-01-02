<?php

namespace Tests\Feature;

use App\Models\BusinessEntry;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class UserAccessTest extends TestCase
{
    use RefreshDatabase;

    protected bool $signInAsOwner = false;

    /**
     * @param  array<string, list<string>>  $permissions
     */
    private function signInWith(array $permissions): User
    {
        $user = User::factory()->for(Role::factory()->create(['permissions' => $permissions]))->create();
        $this->actingAs($user);

        return $user;
    }

    private function entry(string $page, array $values = []): BusinessEntry
    {
        return BusinessEntry::query()->create(['page' => $page, 'entry_date' => now()->toDateString(), 'amount' => 500, 'reference' => 'REF-1', 'description' => 'Test entry', ...$values]);
    }

    public function test_every_page_sends_a_guest_to_the_login_page(): void
    {
        foreach (Route::getRoutes() as $route) {
            $name = (string) $route->getName();
            if (! str_starts_with($route->getActionName(), 'App\\') || in_array($name, ['login', 'login.store', 'password.request', 'password.email', 'password.reset', 'password.update'], true)) {
                continue;
            }
            $this->assertContains('auth', $route->gatherMiddleware(), "{$name} can be opened without a login.");
        }
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->post(route('business.store', 'cash-payment'))->assertRedirect(route('login'));
        $this->get(route('login'))->assertOk()->assertSee('Log in');
    }

    public function test_the_owner_logs_in_with_email_and_password_and_logs_out(): void
    {
        $this->artisan('app:make-owner', ['email' => 'boss@example.com', '--password' => 'boss-password'])->assertSuccessful();
        $owner = User::query()->sole();
        $this->assertTrue($owner->is_owner);
        $this->assertTrue(Hash::check('boss-password', $owner->password));

        $this->post(route('login.store'), ['email' => 'boss@example.com', 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post(route('login.store'), ['email' => 'boss@example.com', 'password' => 'boss-password'])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($owner);
        $this->get(route('dashboard'))->assertOk()->assertSee('Users &amp; Roles', false);
        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_a_login_stays_for_thirty_days_until_logging_out(): void
    {
        $owner = User::factory()->owner()->create(['password' => 'boss-password']);
        $login = ['email' => $owner->email, 'password' => 'boss-password'];
        $daysLeft = fn ($response): int => (int) round(now()->diffInDays(Carbon::createFromTimestamp($response->getCookie(config('session.cookie'))->getExpiresTime())));

        $this->assertSame(30, $daysLeft($this->post(route('login.store'), $login)->assertRedirect(route('dashboard'))));
        $this->travel(29)->days();
        $this->assertSame(30, $daysLeft($this->get(route('dashboard'))->assertOk()));

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertSame(30, $daysLeft($this->post(route('login.store'), $login)));
    }

    public function test_five_wrong_passwords_stop_further_tries_for_a_while(): void
    {
        $user = User::factory()->owner()->create();
        foreach (range(1, 5) as $try) {
            $this->post(route('login.store'), ['email' => $user->email, 'password' => 'wrong']);
        }
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_a_login_that_is_turned_off_cannot_be_used(): void
    {
        $user = $this->signInWith(['dashboard' => ['see']]);
        $user->update(['is_active' => false]);
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_every_page_in_the_access_list_opens_only_for_a_role_that_has_it(): void
    {
        foreach (config('access.groups') as $pages) {
            foreach ($pages as $page => [, $route, $parameters]) {
                $this->signInWith([$page => ['see']]);
                $this->get(route($route, $parameters))->assertOk();

                $this->signInWith([$page === 'cash-detail' ? 'parties' : 'cash-detail' => ['see']]);
                $response = $this->get(route($route, $parameters));
                $page === 'dashboard' ? $response->assertRedirect(route('business.page', 'cash-detail')) : $response->assertForbidden();
            }
        }
    }

    public function test_every_menu_page_can_be_given_to_a_role(): void
    {
        $listed = collect(config('access.groups'))->collapse()->keys();
        $this->assertSame([], collect(config('business.shortcuts'))->keys()->diff($listed)->values()->all());
    }

    public function test_a_see_only_role_cannot_add_edit_delete_or_post_anything(): void
    {
        $entry = $this->entry('cash-detail');
        $this->signInWith(collect(config('access.groups'))->collapse()->map(fn () => ['see'])->all());

        $this->post(route('business.store', 'cash-detail'), ['amount' => 1])->assertForbidden();
        $this->put(route('business.update', ['cash-detail', $entry]), ['amount' => 1])->assertForbidden();
        $this->delete(route('business.destroy', ['cash-detail', $entry]))->assertForbidden();
        $this->post(route('parties.store'))->assertForbidden();
        $this->postJson(route('parties.quick-store'))->assertForbidden();
        $this->postJson(route('parties.brokerage-account'))->assertForbidden();
        $this->post(route('chart-accounts.store'))->assertForbidden();
        $this->post(route('yarn-qualities.store'))->assertForbidden();
        $this->post(route('year-end.close'))->assertForbidden();
        $this->post(route('reports.day-book.toggle-posted', $entry))->assertForbidden();
        $this->post(route('reports.day-book.confirm', $entry))->assertForbidden();
        $this->post(route('reports.day-book.complete', $entry))->assertForbidden();
        foreach (['post', 'unpost', 'complete', 'delete'] as $action) {
            $this->post(route('reports.day-book.selected'), ['action' => $action, 'entries' => (string) $entry->id])->assertForbidden();
        }
        $this->assertFalse((bool) $entry->fresh()->posted);
        $this->assertSame('500.00', number_format((float) $entry->fresh()->amount, 2));
    }

    public function test_a_role_without_delete_can_add_and_edit_but_not_delete(): void
    {
        $this->signInWith(['business-expenses' => ['see', 'add', 'edit'], 'day-book' => ['see', 'edit']]);
        $entry = $this->entry('business-expenses');

        $this->from('/')->post(route('business.store', 'business-expenses'), [])->assertSessionHasErrors();
        $this->from('/')->put(route('business.update', ['business-expenses', $entry]), [])->assertSessionHasErrors();
        $this->delete(route('business.destroy', ['business-expenses', $entry]))->assertForbidden();
        $this->post(route('reports.day-book.selected'), ['action' => 'delete', 'entries' => (string) $entry->id])->assertForbidden();
        $this->assertModelExists($entry);
    }

    public function test_delete_in_the_day_book_follows_the_page_of_each_entry(): void
    {
        $allowed = $this->entry('cash-detail');
        $refused = $this->entry('capital-tracking');
        $this->signInWith(['day-book' => ['see'], 'cash-detail' => ['see', 'delete']]);

        $this->post(route('reports.day-book.selected'), ['action' => 'delete', 'entries' => "{$allowed->id},{$refused->id}"])->assertForbidden();
        $this->assertModelExists($allowed);
        $this->post(route('reports.day-book.selected'), ['action' => 'delete', 'entries' => (string) $allowed->id])->assertRedirect();
        $this->assertModelMissing($allowed);
        $this->assertModelExists($refused);
    }

    public function test_the_page_shows_only_what_the_role_allows(): void
    {
        $this->entry('cash-detail');
        $this->signInWith(['dashboard' => ['see'], 'cash-detail' => ['see', 'print'], 'day-book' => ['see']]);

        $page = $this->get(route('business.page', 'cash-detail'))->assertOk()
            ->assertSee('data-tool-action="print"', false)
            ->assertDontSee('data-tool-action="save"', false)
            ->assertDontSee('data-tool-action="new"', false)
            ->assertDontSee('data-tool-action="edit"', false)
            ->assertDontSee('data-tool-action="delete"', false)
            ->assertDontSee('Users &amp; Roles', false);
        $page->assertDontSee('href="'.route('business.page', 'cash-payment').'"', false)
            ->assertDontSee('href="'.route('accounts.report', 'trial-balance').'"', false);

        $this->get(route('accounts.report', ['report' => 'day-book', 'preview' => 1, 'transaction' => '*', 'posted' => 'no', 'from' => now()->subDay()->toDateString(), 'to' => now()->toDateString()]))
            ->assertOk()->assertSee('REF-1')
            ->assertDontSee('Post selected')->assertDontSee('Delete selected')
            ->assertDontSee('data-tool-action="print"', false)
            ->assertDontSee('toggle-posted', false);
        $this->get(route('dashboard'))->assertOk()->assertDontSee('data-shortcut="1"', false);
    }

    public function test_search_finds_only_entries_of_pages_the_user_may_see(): void
    {
        $this->entry('cash-detail', ['reference' => 'SEEN-1']);
        $this->entry('capital-tracking', ['reference' => 'HIDDEN-1']);
        $this->signInWith(['searching-program' => ['see'], 'cash-detail' => ['see']]);

        $this->get(route('business.page', 'searching-program'))->assertOk()->assertSee('SEEN-1')->assertDontSee('HIDDEN-1');
    }

    public function test_only_the_owner_can_open_and_change_users_and_roles(): void
    {
        $user = $this->signInWith(collect(config('access.groups'))->collapse()->map(fn (array $page) => $page[3])->all());

        $this->get(route('users.index'))->assertForbidden();
        $this->post(route('users.store'))->assertForbidden();
        $this->put(route('users.update', $user), ['name' => 'X', 'email' => $user->email, 'role' => 'owner'])->assertForbidden();
        $this->delete(route('users.destroy', $user))->assertForbidden();
        $this->post(route('roles.store'))->assertForbidden();
        $this->put(route('roles.update', $user->role))->assertForbidden();
        $this->delete(route('roles.destroy', $user->role))->assertForbidden();
        $this->assertFalse($user->fresh()->is_owner);
    }

    public function test_the_owner_makes_a_role_and_a_person_logs_in_with_it(): void
    {
        $this->actingAs(User::factory()->owner()->create());
        $this->get(route('users.index', ['tab' => 'roles']))->assertOk()->assertSee('Tick all');
        $this->post(route('roles.store'), ['name' => 'Cashier', 'permissions' => [
            'cash-payment' => ['add', 'print'], 'day-book' => ['see', 'delete'], 'not-a-page' => ['see'],
        ]])->assertRedirect()->assertSessionHasNoErrors();
        $role = Role::query()->sole();
        $this->assertEquals(['cash-payment' => ['see', 'add', 'print'], 'day-book' => ['see']], $role->permissions);

        $this->post(route('users.store'), ['name' => 'Ali', 'email' => 'ali@example.com', 'password' => 'ali-password', 'role' => (string) $role->id])
            ->assertRedirect(route('users.index'))->assertSessionHasNoErrors();
        $this->get(route('users.index'))->assertOk()->assertSee('ali@example.com')->assertSee('Cashier');
        $this->delete(route('roles.destroy', $role))->assertSessionHasErrors('name');

        $this->post(route('logout'));
        $this->post(route('login.store'), ['email' => 'ali@example.com', 'password' => 'ali-password'])->assertRedirect();
        $this->get(route('dashboard'))->assertRedirect(route('business.page', 'cash-payment'));
        $this->get(route('business.page', 'cash-payment'))->assertOk();
        $this->get(route('business.page', 'cash-receipt'))->assertForbidden()->assertSee('You cannot do this');
    }

    public function test_the_last_owner_stays_an_owner(): void
    {
        $owner = User::factory()->owner()->create();
        $role = Role::factory()->create();
        $this->actingAs($owner);
        $data = ['name' => $owner->name, 'email' => $owner->email, 'is_active' => 1];

        $this->put(route('users.update', $owner), [...$data, 'role' => (string) $role->id])->assertSessionHasErrors('role');
        $this->put(route('users.update', $owner), [...$data, 'role' => 'owner', 'is_active' => 0])->assertSessionHasErrors();
        $this->delete(route('users.destroy', $owner))->assertSessionHasErrors('role');
        $this->assertTrue($owner->fresh()->is_owner && $owner->fresh()->is_active);
    }

    public function test_changing_a_password_keeps_the_owner_in_and_logs_the_other_person_out(): void
    {
        $owner = User::factory()->owner()->create();
        $this->actingAs($owner)->get(route('users.index'))->assertOk();
        $this->put(route('users.update', $owner), ['name' => 'Boss', 'email' => $owner->email, 'role' => 'owner', 'is_active' => 1, 'password' => 'new-password'])->assertSessionHasNoErrors();
        $this->get(route('users.index'))->assertOk();
        $this->assertTrue(Hash::check('new-password', $owner->fresh()->password));

        $this->flushSession();
        $user = $this->signInWith(['cash-detail' => ['see']]);
        $this->get(route('business.page', 'cash-detail'))->assertOk();
        User::query()->find($user->id)->update(['password' => 'changed-by-owner']);
        $this->app['auth']->forgetGuards();
        $this->get(route('business.page', 'cash-detail'))->assertRedirect(route('login'));
    }
}
