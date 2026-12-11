<?php

declare(strict_types=1);

namespace App\Domain\Gateway\Controllers;

use App\Http\Controllers\Controller;
use App\Domain\Gateway\Models\Domain;
use App\Domain\Gateway\Models\WorkSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use App\Domain\Gateway\Support\WorkSessionHelper;
use Illuminate\View\View;

final class WorkSessionController extends Controller
{
    public function index(Request $request): View
    {
        $domainFilter = $request->query('domain_id');
        $query = WorkSession::with('domain')->orderByDesc('id');
        if ($domainFilter !== null && $domainFilter !== '') {
            $query->where('domain_id', (int)$domainFilter);
        }

        $sessions = $query->get();
        $domains = Domain::orderBy('name')->get(['id', 'name', 'slug']);
        $liveSnapshot = WorkSessionHelper::captureLiveSnapshot();
        $italianNow = WorkSessionHelper::formatItalianDateTime(now()->timezone('Europe/Rome'));

        return view('work-sessions.index', compact('sessions', 'domains', 'liveSnapshot', 'italianNow', 'domainFilter'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:180',
            'domain_id' => 'nullable|integer|exists:domains,id',
            'category' => 'required|string|max:40',
            'done_summary' => 'required|string',
            'todo_summary' => 'nullable|string',
            'architectural_notes' => 'nullable|string',
        ]);

        $session = WorkSessionHelper::createAndExport($validated, $request->boolean('git_pushed'), $request->boolean('ai_assisted', true), $request->boolean('push_now'));

        return redirect()->route('work-sessions.index')->with('success', "Sessione salvata e scritta su docs/sessioni/{$session->markdown_filename}");
    }

    public function aiDraft(Request $request): JsonResponse
    {
        return response()->json(WorkSessionHelper::generateAiDraft());
    }
}
