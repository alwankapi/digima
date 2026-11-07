<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\ActivityLog;
use App\Models\Campus;
use App\Models\User;
use App\UserRole;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class UserManagementController extends Controller
{
    public function index(Request $request): View
    {
        $query = User::query()->whereNull('archived_at')->with('campuses')->orderBy('name');
        $search = trim($request->string('search')->toString());
        $role = UserRole::tryFrom($request->string('role')->toString());
        $campusId = $request->integer('campus');
        $affiliation = $request->string('affiliation')->toString();
        if ($search !== '') {
            $query->where(fn ($builder) => $builder->whereLike('name', "%{$search}%")->orWhereLike('email', "%{$search}%"));
        }
        if ($role !== null) {
            $query->where('role', $role);
        }
        if ($campusId > 0) {
            $query->whereHas('campuses', fn ($builder) => $builder->whereKey($campusId));
        }
        if ($affiliation === 'Rankpillar') {
            $query->where('affiliation', $affiliation);
        }

        return view('users.index', ['title' => 'User Management', 'page' => 'users', 'users' => $query->paginate(12)->withQueryString(), 'campuses' => Campus::orderBy('code')->get(), 'counts' => User::query()->whereNull('archived_at')->selectRaw('role, count(*) as aggregate')->groupBy('role')->pluck('aggregate', 'role')]);
    }

    public function create(): View
    {
        return $this->form(new User(['is_active' => true]), 'Tambah Pengguna');
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $user = User::create(collect($data)->only(['name', 'email', 'password'])->all());
        $this->saveAccess($user, $data);
        $this->log($request, 'created', $user, ['role' => $user->role?->value]);

        return redirect()->route('users.index')->with('success', 'Pengguna berhasil ditambahkan.');
    }

    public function show(User $user): View
    {
        $user->load('campuses');

        return view('users.show', ['title' => 'Detail Pengguna', 'page' => 'users', 'managedUser' => $user]);
    }

    public function edit(User $user): View
    {
        $user->load('campuses');

        return $this->form($user, 'Edit Pengguna');
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        abort_if($user->archived_at !== null, 422, 'Akun sudah diarsipkan.');
        $data = $request->validated();
        $user->fill(collect($data)->only(['name', 'email'])->all());
        if ($data['password'] ?? null) {
            $user->password = $data['password'];
        }
        $this->saveAccess($user, $data);
        $this->log($request, 'updated', $user, ['role' => $user->role?->value]);

        return redirect()->route('users.show', $user)->with('success', 'Pengguna berhasil diperbarui.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        abort_if($user->id === $request->user()->id, 422, 'Akun sendiri tidak dapat diarsipkan.');
        DB::transaction(function () use ($request, $user): void {
            $locked = User::query()->lockForUpdate()->findOrFail($user->id);
            if ($locked->archived_at === null) {
                $locked->forceFill(['archived_at' => now(), 'is_active' => false, 'remember_token' => null])->save();
                $this->log($request, 'archived', $locked, ['role' => $locked->role?->value]);
            }
        });

        return redirect()->route('users.index')->with('success', 'Pengguna diarsipkan. Konten dan riwayat tetap tersimpan.');
    }

    private function form(User $user, string $title): View
    {
        return view('users.form', ['title' => $title, 'page' => 'users', 'managedUser' => $user, 'campuses' => Campus::orderBy('code')->get(), 'roles' => UserRole::cases()]);
    }

    /** @param array<string, mixed> $data */
    private function saveAccess(User $user, array $data): void
    {
        $user->forceFill(['role' => $data['role'], 'is_active' => $data['is_active'], 'affiliation' => in_array($data['role'], [UserRole::ContentPlanner->value, UserRole::Editor->value], true) ? ($data['affiliation'] ?? null) : null])->save();
        $user->campuses()->sync($data['role'] === UserRole::AdminSocialMedia->value && isset($data['campus']) ? [$data['campus']] : []);
    }

    /** @param array<string, mixed> $properties */
    private function log(Request $request, string $action, User $user, array $properties): void
    {
        ActivityLog::create(['actor_id' => $request->user()->id, 'action' => $action, 'subject_type' => 'user', 'subject_id' => $user->id, 'properties' => $properties]);
    }
}
