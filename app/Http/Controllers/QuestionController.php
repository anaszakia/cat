<?php

namespace App\Http\Controllers;

use App\Models\Question;
use App\Models\QuestionPackage;
use App\Services\QuestionWorkbookImporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class QuestionController extends Controller
{
    public function downloadTemplate(): BinaryFileResponse
    {
        $path = resource_path('templates/Template_Kosong_Import_Soal_CBT.xlsx');
        abort_unless(is_file($path), 404);

        return response()->download($path, 'Template_Import_Soal_CBT.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function importExcel(
        Request $request,
        QuestionPackage $questionPackage,
        QuestionWorkbookImporter $importer,
    ): RedirectResponse {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx', 'extensions:xlsx', 'max:10240'],
        ]);

        $file = $request->file('file');
        if (! $file instanceof UploadedFile) {
            throw ValidationException::withMessages([
                'file' => 'File Excel wajib diunggah.',
            ]);
        }

        $importedCount = $importer->import($questionPackage, $file);

        activity()
            ->causedBy($request->user())
            ->performedOn($questionPackage)
            ->log("Mengimpor {$importedCount} soal ke paket: ".$questionPackage->name);

        return back()->with('success', "{$importedCount} soal berhasil diimpor.");
    }

    public function store(Request $request, QuestionPackage $questionPackage): RedirectResponse
    {
        $validated = $this->validatedQuestion($request);

        $question = DB::transaction(function () use ($questionPackage, $validated): Question {
            $question = $questionPackage->questions()->create([
                'content' => $validated['content'],
                'points' => $validated['points'],
                'position' => $questionPackage->questions()->max('position') + 1,
            ]);

            $question->options()->createMany($this->optionsForPersistence($validated['options']));

            return $question;
        });

        activity()
            ->causedBy($request->user())
            ->performedOn($question)
            ->log('Menambahkan soal ke paket: '.$questionPackage->name);

        return back()->with('success', 'Soal berhasil ditambahkan.');
    }

    public function update(
        Request $request,
        QuestionPackage $questionPackage,
        Question $question,
    ): RedirectResponse {
        abort_unless($question->question_package_id === $questionPackage->id, 404);

        $validated = $this->validatedQuestion($request);

        DB::transaction(function () use ($question, $validated): void {
            $question->update([
                'content' => $validated['content'],
                'points' => $validated['points'],
            ]);

            $question->options()->delete();
            $question->options()->createMany($this->optionsForPersistence($validated['options']));
        });

        activity()
            ->causedBy($request->user())
            ->performedOn($question)
            ->log('Memperbarui soal: '.$question->content);

        return back()->with('success', 'Soal berhasil diperbarui.');
    }

    public function destroy(
        Request $request,
        QuestionPackage $questionPackage,
        Question $question,
    ): RedirectResponse {
        abort_unless($question->question_package_id === $questionPackage->id, 404);

        $question->delete();

        activity()
            ->causedBy($request->user())
            ->performedOn($question)
            ->log('Mengarsipkan soal dari paket: '.$questionPackage->name);

        return back()->with('success', 'Soal berhasil dihapus dari paket.');
    }

    /**
     * @return array{
     *     content: string,
     *     points: numeric-string|int|float,
     *     options: list<array{content: string, is_correct: bool}>
     * }
     */
    private function validatedQuestion(Request $request): array
    {
        $validated = $request->validate([
            'content' => ['required', 'string', 'max:10000'],
            'points' => ['required', 'numeric', 'gt:0', 'lte:1000'],
            'options' => ['required', 'array', 'min:2', 'max:8'],
            'options.*.content' => ['required', 'string', 'max:1000'],
            'options.*.is_correct' => ['required', 'boolean'],
        ]);

        $correctAnswers = 0;
        foreach ($validated['options'] as $option) {
            if ((bool) $option['is_correct']) {
                $correctAnswers++;
            }
        }

        if ($correctAnswers !== 1) {
            throw ValidationException::withMessages([
                'options' => 'Setiap soal harus memiliki tepat satu jawaban benar.',
            ]);
        }

        return $validated;
    }

    /**
     * @param  list<array{content: string, is_correct: bool}>  $options
     * @return list<array{content: string, is_correct: bool, position: int}>
     */
    private function optionsForPersistence(array $options): array
    {
        $persistedOptions = [];
        foreach ($options as $position => $option) {
            $persistedOptions[] = [
                'content' => $option['content'],
                'is_correct' => $option['is_correct'],
                'position' => $position,
            ];
        }

        return $persistedOptions;
    }
}
