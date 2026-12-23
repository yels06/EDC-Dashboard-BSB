<?php

namespace App\Http\Controllers\Settings;

use App\Http\Requests\Settings\BranchRequest;
use App\Models\Branch;
use App\Services\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BranchController
{
    public function __construct(private SettingsService $settings) {}

    public function index(): View
    {
        $branches = Branch::withUsage()->orderBy('code')->paginate(10);

        return view('pages.pengaturan.branches', compact('branches'));
    }

    public function create(): View
    {
        return view('pages.pengaturan.branch', ['branch' => new Branch()]);
    }

    public function edit(string $branch): View
    {
        $branch = Branch::withUsage()->findOrFail($branch);

        return view('pages.pengaturan.branch', compact('branch'));
    }

    public function store(BranchRequest $request): RedirectResponse
    {
        $this->settings->saveBranch($request->user(), $request->validated());

        return to_route('pengaturan.cabang.index')->with('status', 'Cabang berhasil ditambahkan.');
    }

    public function update(BranchRequest $request, Branch $branch): RedirectResponse
    {
        $this->settings->saveBranch($request->user(), $request->validated(), $branch);

        return to_route('pengaturan.cabang.index')->with('status', 'Perubahan cabang berhasil disimpan.');
    }

    public function destroy(Request $request, Branch $branch): RedirectResponse
    {
        $code = $request->input('confirm_code');
        $this->settings->deleteBranch($request->user(), $branch, is_string($code) ? $code : null);

        return to_route('pengaturan.cabang.index')->with('status', 'Cabang berhasil dihapus.');
    }
}
