<?php

namespace App\Http\Controllers;

use App\Models\QuestionPackage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class QuestionPackageController extends Controller
{
    public function index(Request $request): Response
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
        ]);

        $packages = QuestionPackage::query()
            ->withCount(['questions', 'exams'])
            ->when($validated['search'] ?? null, function ($query, string $search): void {
                $query->where('name', 'like', "%{$search}%");
            })
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('question-packages/Index', [
            'packages' => $packages,
            'filters' => [
                'search' => $validated['search'] ?? null,
            ],
        ]);
    }

    public function show(QuestionPackage $questionPackage): Response
    {
        $questionPackage->load([
            'questions.options' => fn ($query) => $query->orderBy('position')->orderBy('id'),
        ]);

        return Inertia::render('question-packages/Show', [
            'package' => $questionPackage,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
        ]);

        $package = QuestionPackage::query()->create($validated);

        activity()
            ->causedBy($request->user())
            ->performedOn($package)
            ->log('Membuat paket soal: '.$package->name);

        return back()->with('success', 'Paket soal berhasil dibuat.');
    }

    public function update(Request $request, QuestionPackage $questionPackage): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
        ]);

        $questionPackage->update($validated);

        activity()
            ->causedBy($request->user())
            ->performedOn($questionPackage)
            ->log('Memperbarui paket soal: '.$questionPackage->name);

        return back()->with('success', 'Paket soal berhasil diperbarui.');
    }

    public function destroy(Request $request, QuestionPackage $questionPackage): RedirectResponse
    {
        if ($questionPackage->exams()->exists()) {
            return back()->withErrors([
                'message' => 'Paket soal yang sudah digunakan pada ujian tidak dapat dihapus.',
            ]);
        }

        $packageName = $questionPackage->name;
        $questionPackage->delete();

        activity()
            ->causedBy($request->user())
            ->log('Menghapus paket soal: '.$packageName);

        return back()->with('success', 'Paket soal berhasil dihapus.');
    }
}
