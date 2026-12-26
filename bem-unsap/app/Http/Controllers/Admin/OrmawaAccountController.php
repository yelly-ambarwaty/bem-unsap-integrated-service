<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RoleName;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreOrmawaAccountRequest;
use App\Http\Requests\Admin\UpdateOrmawaAccountRequest;
use App\Http\Requests\Admin\UpdateOrmawaPasswordRequest;
use App\Models\Role;
use App\Models\SuratOrmawa;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class OrmawaAccountController extends Controller
{
    /**
     * Display searchable, filterable list of Pengurus Ormawa accounts.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', User::class);

        $ormawaRole = $this->resolveOrmawaRole();
        $search = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');

        $accounts = User::query()
            ->where('id_role', $ormawaRole->id_role)
            ->select('users.*')
            ->selectSub(
                SuratOrmawa::query()
                    ->selectRaw('COUNT(*)')
                    ->whereColumn('surat_ormawa.id_user', 'users.id_user'),
                'surat_count'
            )
            ->when($status === 'active', fn ($q) => $q->where('is_active', true))
            ->when($status === 'inactive', fn ($q) => $q->where('is_active', false))
            ->when($search !== '', function ($q) use ($search): void {
                $like = '%' . $search . '%';
                $q->where(function ($sub) use ($like): void {
                    $sub->where('nama_lengkap', 'like', $like)
                        ->orWhere('asal_organisasi', 'like', $like)
                        ->orWhere('email', 'like', $like);
                });
            })
            ->orderByDesc('is_active')
            ->orderBy('asal_organisasi')
            ->orderByDesc('id_user')
            ->paginate(10)
            ->withQueryString();

        return view('admin.akun.index', [
            'accounts' => $accounts,
            'search' => $search,
            'status' => $status,
        ]);
    }

    /**
     * Render create form for a new Ormawa account.
     */
    public function create(): View
    {
        Gate::authorize('create', User::class);

        return view('admin.akun.create');
    }

    /**
     * Store a new Ormawa account using the authoritative database Ormawa role.
     */
    public function store(StoreOrmawaAccountRequest $request): RedirectResponse
    {
        Gate::authorize('create', User::class);

        $ormawaRole = $this->resolveOrmawaRole();
        $validated = $request->validated();

        User::query()->create([
            'id_role' => $ormawaRole->id_role,
            'nama_lengkap' => $validated['nama_lengkap'],
            'asal_organisasi' => $validated['asal_organisasi'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()
            ->route('admin.akun.index')
            ->with('status', 'Akun Ormawa baru berhasil dibuat.');
    }

    /**
     * Render edit form for an existing Ormawa account.
     */
    public function edit(User $user): View
    {
        Gate::authorize('update', $user);

        $letterCount = SuratOrmawa::query()
            ->where('id_user', $user->id_user)
            ->count();

        return view('admin.akun.edit', [
            'account' => $user,
            'letterCount' => $letterCount,
        ]);
    }

    /**
     * Update Ormawa profile attributes without changing password or role.
     */
    public function update(UpdateOrmawaAccountRequest $request, User $user): RedirectResponse
    {
        Gate::authorize('update', $user);

        $validated = $request->validated();

        $user->update([
            'nama_lengkap' => $validated['nama_lengkap'],
            'asal_organisasi' => $validated['asal_organisasi'],
            'email' => $validated['email'],
            'is_active' => $request->boolean('is_active', (bool) $user->is_active),
        ]);

        return redirect()
            ->route('admin.akun.edit', $user)
            ->with('status', 'Data profil akun Ormawa berhasil diperbarui.');
    }

    /**
     * Explicitly reset an Ormawa account password.
     */
    public function updatePassword(UpdateOrmawaPasswordRequest $request, User $user): RedirectResponse
    {
        Gate::authorize('updatePassword', $user);

        $user->update([
            'password' => $request->validated('password'),
        ]);

        return redirect()
            ->route('admin.akun.edit', $user)
            ->with('status', 'Kata sandi akun Ormawa berhasil diperbarui.');
    }

    /**
     * Toggle active/inactive login eligibility while preserving all historical data.
     */
    public function toggleActive(User $user): RedirectResponse
    {
        Gate::authorize('toggleActive', $user);

        $nextActive = ! (bool) $user->is_active;
        $user->update(['is_active' => $nextActive]);

        return back()->with(
            'status',
            $nextActive
                ? 'Akun Ormawa diaktifkan kembali.'
                : 'Akun Ormawa dinonaktifkan. Seluruh riwayat E-Surat tetap tersimpan.'
        );
    }

    private function resolveOrmawaRole(): Role
    {
        return Role::query()
            ->where('nama_role', RoleName::ORMAWA->value)
            ->firstOrFail();
    }
}
