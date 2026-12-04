<?php

use App\Models\Permission;
use App\Models\Question;
use App\Models\QuestionPackage;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

it('imports workbook rows and maps the answer key to the correct option', function () {
    $admin = User::factory()->create();
    $admin->givePermissionTo(
        Permission::findOrCreate('question-packages.view', 'web'),
        Permission::findOrCreate('question-packages.create', 'web'),
    );
    $package = QuestionPackage::factory()->create();
    $file = questionWorkbookImportUpload([
        [1, 'Bab 1', 'HOTS - Analisis', 'Pertanyaan contoh?', 'Opsi A', 'Opsi B', 'Opsi C', 'Opsi D', 'Opsi E', 'C', 5, 'Pembahasan contoh.'],
    ]);

    $response = $this->actingAs($admin)
        ->post(route('question-packages.questions.import', $package), ['file' => $file]);

    $response->assertRedirect()
        ->assertSessionHas('success', '1 soal berhasil diimpor.');
    $this->assertDatabaseHas('questions', [
        'question_package_id' => $package->id,
        'no_soal' => 1,
        'kode_bab' => 'Bab 1',
        'level_kognitif' => 'HOTS - Analisis',
        'content' => 'Pertanyaan contoh?',
        'points' => 5,
        'pembahasan' => 'Pembahasan contoh.',
    ]);

    $question = Question::query()->where('question_package_id', $package->id)->firstOrFail();
    $this->assertDatabaseHas('question_options', [
        'question_id' => $question->id,
        'content' => 'Opsi C',
        'is_correct' => true,
        'position' => 2,
    ]);
    $this->assertDatabaseCount('question_options', 5);
});

it('rejects invalid rows without partially importing the workbook', function () {
    $admin = User::factory()->create();
    $admin->givePermissionTo(
        Permission::findOrCreate('question-packages.view', 'web'),
        Permission::findOrCreate('question-packages.create', 'web'),
    );
    $package = QuestionPackage::factory()->create();
    $file = questionWorkbookImportUpload([
        [1, 'Bab 1', 'HOTS - Analisis', 'Pertanyaan valid?', 'Opsi A', 'Opsi B', 'Opsi C', 'Opsi D', 'Opsi E', 'A', 5, 'Pembahasan.'],
        [2, 'Bab 1', 'HOTS - Analisis', 'Pertanyaan tidak valid?', 'Opsi A', 'Opsi B', 'Opsi C', 'Opsi D', 'Opsi E', 'Z', 5, 'Pembahasan.'],
    ]);

    $response = $this->actingAs($admin)
        ->post(route('question-packages.questions.import', $package), ['file' => $file]);

    $response->assertSessionHasErrors([
        'file' => 'Baris 3: kunci_jawaban harus menunjuk opsi yang tersedia (A-E).',
    ]);
    $this->assertDatabaseCount('questions', 0);
    $this->assertDatabaseCount('question_options', 0);
});

it('rejects question numbers already present in the destination package', function () {
    $admin = User::factory()->create();
    $admin->givePermissionTo(
        Permission::findOrCreate('question-packages.view', 'web'),
        Permission::findOrCreate('question-packages.create', 'web'),
    );
    $package = QuestionPackage::factory()->create();
    $this->actingAs($admin)
        ->post(route('question-packages.questions.import', $package), [
            'file' => questionWorkbookImportUpload([
                [1, 'Bab 1', 'HOTS - Analisis', 'Pertanyaan pertama?', 'Opsi A', 'Opsi B', null, null, null, 'A', 5, null],
            ]),
        ])
        ->assertRedirect();

    $response = $this->actingAs($admin)
        ->post(route('question-packages.questions.import', $package), [
            'file' => questionWorkbookImportUpload([
                [1, 'Bab 2', 'HOTS - Evaluasi', 'Pertanyaan duplikat?', 'Opsi A', 'Opsi B', null, null, null, 'B', 5, null],
            ]),
        ]);

    $response->assertSessionHasErrors([
        'file' => 'Nomor soal sudah ada di paket ini: 1.',
    ]);
    $this->assertDatabaseCount('questions', 1);
    $this->assertDatabaseCount('question_options', 2);
});

it('forbids users without question package permissions from importing workbooks', function () {
    $user = User::factory()->create();
    $package = QuestionPackage::factory()->create();

    $this->actingAs($user)
        ->post(route('question-packages.questions.import', $package), [
            'file' => questionWorkbookImportUpload([
                [1, 'Bab 1', 'HOTS - Analisis', 'Pertanyaan?', 'Opsi A', 'Opsi B', null, null, null, 'A', 5, null],
            ]),
        ])
        ->assertForbidden();

    $this->assertDatabaseCount('questions', 0);
});

/**
 * @param  list<list<int|float|string|null>>  $rows
 */
function questionWorkbookImportUpload(array $rows): UploadedFile
{
    $spreadsheet = new Spreadsheet;
    $worksheet = $spreadsheet->getActiveSheet();
    $worksheet->setTitle('IMPORT_LENGKAP_DB');
    $worksheet->fromArray([
        'no_soal',
        'kode_bab',
        'level_kognitif',
        'pertanyaan',
        'opsi_a',
        'opsi_b',
        'opsi_c',
        'opsi_d',
        'opsi_e',
        'kunci_jawaban',
        'bobot_nilai',
        'pembahasan',
    ], null, 'A1');

    foreach ($rows as $offset => $row) {
        $worksheet->fromArray($row, null, 'A'.($offset + 2));
    }

    $path = tempnam(sys_get_temp_dir(), 'question-import-');
    if ($path === false) {
        throw new RuntimeException('Unable to allocate a temporary workbook path.');
    }

    try {
        (new Xlsx($spreadsheet))->save($path);
        $content = file_get_contents($path);
    } finally {
        $spreadsheet->disconnectWorksheets();
        if (is_file($path) && ! unlink($path)) {
            throw new RuntimeException('Unable to remove the temporary workbook.');
        }
    }

    if ($content === false) {
        throw new RuntimeException('Unable to read the generated workbook.');
    }

    return UploadedFile::fake()->createWithContent('questions.xlsx', $content);
}
