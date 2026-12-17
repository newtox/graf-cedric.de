<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CompanyRequest;
use App\Models\Company;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class CompanyController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view companies', only: ['index']),
            new Middleware('permission:create companies', only: ['create', 'store']),
            new Middleware('permission:edit companies', only: ['edit', 'update']),
            new Middleware('permission:delete companies', only: ['destroy']),
        ];
    }

    public function index(Request $request): View
    {
        $query = Company::withCount(['gamesAsDeveloper', 'gamesAsPublisher']);

        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        $companies = $query->orderBy('name')->paginate(15)->withQueryString();

        return view('admin.companies.index', compact('companies'));
    }

    public function create(): View
    {
        return view('admin.companies.create');
    }

    public function store(CompanyRequest $request): RedirectResponse
    {
        $data = $request->validated();

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('companies', 'public');
        }

        Company::create($data);

        return redirect()->route('admin.companies.index')
            ->with('success', __('companies.messages.created'));
    }

    public function edit(Company $company): View
    {
        return view('admin.companies.edit', compact('company'));
    }

    /**
     * Saves the company and replaces the old logo if a new one was uploaded.
     */
    public function update(CompanyRequest $request, Company $company): RedirectResponse
    {
        $data = $request->validated();

        if ($request->hasFile('image')) {
            if ($company->getRawOriginal('image')) {
                Storage::disk('public')->delete($company->getRawOriginal('image'));
            }
            $data['image'] = $request->file('image')->store('companies', 'public');
        }

        $company->update($data);

        return redirect()->route('admin.companies.index')
            ->with('success', __('companies.messages.updated'));
    }

    /**
     * Deletes the company and its logo.
     */
    public function destroy(Company $company): RedirectResponse
    {
        if ($company->getRawOriginal('image')) {
            Storage::disk('public')->delete($company->getRawOriginal('image'));
        }

        $company->delete();

        return redirect()->route('admin.companies.index')
            ->with('success', __('companies.messages.deleted'));
    }
}
