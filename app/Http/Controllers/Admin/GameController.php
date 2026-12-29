<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\GameRequest;
use App\Models\Company;
use App\Models\Game;
use App\Models\Tag;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class GameController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:create games', only: ['create', 'store']),
            new Middleware('permission:edit games', only: ['edit', 'update']),
            new Middleware('permission:delete games', only: ['destroy']),
        ];
    }

    /**
     * Lists the games for admins, filtered by a search in title and developer and by tags.
     */
    public function index(Request $request): View
    {
        $query = Game::with(['tags', 'developer', 'publisher']);

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('title', 'like', '%' . $request->search . '%')
                    ->orWhereHas('developer', fn($q2) => $q2->where('name', 'like', '%' . $request->search . '%'));
            });
        }

        if ($request->has('tags')) {
            $query->whereHas('tags', function ($q) use ($request) {
                $q->whereIn('tags.id', (array) $request->tags);
            });
        }

        $games = $query->paginate(10)->withQueryString();
        $tags = Tag::all();

        return view('admin.games.index', compact('games', 'tags'));
    }

    public function create(): View
    {
        $tags = Tag::all();
        $companies = Company::orderBy('name')->get();

        return view('admin.games.create', compact('tags', 'companies'));
    }

    /**
     * Creates a game with its developer, publisher, thumbnail and tags.
     * Developer and publisher can be picked from the list or created on the fly.
     */
    public function store(GameRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $game = Game::create([
            'title' => $validated['title'],
            'developer_company_id' => $this->resolveCompanyId($request, 'developer'),
            'publisher_company_id' => $this->resolveCompanyId($request, 'publisher'),
        ]);

        if ($request->hasFile('thumbnail')) {
            $game->thumbnail = $request->file('thumbnail')->store('games', 'public');
            $game->save();
        }

        if ($request->has('tags')) {
            $game->tags()->sync($request->tags);
        }

        return redirect()->route('admin.games.index')
            ->with('success', __('games.messages.created'));
    }

    public function edit(Game $game): View
    {
        $tags = Tag::all();
        $companies = Company::orderBy('name')->get();

        return view('admin.games.edit', compact('game', 'tags', 'companies'));
    }

    /**
     * Saves a game. Developer and publisher can be picked from the list or created on the fly.
     */
    public function update(GameRequest $request, Game $game): RedirectResponse
    {
        $validated = $request->validated();

        $game->title = $validated['title'];
        $game->developer_company_id = $this->resolveCompanyId($request, 'developer');
        $game->publisher_company_id = $this->resolveCompanyId($request, 'publisher');

        if ($request->hasFile('thumbnail')) {
            $this->deleteFile($game->getRawOriginal('thumbnail'));
            $game->thumbnail = $request->file('thumbnail')->store('games', 'public');
        }

        $game->save();

        // The browser sends no tags at all when every box is unchecked.
        $game->tags()->sync($request->input('tags', []));

        return redirect()->route('admin.games.index')
            ->with('success', __('games.messages.updated'));
    }

    public function destroy(Game $game): RedirectResponse
    {
        $this->deleteFile($game->getRawOriginal('thumbnail'));
        $game->delete();

        return redirect()->route('admin.games.index')
            ->with('success', __('games.messages.deleted'));
    }

    /**
     * Finds the chosen developer or publisher, or creates it if the admin entered a new one.
     * Saves an uploaded logo for it either way, and returns its ID.
     *
     * @param  Request  $request
     * @param  string  $prefix  developer or publisher, the prefix of the form fields.
     */
    private function resolveCompanyId(Request $request, string $prefix): int
    {
        $mode = $request->input($prefix . '_mode');
        $imageField = $prefix . '_image';

        if ($mode === 'new') {
            $company = Company::firstOrCreate(['name' => $request->input($prefix . '_name')]);

            if ($request->hasFile($imageField)) {
                $company->image = $request->file($imageField)->store('companies', 'public');
                $company->save();
            }

            return $company->id;
        }

        $company = Company::findOrFail($request->input($prefix . '_existing_id'));

        if ($request->hasFile($imageField)) {
            $this->deleteFile($company->getRawOriginal('image'));
            $company->image = $request->file($imageField)->store('companies', 'public');
            $company->save();
        }

        return $company->id;
    }

    private function deleteFile(?string $path): void
    {
        if ($path) {
            Storage::disk('public')->delete($path);
        }
    }
}
