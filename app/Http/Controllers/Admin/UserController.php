<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\WelcomeUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password as PasswordBroker;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $users = User::query()
            ->with('roles')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhereHas('roles', fn ($query) => $query->where('name', 'like', "%{$search}%"));
                });
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        return $this->form(new User);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'roles' => ['array'],
            'roles.*' => ['exists:roles,name'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make(Str::random(64)),
            'email_verified_at' => now(),
        ]);
        $assignedRoles = $data['roles'] ?? [];
        $user->syncRoles($assignedRoles);
        $this->recordUserRoleChange($user, [], $assignedRoles, 'user roles assigned');

        try {
            $status = PasswordBroker::broker(config('fortify.passwords'))->sendResetLink([
                'email' => $user->email,
            ], function (User $user, string $token): void {
                $user->notify(new WelcomeUser($token));
            });
        } catch (\Throwable $exception) {
            report($exception);

            return redirect()->route('admin.users.edit', $user)
                ->withErrors(['password_reset' => __('User created, but the password setup email could not be sent. Please try sending a password reset link again.')]);
        }

        if ($status !== PasswordBroker::RESET_LINK_SENT) {
            return redirect()->route('admin.users.edit', $user)
                ->withErrors(['password_reset' => __('User created, but the password setup link could not be sent.').' '.__($status)]);
        }

        return redirect()->route('admin.users.index')
            ->with('status', __('User created. A welcome email with a link to set their password has been emailed to :email.', ['email' => $user->email]));
    }

    public function edit(User $user): View
    {
        return $this->form($user);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,'.$user->id],
            'roles' => ['array'],
            'roles.*' => ['exists:roles,name'],
        ]);

        $previousRoles = $user->roles()->pluck('name')->sort()->values()->all();

        $user->fill(['name' => $data['name'], 'email' => $data['email']]);
        $user->save();

        $assignedRoles = collect($data['roles'] ?? [])->sort()->values()->all();
        $user->syncRoles($assignedRoles);
        $this->recordUserRoleChange($user, $previousRoles, $assignedRoles, 'user roles updated');

        return redirect()->route('admin.users.index')->with('status', 'User updated.');
    }

    public function sendPasswordResetLink(User $user): RedirectResponse
    {
        $status = PasswordBroker::broker(config('fortify.passwords'))->sendResetLink([
            'email' => $user->email,
        ]);

        if ($status !== PasswordBroker::RESET_LINK_SENT) {
            return redirect()->route('admin.users.edit', $user)
                ->withErrors(['password_reset' => __($status)]);
        }

        return redirect()->route('admin.users.edit', $user)
            ->with('status', __('A password reset link has been emailed to :email.', ['email' => $user->email]));
    }

    public function destroy(User $user): RedirectResponse
    {
        abort_if($user->id === auth()->id(), 422, 'You cannot delete your own user account.');
        $this->recordUserRoleChange($user, $user->roles()->pluck('name')->sort()->values()->all(), [], 'user deactivated');
        $user->delete();

        return redirect()->route('admin.users.index')->with('status', 'User deactivated.');
    }

    private function form(User $user): View
    {
        return view('admin.users.form', ['user' => $user, 'roles' => Role::orderBy('name')->get()]);
    }

    /**
     * @param  array<int, string>  $before
     * @param  array<int, string>  $after
     */
    private function recordUserRoleChange(User $user, array $before, array $after, string $description): void
    {
        activity('roles')
            ->causedBy(auth()->user())
            ->performedOn($user)
            ->withProperties([
                'before' => array_values($before),
                'after' => array_values($after),
            ])
            ->log($description);
    }
}
