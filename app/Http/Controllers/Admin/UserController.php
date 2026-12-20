<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\AccountInvitation;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'role' => ['nullable', Rule::enum(Role::class)],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $users = User::query()
            ->when($filters['role'] ?? null, fn ($query, $role) => $query->where('role', $role))
            ->when($filters['q'] ?? null, fn ($query, $search) => $query->where(fn ($inner) => $inner
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('language_pairs', 'like', "%{$search}%")))
            ->orderBy('name')
            ->paginate(50)
            ->withQueryString();

        return view('admin.users.index', ['users' => $users, 'filters' => $filters]);
    }

    public function create(): View
    {
        return view('admin.users.form', ['user' => new User(['role' => Role::Linguist, 'is_active' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validated($request);

        $user = User::create([...$validated, 'password' => Str::random(40), 'is_active' => true]);
        ActivityLogger::log('user_created', "Created account for {$user->name} ({$user->role->label()})");

        if ($request->boolean('send_invite', true)) {
            $this->sendInvitation($user);
        }

        return redirect()->route('admin.users.index')->with('status', "Account created for {$user->name}.");
    }

    public function edit(User $user): View
    {
        return view('admin.users.form', ['user' => $user]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $this->validated($request, $user);
        $validated['is_active'] = $request->boolean('is_active');

        if ($user->is($request->user())) {
            $validated['is_active'] = true;
            $validated['role'] = $user->role->value;
        }

        $user->update($validated);
        ActivityLogger::log('user_updated', "Updated account for {$user->name}");

        return redirect()->route('admin.users.index')->with('status', "Saved {$user->name}.");
    }

    public function invite(User $user): RedirectResponse
    {
        $this->sendInvitation($user);

        return back()->with('status', "Invitation sent to {$user->email}.");
    }

    /**
     * Import linguists from a CSV with the columns name, email, language_pairs.
     */
    public function import(Request $request): RedirectResponse
    {
        $request->validate(['csv' => ['required', 'file', 'mimes:csv,txt', 'max:2048']]);

        $handle = fopen($request->file('csv')->getRealPath(), 'r');
        $header = array_map(fn ($column) => Str::snake(trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $column))), fgetcsv($handle) ?: []);
        $created = 0;
        $skipped = [];
        $line = 1;

        while (($row = fgetcsv($handle)) !== false) {
            $line++;

            if (count($row) !== count($header)) {
                $skipped[] = "line {$line}";

                continue;
            }

            $data = array_combine($header, array_map('trim', $row));
            $email = Str::lower($data['email'] ?? '');

            if (! filter_var($email, FILTER_VALIDATE_EMAIL) || empty($data['name']) || User::where('email', $email)->exists()) {
                $skipped[] = "line {$line}";

                continue;
            }

            $user = User::create([
                'name' => $data['name'],
                'email' => $email,
                'language_pairs' => $data['language_pairs'] ?? null,
                'role' => Role::Linguist,
                'password' => Str::random(40),
                'is_active' => true,
            ]);

            if ($request->boolean('send_invites')) {
                $this->sendInvitation($user);
            }

            $created++;
        }

        fclose($handle);
        ActivityLogger::log('users_imported', "Imported {$created} linguists from CSV");

        $message = "Imported {$created} linguists.";
        if ($skipped !== []) {
            $message .= ' Skipped (invalid or already exists): '.implode(', ', array_slice($skipped, 0, 20)).(count($skipped) > 20 ? '…' : '');
        }

        return redirect()->route('admin.users.index')->with('status', $message);
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?User $user = null): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:200'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user?->id)],
            'role' => ['required', Rule::enum(Role::class)],
            'language_pairs' => ['nullable', 'string', 'max:500'],
        ]);
        $validated['email'] = Str::lower($validated['email']);

        return $validated;
    }

    private function sendInvitation(User $user): void
    {
        $user->notify(new AccountInvitation(Password::createToken($user)));
        ActivityLogger::log('invite_sent', "Sent sign-in invitation to {$user->email}");
    }
}
