<?php

namespace App\Http\Controllers;

use App\Exports\ClientsExcelExport;
use App\Models\Client;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ClientController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $query = Client::query()
            ->with('assignedAgent')
            ->withCount('meetings');

        if (! $user->hasRole(User::ROLE_ADMIN)) {
            $query->where('assigned_agent_id', $user->id);
        }

        if ($search = trim((string) $request->input('q'))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('city', 'like', "%{$search}%")
                    ->orWhere('contact_name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $status = $request->input('status');
        if ($status && in_array($status, Client::STATUSES, true)) {
            $query->where('status', $status);
        } else {
            $query->where('status', '!=', Client::STATUS_INACTIF);
        }

        if ($type = $request->input('client_type')) {
            $query->where('client_type', $type);
        }

        if ($user->hasRole(User::ROLE_ADMIN) && ($agentId = $request->input('agent_id'))) {
            $query->where('assigned_agent_id', $agentId);
        }

        $clients = $query->orderByDesc('id')->paginate(15)->withQueryString();

        $agents = User::whereIn('role', [User::ROLE_ADMIN, User::ROLE_COMMERCIALE])
            ->orderBy('name')
            ->get();

        $statuses = Client::STATUSES;
        $types = Client::TYPES;

        return view('clients.index', compact('clients', 'agents', 'statuses', 'types'));
    }

    public function export(Request $request, ClientsExcelExport $exporter): StreamedResponse
    {
        return $exporter->download($request);
    }

    public function create(): View
    {
        $agents = User::whereIn('role', [User::ROLE_ADMIN, User::ROLE_COMMERCIALE])
            ->where('status', User::STATUS_ACTIVE)
            ->orderBy('name')
            ->get();
        $statuses = Client::STATUSES;
        $types = Client::TYPES;

        return view('clients.create', compact('agents', 'statuses', 'types'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateClient($request);
        $validated['assigned_agent_id'] = $request->user()->id;
        $client = Client::create($validated);

        return redirect()->route('clients.show', $client)
            ->with('success', 'Client créé avec succès.');
    }

    public function show(Request $request, Client $client): View
    {
        if (! $request->user()->hasRole(User::ROLE_ADMIN) && $client->assigned_agent_id !== $request->user()->id) {
            abort(403, 'Accès refusé.');
        }

        $client->load(['assignedAgent', 'meetings.report.employee', 'reminders']);

        return view('clients.show', compact('client'));
    }

    public function edit(Request $request, Client $client): View
    {
        if (! $request->user()->hasRole(User::ROLE_ADMIN) && $client->assigned_agent_id !== $request->user()->id) {
            abort(403, 'Accès refusé.');
        }

        $agents = User::whereIn('role', [User::ROLE_ADMIN, User::ROLE_COMMERCIALE])
            ->orderBy('name')
            ->get();
        $statuses = Client::STATUSES;
        $types = Client::TYPES;

        return view('clients.edit', compact('client', 'agents', 'statuses', 'types'));
    }

    public function update(Request $request, Client $client): RedirectResponse
    {
        if (! $request->user()->hasRole(User::ROLE_ADMIN) && $client->assigned_agent_id !== $request->user()->id) {
            abort(403, 'Accès refusé.');
        }

        $validated = $this->validateClient($request);
        if (! $request->user()->hasRole(User::ROLE_ADMIN)) {
            $validated['assigned_agent_id'] = $request->user()->id;
        }
        $client->update($validated);

        return redirect()->route('clients.show', $client)
            ->with('success', 'Client mis à jour avec succès.');
    }

    public function toggleStatus(Client $client): RedirectResponse
    {
        $client->status = $client->isActive() ? Client::STATUS_INACTIF : Client::STATUS_ACTIF;
        $client->save();

        $msg = $client->isActive() ? 'Client réactivé.' : 'Client désactivé.';

        return redirect()->route('clients.index')->with('success', $msg);
    }

    public function destroy(Client $client): RedirectResponse
    {
        try {
            $client->delete();
        } catch (QueryException) {
            return back()->withErrors(['delete' => 'Impossible de supprimer ce client car il est lié à des rendez-vous. Désactivez-le à la place.']);
        }

        return redirect()->route('clients.index')
            ->with('success', 'Client supprimé avec succès.');
    }

    private function validateClient(Request $request): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'client_type' => ['required', Rule::in(Client::TYPES)],
            'city' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'stars' => ['nullable', 'integer', 'min:1', 'max:5'],
            'rooms_count' => ['nullable', 'integer', 'min:1'],
            'contact_name' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'assigned_agent_id' => ['nullable', 'exists:users,id'],
            'status' => ['required', Rule::in(Client::STATUSES)],
            'notes' => ['nullable', 'string'],
        ], [
            'name.required' => 'Le nom du client est requis.',
            'city.required' => 'La ville est requise.',
            'email.email' => 'Veuillez saisir une adresse email valide.',
            'status.required' => 'Le statut est requis.',
        ]);

        $validated['has_pool'] = $request->boolean('has_pool');
        $validated['has_restaurant'] = $request->boolean('has_restaurant');
        $validated['has_event_hall'] = $request->boolean('has_event_hall');

        return $validated;
    }
}
