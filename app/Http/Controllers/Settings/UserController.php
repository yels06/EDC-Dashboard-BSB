<?php

namespace App\Http\Controllers\Settings;

use App\Http\Middleware\EnsureGlobalAdministrator;
use App\Http\Requests\Settings\FilterUsersRequest;
use App\Http\Requests\Settings\PasswordRequest;
use App\Http\Requests\Settings\StatusRequest;
use App\Http\Requests\Settings\UserRequest;
use App\Models\Branch;
use App\Models\User;
use App\Services\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class UserController
{
    public function __construct(private SettingsService $settings) {}

    public function index(FilterUsersRequest $request): View
    {
        if (! EnsureGlobalAdministrator::allows($request->user())) {
            return view('pages.pengaturan.index');
        }

        $filter = $request->validated();
        $query = User::with('roles')->orderBy('name')->orderBy('id');
        if (isset($filter['q'])) {
            $term = '%'.$filter['q'].'%';
            $query->where(fn ($q) => $q->where('name', 'like', $term)->orWhere('email', 'like', $term));
        }
        if (isset($filter['role'])) {
            $query->role($filter['role']);
        }
        if (isset($filter['status'])) {
            $query->where('is_active', $filter['status'] === 'aktif');
        }
        $accounts = $query->paginate(10)->appends($filter);
        $branches = Branch::whereIn('id', $accounts->pluck('branch_id')->filter())->pluck('name', 'id');

        return view('pages.pengaturan.index', compact('accounts', 'branches', 'filter'));
    }

    public function create(): View
    {
        return $this->form(new User());
    }

    public function edit(User $account): View
    {
        return $this->form($account);
    }

    private function form(User $account): View
    {
        $branches = Branch::orderBy('code')->get();

        return view('pages.pengaturan.user', compact('account', 'branches'));
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $this->settings->saveUser($request->user(), $request->validated());

        return to_route('pengaturan')->with('status', 'Akun aktif berhasil dibuat.');
    }

    public function update(UserRequest $request, User $account): RedirectResponse
    {
        $this->settings->saveUser($request->user(), $request->validated(), $account);

        return to_route('pengaturan')->with('status', 'Perubahan akun berhasil disimpan.');
    }

    public function status(StatusRequest $request, User $account): RedirectResponse
    {
        $active = $request->boolean('is_active');
        $this->settings->setActive($request->user(), $account, $active);

        return to_route('pengaturan')->with('status', $active ? 'Akun diaktifkan.' : 'Akun dinonaktifkan.');
    }

    public function password(PasswordRequest $request, User $account): RedirectResponse
    {
        $this->settings->resetPassword($request->user(), $account, $request->validated('password'));

        return to_route('pengaturan')->with('status', 'Kata sandi diperbarui. Pengguna perlu masuk kembali.');
    }
}
