<?php

namespace App\Http\Controllers\WebsiteSetup;

use App\Http\Controllers\Controller;
use App\Services\B2Storage;
use App\Services\ProgramCsvImportService;
use App\Services\Quiz\QuizEngineService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** 09 Program CSV Import Brief:
 *   - P3: a NEW admin page, Programs > "Import programs (CSV)" - upload,
 *     dry-run preview, then a separate confirm step that actually writes.
 *   - P6: a NEW admin page, "Import course package" - the same program.csv
 *     logic as P3 for one row, then the existing curriculum importer
 *     (ProgramUnitController) for that same program's units/modules/
 *     lessons/materials, from one zip (the Brainova Course Designer's
 *     "website package" export).
 *  Admin-only (program_update) - same permission the rest of Course
 *  Catalogue management already requires; see routes/website-setup.php. */
class ProgramCsvImportController extends Controller
{
    private const TMP_DIR = 'tmp';

    public function __construct(private ProgramCsvImportService $csvImport)
    {
    }

    public function create()
    {
        $data['title'] = 'Import Programs (CSV)';
        return view('website-setup.program.import', compact('data'));
    }

    /** Step 1: upload the CSV, see a dry-run preview - nothing is written
     *  yet. The file is stashed under storage/app/tmp so confirm() can
     *  re-read the exact same rows without asking for a re-upload. */
    public function preview(Request $request)
    {
        $request->validate([
            'programs_file' => 'required|file|mimes:csv,txt|max:5120',
        ]);

        $handle = fopen($request->file('programs_file')->getRealPath(), 'r');
        $header = fgetcsv($handle);
        if (!$header) {
            fclose($handle);
            return back()->with('danger', 'That file has no header row - nothing was imported.');
        }

        $token = Str::random(32);
        $tmpPath = storage_path('app/' . self::TMP_DIR . '/program-import-' . $token . '.csv');
        if (!is_dir(dirname($tmpPath))) {
            mkdir(dirname($tmpPath), 0755, true);
        }
        $out = fopen($tmpPath, 'w');
        fputcsv($out, $header);

        $rows = [];
        $rowNumber = 1;
        while (($row = fgetcsv($handle)) !== false) {
            fputcsv($out, $row);
            $rowNumber++;
            $cells = $this->csvImport->rowToCells($header, $row);
            $title = trim((string) ($cells['title'] ?? ''));
            $existing = $title !== '' ? $this->csvImport->findExisting($title) : null;
            $parsed = $this->csvImport->parseRow($cells, $existing);

            $rows[] = [
                'row'    => $rowNumber,
                'title'  => $title !== '' ? $title : '(blank)',
                'action' => $existing ? 'update' : 'create',
                'fields' => $parsed['attrs'],
                'errors' => $parsed['errors'],
            ];
        }
        fclose($handle);
        fclose($out);

        if (empty($rows)) {
            @unlink($tmpPath);
            return back()->with('danger', 'That file has no data rows below the header - nothing was imported.');
        }

        $data['title'] = 'Import Programs (CSV) — Preview';
        $data['rows']  = $rows;
        $data['token'] = $token;
        $data['validCount'] = count(array_filter($rows, fn ($r) => empty($r['errors'])));
        $data['errorCount']  = count($rows) - $data['validCount'];

        return view('website-setup.program.import-preview', compact('data'));
    }

    /** Step 2: re-reads the SAME file preview() stashed (identified by
     *  $token, never a path from the request) and actually writes the
     *  valid rows, one DB transaction per row so one bad row can never
     *  half-write another. Re-running this on the same file is always
     *  safe - every row still matches the same program by title (or still
     *  doesn't exist yet), so nothing is duplicated. */
    public function confirm(Request $request)
    {
        $request->validate(['token' => 'required|regex:/^[a-zA-Z0-9]+$/']);

        $tmpPath = storage_path('app/' . self::TMP_DIR . '/program-import-' . $request->input('token') . '.csv');
        if (!is_file($tmpPath)) {
            return redirect()->route('program-import.create')->with('danger', 'That preview has expired - please upload the file again.');
        }

        $handle = fopen($tmpPath, 'r');
        $header = fgetcsv($handle);

        $created = 0;
        $updated = 0;
        $skipped = [];
        $rowNumber = 1;

        while (($row = fgetcsv($handle)) !== false) {
            $rowNumber++;
            $cells = $this->csvImport->rowToCells($header, $row);
            $title = trim((string) ($cells['title'] ?? ''));
            $existing = $title !== '' ? $this->csvImport->findExisting($title) : null;
            $parsed = $this->csvImport->parseRow($cells, $existing);

            if ($parsed['errors']) {
                $skipped[] = "Row {$rowNumber} (\"{$parsed['title']}\"): " . implode(' ', $parsed['errors']);
                continue;
            }

            \Illuminate\Support\Facades\DB::transaction(function () use ($parsed, $existing, &$created, &$updated) {
                $this->csvImport->apply($parsed, $existing);
                $existing ? $updated++ : $created++;
            });
        }
        fclose($handle);
        @unlink($tmpPath);

        $message = "{$created} program(s) created, {$updated} updated.";
        if ($skipped) {
            $message .= ' Skipped ' . count($skipped) . ' row(s) with errors: ' . implode(' | ', $skipped);
        }

        return redirect()->route('program.index')->with($skipped && !$created && !$updated ? 'danger' : 'success', $message);
    }

    /** P6: one zip (program.csv + curriculum.csv + optionally materials.csv
     *  and a files/ folder - the Course Designer's "website package"
     *  export) builds or updates the whole course page: the program row
     *  itself (same logic as confirm(), one row, inside one transaction),
     *  then its units/modules/lessons/materials via the EXISTING
     *  curriculum importer (ProgramUnitController) - re-zips just the
     *  curriculum part so that controller's own, already-working zip
     *  handling (materials.csv matching, quiz attachment, files/ lookup)
     *  runs completely unchanged rather than being reimplemented here. */
    public function packageForm()
    {
        $data['title'] = 'Import Course Package';
        return view('website-setup.program.import-package', compact('data'));
    }

    public function importPackage(Request $request, ProgramUnitController $unitController, B2Storage $storage, QuizEngineService $quizEngine)
    {
        $request->validate([
            'package_file' => 'required|file|mimes:zip|max:20480',
        ]);

        $tmpDir = storage_path('app/' . self::TMP_DIR . '/program-package-' . uniqid());
        if (!is_dir($tmpDir) && !mkdir($tmpDir, 0755, true) && !is_dir($tmpDir)) {
            return back()->with('danger', 'Could not create a temporary folder to unzip into.');
        }

        try {
            $zip = new \ZipArchive();
            if ($zip->open($request->file('package_file')->getRealPath()) !== true) {
                return back()->with('danger', 'That file could not be opened as a zip.');
            }
            $zip->extractTo($tmpDir);
            $zip->close();

            $root = $this->findEntry($tmpDir, 'program.csv', false)
                ? $tmpDir
                : $this->firstSubdirContaining($tmpDir, 'program.csv');
            $programCsvPath = $root ? $this->findEntry($root, 'program.csv', false) : null;
            if (!$programCsvPath) {
                return back()->with('danger', 'No program.csv found in that zip (looked at its top level and one folder deep).');
            }

            $handle = fopen($programCsvPath, 'r');
            $header = fgetcsv($handle);
            $data = fgetcsv($handle);
            fclose($handle);
            if (!$header || !$data) {
                return back()->with('danger', 'program.csv has no header row and data row.');
            }

            $cells = $this->csvImport->rowToCells($header, $data);
            $title = trim((string) ($cells['title'] ?? ''));
            $existing = $title !== '' ? $this->csvImport->findExisting($title) : null;
            $parsed = $this->csvImport->parseRow($cells, $existing);

            if ($parsed['errors']) {
                return back()->with('danger', 'program.csv has errors, nothing was imported: ' . implode(' ', $parsed['errors']));
            }

            $program = \Illuminate\Support\Facades\DB::transaction(fn () => $this->csvImport->apply($parsed, $existing));
            $message = ($existing ? 'Program updated' : 'Program created') . ": {$program->title}.";

            $curriculumPath = $this->findEntry($root, 'curriculum.csv', false);
            if ($curriculumPath) {
                $innerZipPath = $tmpDir . '/__curriculum-' . uniqid() . '.zip';
                $innerZip = new \ZipArchive();
                $innerZip->open($innerZipPath, \ZipArchive::CREATE);
                $innerZip->addFile($curriculumPath, 'curriculum.csv');
                $materialsPath = $this->findEntry($root, 'materials.csv', false);
                if ($materialsPath) {
                    $innerZip->addFile($materialsPath, 'materials.csv');
                }
                $filesDir = $this->findEntry($root, 'files', true) ?? $this->findEntry($root, 'materials', true);
                if ($filesDir) {
                    $this->addDirToZip($innerZip, $filesDir, 'files');
                }
                $innerZip->close();

                $innerUpload = new \Illuminate\Http\UploadedFile($innerZipPath, 'curriculum.zip', null, null, true);
                $innerRequest = Request::create('/', 'POST', [], [], ['curriculum_file' => $innerUpload]);

                // importCsv() ends with redirect()->with(...), which flashes
                // onto the real current session (resolved from the
                // container, not $innerRequest) - read it straight back
                // rather than relying on any particular method existing on
                // the RedirectResponse it returns.
                $unitController->importCsv($innerRequest, $program->id, $storage, $quizEngine);
                $curriculumMessage = session('success') ?? session('danger');
                if ($curriculumMessage) {
                    $message .= ' ' . $curriculumMessage;
                }
            } else {
                $message .= ' (no curriculum.csv in the package - program row only.)';
            }

            return redirect()->route('program-unit.index', $program->id)->with('success', $message);
        } catch (\Throwable $th) {
            \Log::error('Program Package Import Error: ' . $th->getMessage());
            return back()->with('danger', 'Something went wrong reading that zip: ' . $th->getMessage());
        } finally {
            $this->deleteDirectoryRecursively($tmpDir);
        }
    }

    private function addDirToZip(\ZipArchive $zip, string $dir, string $prefix): void
    {
        foreach (scandir($dir) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $path = $dir . '/' . $entry;
            if (is_file($path)) {
                $zip->addFile($path, $prefix . '/' . $entry);
            } elseif (is_dir($path)) {
                $this->addDirToZip($zip, $path, $prefix . '/' . $entry);
            }
        }
    }

    private function firstSubdirContaining(string $tmpDir, string $filename): ?string
    {
        foreach (scandir($tmpDir) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $sub = $tmpDir . '/' . $entry;
            if (is_dir($sub) && $this->findEntry($sub, $filename, false)) {
                return $sub;
            }
        }
        return null;
    }

    /** Same case-insensitive top-level lookup as ProgramUnitController's
     *  own copy - kept duplicated rather than shared, so neither
     *  controller's zip handling depends on the other. */
    private function findEntry(?string $dir, string $name, bool $isDir): ?string
    {
        if ($dir === null || !is_dir($dir)) {
            return null;
        }
        foreach (scandir($dir) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $path = $dir . '/' . $entry;
            if (strtolower($entry) === strtolower($name) && ($isDir ? is_dir($path) : is_file($path))) {
                return $path;
            }
        }
        return null;
    }

    private function deleteDirectoryRecursively(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        foreach (scandir($dir) ?: [] as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $path = $dir . '/' . $item;
            is_dir($path) ? $this->deleteDirectoryRecursively($path) : @unlink($path);
        }
        @rmdir($dir);
    }
}
