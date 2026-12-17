<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\FieldReport;
use App\Models\User;
use App\Notifications\QueuedUserInviteNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class UserManagementController extends Controller
{
    public function index(): View
    {
        $users = User::withTrashed()->orderBy('id')->get();

        return view('users.index', compact('users'));
    }

    public function create(): View
    {
        $roles = Role::orderBy('name')->pluck('name')->all();

        return view('users.create', compact('roles'));
    }

    public function store(Request $request): RedirectResponse
    {
        $roleNames = Role::orderBy('name')->pluck('name')->all();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->whereNull('deleted_at')],
            'phone' => ['nullable', 'string', 'max:30'],
            'role' => ['required', Rule::in($roleNames)],
            'setup_mode' => ['required', 'in:password,invite'],
            'password' => ['required_if:setup_mode,password', 'nullable', 'string', 'min:8', 'confirmed'],
        ], [
            'name.required' => 'Le nom est requis.',
            'email.required' => 'L\'adresse email est requise.',
            'email.email' => 'Veuillez saisir une adresse email valide.',
            'email.unique' => 'Cette adresse email est déjà utilisée.',
            'role.required' => 'Le rôle est requis.',
            'password.required_if' => 'Le mot de passe est requis.',
            'password.min' => 'Le mot de passe doit contenir au moins 8 caractères.',
            'password.confirmed' => 'La confirmation du mot de passe ne correspond pas.',
        ]);

        $isInvite = $validated['setup_mode'] === 'invite';

        // Free up the email if an archived (soft-deleted) user previously held it
        $archived = User::onlyTrashed()->where('email', $validated['email'])->first();
        if ($archived) {
            $archived->email = 'archived_' . $archived->id . '_' . $archived->email;
            $archived->save();
        }

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'role' => $validated['role'],
            'status' => User::STATUS_ACTIVE,
            'password' => $isInvite ? Str::random(32) : $validated['password'],
        ]);
        $user->syncRoles([$user->role]);

        if ($isInvite) {
            $token = Password::createToken($user);
            $user->notify(new QueuedUserInviteNotification($token));
        }

        $msg = $isInvite
            ? 'Utilisateur créé et email d\'invitation mis en file d\'attente.'
            : 'Utilisateur créé avec succès.';

        return redirect()->route('users.index')
            ->with('success', $msg);
    }

    public function edit(User $user): View
    {
        $roles = Role::orderBy('name')->pluck('name')->all();

        return view('users.edit', compact('user', 'roles'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $roleNames = Role::orderBy('name')->pluck('name')->all();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'role' => ['required', Rule::in($roleNames)],
        ], [
            'name.required' => 'Le nom est requis.',
            'email.required' => 'L\'adresse email est requise.',
            'email.email' => 'Veuillez saisir une adresse email valide.',
            'email.unique' => 'Cette adresse email est déjà utilisée.',
            'role.required' => 'Le rôle est requis.',
        ]);

        $user->update($validated);
        $user->syncRoles([$user->role]);

        return redirect()->route('users.index')
            ->with('success', 'Utilisateur mis à jour avec succès.');
    }

    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->withErrors(['status' => 'Vous ne pouvez pas désactiver votre propre compte.']);
        }

        $newStatus = $user->isActive() ? User::STATUS_INACTIVE : User::STATUS_ACTIVE;
        $user->status = $newStatus;
        $user->save();

        if ($newStatus === User::STATUS_INACTIVE) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }

        $message = $newStatus === User::STATUS_ACTIVE
            ? 'Utilisateur réactivé avec succès.'
            : 'Utilisateur désactivé et sessions révoquées.';

        return redirect()->route('users.index')->with('success', $message);
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'password.required' => 'Le nouveau mot de passe est requis.',
            'password.min' => 'Le mot de passe doit contenir au moins 8 caractères.',
            'password.confirmed' => 'La confirmation du mot de passe ne correspond pas.',
        ]);

        $user->password = $validated['password'];
        $user->failed_login_attempts = 0;
        $user->locked_until = null;
        $user->save();

        return redirect()->route('users.edit', $user)
            ->with('success', 'Mot de passe réinitialisé avec succès.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->withErrors(['delete' => 'Vous ne pouvez pas supprimer votre propre compte.']);
        }

        DB::table('sessions')->where('user_id', $user->id)->delete();

        $hasData = FieldReport::where('employee_id', $user->id)->exists()
            || Client::where('assigned_agent_id', $user->id)->exists();

        if ($hasData) {
            $user->status = User::STATUS_INACTIVE;
            $user->save();
            $user->delete();

            return redirect()->route('users.index')
                ->with('success', 'Utilisateur archivé (conservé pour l\'historique des rapports et clients).');
        }

        $user->forceDelete();

        return redirect()->route('users.index')
            ->with('success', 'Utilisateur supprimé avec succès.');
    }

    public function restore(int $id): RedirectResponse
    {
        $user = User::onlyTrashed()->findOrFail($id);

        if (User::where('email', $user->email)->exists()) {
            return back()->withErrors(['restore' => 'Impossible de restaurer : un autre compte actif utilise déjà cet email.']);
        }

        $user->restore();
        $user->status = User::STATUS_ACTIVE;
        $user->save();

        return redirect()->route('users.index')
            ->with('success', 'Utilisateur restauré et réactivé.');
    }
}
