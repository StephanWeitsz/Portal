<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index(): View
    {
        return view('admin.users.index', ['users' => User::with('roles')->latest()->paginate(20)]);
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
            'password' => ['required', 'confirmed', Password::defaults()],
            'roles' => ['array'],
            'roles.*' => ['exists:roles,name'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'email_verified_at' => now(),
        ]);
        $assignedRoles = $data['roles'] ?? [];
        $user->syncRoles($assignedRoles);
        $this->recordUserRoleChange($user, [], $assignedRoles, 'user roles assigned');

        return redirect()->route('admin.users.index')->with('status', 'User created.');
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
            'password' => ['nullable', 'confirmed', Password::defaults()],
            'roles' => ['array'],
            'roles.*' => ['exists:roles,name'],
        ]);

        $previousRoles = $user->roles()->pluck('name')->sort()->values()->all();

        $user->fill(['name' => $data['name'], 'email' => $data['email']]);
        if (! empty($data['password'])) {
            $user->password = Hash::make($data['password']);
        }
        $user->save();

        $assignedRoles = collect($data['roles'] ?? [])->sort()->values()->all();
        $user->syncRoles($assignedRoles);
        $this->recordUserRoleChange($user, $previousRoles, $assignedRoles, 'user roles updated');

        return redirect()->route('admin.users.index')->with('status', 'User updated.');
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
