<?php

namespace App\Services\Dental;

use App\Models\Hospital;
use App\Models\PatientData;
use App\Models\User;
use App\Support\DentalClinicContext;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use SimpleXMLElement;
use ZipArchive;

class DentalPatientImportService
{
    private function importDir(): string
    {
        $dir = storage_path('app/dental-imports');
        if (! is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        return $dir;
    }

    /**
     * Save uploaded CSV/XLSX temporarily and return column headers + sample rows.
     */
    public function preview(Hospital $clinic, UploadedFile $file): array
    {
        $ext = strtolower($file->getClientOriginalExtension());
        if (! in_array($ext, ['csv', 'xlsx', 'txt'], true)) {
            throw new \InvalidArgumentException('Only .csv and .xlsx files are supported.');
        }

        $token = $clinic->id.'_'.Str::uuid()->toString().'.'.($ext === 'txt' ? 'csv' : $ext);
        $file->move($this->importDir(), $token);
        $fullPath = $this->importDir().DIRECTORY_SEPARATOR.$token;

        $rows = $this->readRows($fullPath, $ext === 'xlsx' ? 'xlsx' : 'csv');
        if (empty($rows)) {
            @unlink($fullPath);
            throw new \InvalidArgumentException('The uploaded file appears to be empty.');
        }

        $headers = array_map(fn ($h) => trim((string) $h), array_shift($rows));
        $sampleRows = array_slice($rows, 0, 5);

        return [
            'token' => $token,
            'headers' => $headers,
            'sample_rows' => $sampleRows,
            'total_rows' => count($rows),
            'suggested_mapping' => $this->suggestMapping($headers),
        ];
    }

    /**
     * Commit mapped rows into clinic-scoped patient User + PatientData records.
     *
     * @param  array<string, int|string|null>  $mapping  field => column index
     * @return array{imported:int, skipped:int, errors:array<int, string>}
     */
    public function commit(Hospital $clinic, string $token, array $mapping, ?int $defaultDoctorUserId = null): array
    {
        // Strictly scope token to this clinic and prevent path traversal
        $safeToken = basename($token);
        if (! str_starts_with($safeToken, $clinic->id.'_')) {
            throw new \RuntimeException('Unauthorized import token.');
        }

        $fullPath = $this->importDir().DIRECTORY_SEPARATOR.$safeToken;
        if (! is_file($fullPath)) {
            throw new \RuntimeException('Import session expired. Please upload the file again.');
        }

        $ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
        $rows = $this->readRows($fullPath, $ext === 'xlsx' ? 'xlsx' : 'csv');
        if (! empty($rows)) {
            array_shift($rows); // remove header row
        }

        $imported = 0;
        $skipped = 0;
        $errors = [];

        $existingPhones = User::where('role', 'patient')
            ->where('hospital_id', $clinic->id)
            ->whereNotNull('phone')
            ->pluck('phone')
            ->map(fn ($p) => preg_replace('/\D+/', '', (string) $p))
            ->filter()
            ->flip()
            ->all();

        $cell = function (array $row, string $field) use ($mapping): string {
            if (! array_key_exists($field, $mapping) || $mapping[$field] === '' || $mapping[$field] === null) {
                return '';
            }
            $idx = (int) $mapping[$field];

            return trim((string) ($row[$idx] ?? ''));
        };

        try {
            foreach ($rows as $lineIdx => $row) {
                $name = $cell($row, 'name');
                $phone = $cell($row, 'phone');
                $email = $cell($row, 'email');
                $dob = $cell($row, 'date_of_birth');
                $gender = strtolower($cell($row, 'gender'));
                $allergiesRaw = $cell($row, 'allergies');
                $notes = $cell($row, 'notes');

                if ($name === '' && $phone === '') {
                    $skipped++;

                    continue;
                }

                $phoneDigits = preg_replace('/\D+/', '', $phone) ?? '';
                if ($phoneDigits !== '' && isset($existingPhones[$phoneDigits])) {
                    $skipped++;

                    continue;
                }

                if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $baseKey = $phoneDigits !== '' ? $phoneDigits : Str::lower(Str::random(8));
                    $email = "patient.{$clinic->id}.{$baseKey}@dental.local";
                    if (User::where('email', $email)->exists()) {
                        $email = "patient.{$clinic->id}.{$baseKey}.".Str::lower(Str::random(4)).'@dental.local';
                    }
                } elseif (User::where('email', $email)->exists()) {
                    $skipped++;

                    continue;
                }

                $normalizedGender = in_array($gender, ['male', 'm', 'ذكر'], true)
                    ? 'male'
                    : (in_array($gender, ['female', 'f', 'أنثى', 'انثى'], true) ? 'female' : null);

                $parsedDob = null;
                if ($dob !== '') {
                    try {
                        $parsedDob = Carbon::parse($dob)->toDateString();
                    } catch (\Throwable) {
                        $parsedDob = null;
                    }
                }

                try {
                    $patient = DB::transaction(function () use ($name, $email, $phone, $parsedDob, $normalizedGender, $clinic, $defaultDoctorUserId, $allergiesRaw, $notes) {
                        $patient = User::create([
                            'name' => $name !== '' ? $name : "Patient {$phone}",
                            'email' => $email,
                            'phone' => $phone !== '' ? $phone : null,
                            'date_of_birth' => $parsedDob,
                            'gender' => $normalizedGender,
                            'role' => 'patient',
                            'hospital_id' => $clinic->id,
                            'primary_doctor_id' => $defaultDoctorUserId,
                            'password' => Hash::make(Str::random(24)),
                        ]);

                        $allergies = DentalClinicContext::parseAllergies($allergiesRaw);

                        if (! empty($allergies) || $notes !== '') {
                            PatientData::create([
                                'name' => $patient->name,
                                'age' => $patient->age ?? 0,
                                'gender' => $patient->gender ?? 'other',
                                'user_id' => $defaultDoctorUserId ?? $patient->id,
                                'assigned_patient_id' => $patient->id,
                                'allergies' => $allergies,
                                'additional_notes' => $notes !== '' ? $notes : null,
                            ]);
                        }

                        return $patient;
                    });

                    if ($phoneDigits !== '') {
                        $existingPhones[$phoneDigits] = true;
                    }

                    $imported++;
                } catch (\Throwable $e) {
                    $errors[] = 'Row '.($lineIdx + 2).': '.$e->getMessage();
                    $skipped++;
                }
            }
        } finally {
            @unlink($fullPath);
        }

        return [
            'imported' => $imported,
            'skipped' => $skipped,
            'errors' => $errors,
        ];
    }

    /**
     * @return array<int, array<int, string>>
     */
    private function readRows(string $path, string $format): array
    {
        if ($format === 'xlsx') {
            return $this->readXlsxRows($path);
        }

        return $this->readCsvRows($path);
    }

    /**
     * @return array<int, array<int, string>>
     */
    private function readCsvRows(string $path): array
    {
        $contents = file_get_contents($path);
        if ($contents === false || $contents === '') {
            return [];
        }

        // Strip UTF-8 BOM
        $contents = preg_replace('/^\xEF\xBB\xBF/', '', $contents) ?? $contents;
        $firstLine = strtok($contents, "\r\n") ?: '';
        $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';

        $rows = [];
        $handle = fopen('php://temp', 'r+');
        fwrite($handle, $contents);
        rewind($handle);

        while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
            if ($row === [null]) {
                continue;
            }
            $rows[] = array_map(fn ($v) => trim((string) $v), $row);
        }

        fclose($handle);

        return $rows;
    }

    /**
     * Lightweight native PHP .xlsx reader using ZipArchive + SimpleXML.
     *
     * @return array<int, array<int, string>>
     */
    private function readXlsxRows(string $path): array
    {
        if (! class_exists(ZipArchive::class)) {
            throw new \RuntimeException('PHP ZipArchive extension is required for .xlsx files. Please upload a .csv file.');
        }

        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new \RuntimeException('Unable to open .xlsx file.');
        }

        try {
            $sharedStrings = [];
            $sharedXml = $zip->getFromName('xl/sharedStrings.xml');
            if ($sharedXml !== false) {
                $sst = new SimpleXMLElement($sharedXml);
                foreach ($sst->si as $si) {
                    if (isset($si->t)) {
                        $sharedStrings[] = (string) $si->t;
                    } else {
                        $text = '';
                        foreach ($si->r as $run) {
                            $text .= (string) $run->t;
                        }
                        $sharedStrings[] = $text;
                    }
                }
            }

            $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
            if ($sheetXml === false) {
                return [];
            }

            $sheet = new SimpleXMLElement($sheetXml);
            $rows = [];
            foreach ($sheet->sheetData->row as $row) {
                $parsedRow = [];
                foreach ($row->c as $cell) {
                    $ref = (string) $cell['r'];
                    $colLetters = preg_replace('/\d+/', '', $ref) ?: 'A';
                    $colIdx = $this->columnLettersToIndex($colLetters);
                    while (count($parsedRow) < $colIdx) {
                        $parsedRow[] = '';
                    }

                    $type = (string) $cell['t'];
                    $val = isset($cell->v) ? (string) $cell->v : '';
                    if ($type === 's' && isset($sharedStrings[(int) $val])) {
                        $val = $sharedStrings[(int) $val];
                    } elseif ($type === 'inlineStr' && isset($cell->is->t)) {
                        $val = (string) $cell->is->t;
                    }

                    $parsedRow[$colIdx] = trim($val);
                }
                if (count(array_filter($parsedRow, fn ($v) => $v !== '')) > 0) {
                    $rows[] = $parsedRow;
                }
            }

            return $rows;
        } finally {
            $zip->close();
        }
    }

    private function columnLettersToIndex(string $letters): int
    {
        $letters = strtoupper($letters);
        $index = 0;
        $len = strlen($letters);
        for ($i = 0; $i < $len; $i++) {
            $index = $index * 26 + (ord($letters[$i]) - ord('A') + 1);
        }

        return max(0, $index - 1);
    }

    /**
     * @param  array<int, string>  $headers
     * @return array<string, int|null>
     */
    private function suggestMapping(array $headers): array
    {
        $map = [
            'name' => null,
            'phone' => null,
            'email' => null,
            'date_of_birth' => null,
            'gender' => null,
            'allergies' => null,
            'notes' => null,
        ];

        $patterns = [
            'name' => ['name', 'full name', 'patient', 'الاسم', 'اسم'],
            'phone' => ['phone', 'mobile', 'tel', 'whatsapp', 'هاتف', 'جوال', 'رقم', 'واتس'],
            'email' => ['email', 'mail', 'بريد', 'ايميل'],
            'date_of_birth' => ['dob', 'birth', 'birthday', 'ميلاد'],
            'gender' => ['gender', 'sex', 'جنس'],
            'allergies' => ['allerg', 'حساسية'],
            'notes' => ['note', 'history', 'medical', 'ملاحظ', 'تاريخ'],
        ];

        foreach ($headers as $idx => $header) {
            $lower = mb_strtolower($header);
            foreach ($patterns as $field => $keywords) {
                if ($map[$field] !== null) {
                    continue;
                }
                foreach ($keywords as $kw) {
                    if (str_contains($lower, $kw)) {
                        $map[$field] = $idx;
                        break;
                    }
                }
            }
        }

        return $map;
    }
}
