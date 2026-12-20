<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    private const ROLES = ['admin', 'citoyen'];

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        $users = User::with('roles')
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('name', 'like', "%{$q}%")
                      ->orWhere('email', 'like', "%{$q}%");
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.users.index', compact('users', 'q'));
    }

    public function create()
    {
        return view('admin.users.create', ['roles' => self::ROLES]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'      => ['required', 'string', 'max:255'],
            'email'     => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'telephone' => ['nullable', 'string', 'max:30'],
            'password'  => ['required', 'string', 'min:8'],
            'role'      => ['required', Rule::in(self::ROLES)],
        ]);

        $user = User::create([
            'name'      => $data['name'],
            'email'     => $data['email'],
            'telephone' => $data['telephone'] ?? null,
            'password'  => $data['password'],
        ]);

        $user->forceFill(['email_verified_at' => now()])->save();
        $user->assignRole($data['role']);

        activity()
            ->causedBy($request->user())
            ->performedOn($user)
            ->log('a créé l\'utilisateur ' . $user->name . ' (' . $data['role'] . ')');

        return redirect()->route('admin.users.index')
            ->with('status', 'Utilisateur créé.');
    }

    public function show(User $user)
    {
        $user->load('roles')->loadCount(['signalements', 'commentaires']);

        return view('admin.users.show', compact('user'));
    }

    public function edit(User $user)
    {
        $user->load('roles');

        return view('admin.users.edit', [
            'user'  => $user,
            'roles' => self::ROLES,
        ]);
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name'      => ['required', 'string', 'max:255'],
            'email'     => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'telephone' => ['nullable', 'string', 'max:30'],
            'password'  => ['nullable', 'string', 'min:8'],
            'role'      => ['required', Rule::in(self::ROLES)],
        ]);

        if ($user->id === $request->user()->id && $data['role'] !== 'admin') {
            return back()
                ->withErrors(['role' => 'Vous ne pouvez pas retirer votre propre rôle admin.'])
                ->withInput();
        }

        $user->name = $data['name'];
        $user->email = $data['email'];
        $user->telephone = $data['telephone'] ?? null;

        if (! empty($data['password'])) {
            $user->password = $data['password'];
        }

        $user->save();
        $user->syncRoles($data['role']);

        activity()
            ->causedBy($request->user())
            ->performedOn($user)
            ->log('a modifié l\'utilisateur ' . $user->name);

        return redirect()->route('admin.users.index')
            ->with('status', 'Utilisateur modifié.');
    }

    public function ban(Request $request, User $user)
    {
        if ($user->id === $request->user()->id) {
            return back()->withErrors(['user' => 'Vous ne pouvez pas vous bannir vous-même.']);
        }

        $data = $request->validate([
            'ban_reason'   => ['nullable', 'string', 'max:500'],
            'banned_until' => ['nullable', 'date', 'after:now'],
        ]);

        $user->update([
            'is_banned'    => true,
            'ban_reason'   => $data['ban_reason'] ?? null,
            'banned_until' => $data['banned_until'] ?? null,
        ]);

        DB::table('sessions')->where('user_id', $user->id)->delete();

        activity()
            ->causedBy($request->user())
            ->performedOn($user)
            ->log('a banni l\'utilisateur ' . $user->name);

        return back()->with('status', 'Utilisateur banni.');
    }

    public function unban(Request $request, User $user)
    {
        $user->update([
            'is_banned'    => false,
            'ban_reason'   => null,
            'banned_until' => null,
        ]);

        activity()
            ->causedBy($request->user())
            ->performedOn($user)
            ->log('a débanni l\'utilisateur ' . $user->name);

        return back()->with('status', 'Utilisateur débanni.');
    }

    public function destroy(Request $request, User $user)
    {
        if ($user->id === $request->user()->id) {
            return back()->withErrors(['user' => 'Vous ne pouvez pas supprimer votre propre compte ici.']);
        }

        if ($user->signalements()->exists()) {
            return back()->withErrors([
                'user' => 'Impossible de supprimer « ' . $user->name . ' » : il a des signalements. Bannissez-le plutôt.',
            ]);
        }

        $nom = $user->name;
        $user->delete();

        activity()
            ->causedBy($request->user())
            ->log('a supprimé l\'utilisateur ' . $nom);

        return redirect()->route('admin.users.index')
            ->with('status', 'Utilisateur supprimé.');
    }
}