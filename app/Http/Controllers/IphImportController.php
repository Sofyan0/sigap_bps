<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\Exception as SpreadsheetReaderException;

class IphImportController extends Controller
{
    private const MONTHS = [
        'januari' => 1,
        'january' => 1,
        'februari' => 2,
        'february' => 2,
        'maret' => 3,
        'march' => 3,
        'april' => 4,
        'mei' => 5,
        'may' => 5,
        'juni' => 6,
        'june' => 6,
        'juli' => 7,
        'july' => 7,
        'agustus' => 8,
        'august' => 8,
        'september' => 9,
        'sep' => 9,
        'oktober' => 10,
        'october' => 10,
        'okt' => 10,
        'oct' => 10,
        'november' => 11,
        'nov' => 11,
        'desember' => 12,
        'december' => 12,
        'des' => 12,
        'dec' => 12,
    ];

    private const MONTH_NAMES = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    private const CONTRIBUTION_REGION_NAMES = [
        '3512' => 'Kabupaten Situbondo',
        '3511' => 'Kabupaten Bondowoso',
        '3510' => 'Kabupaten Banyuwangi',
        '3509' => 'Kabupaten Jember',
        '3513' => 'Kabupaten Probolinggo',
        '3574' => 'Kota Probolinggo',
        '3508' => 'Kabupaten Lumajang',
    ];

    public function store(Request $request)
    {
        $validated = $request->validate([
            'iph_file' => 'required|file|mimes:csv,txt,xls,xlsx|max:10240',
            'iph_period' => 'nullable|string|max:40',
        ]);
        $records = $this->parseUpload($validated['iph_file']->getRealPath(), $validated['iph_period'] ?? null);

        if ($records === []) {
            throw ValidationException::withMessages([
                'iph_file' => 'Tidak ditemukan nilai IPH pada file yang diunggah.',
            ]);
        }
        if (! Schema::hasColumn('iph_reports', 'data_source')) {
            $records = array_map(function ($record) {
                unset($record['data_source']);

                return $record;
            }, $records);
        }

        DB::transaction(function () use ($records) {
            foreach ($records as $record) {
                $key = [
                    'period_date' => $record['period_date'],
                    'week_of_month' => $record['week_of_month'],
                    'regency_code' => $record['regency_code'],
                ];
                $values = $record + ['updated_at' => now()];
                $query = DB::table('iph_reports')->where($key);

                if ($query->exists()) {
                    $query->update($values);
                } else {
                    DB::table('iph_reports')->insert($values + ['created_at' => now()]);
                }
            }
        });

        return redirect()->route('dashboard', ['tab' => 'sekarkijang'])
            ->with('iph_success', count($records).' nilai IPH berhasil diimpor.');
    }

    private function parseUpload(string $path, ?string $iphPeriod): array
    {
        try {
            $workbook = IOFactory::load($path);
        } catch (SpreadsheetReaderException) {
            throw ValidationException::withMessages([
                'iph_file' => 'File Excel tidak dapat dibaca. Pastikan format dan isi file valid.',
            ]);
        }

        $header = null;
        $sheetRows = [];
        $format = 'weekly';
        foreach ($workbook->getWorksheetIterator() as $worksheet) {
            $rows = $worksheet->toArray(null, true, true, false);
            $header = $this->findHeader($rows);
            if ($header !== null) {
                $sheetRows = $rows;
                break;
            }

            $header = $this->findContributionHeader($rows);
            if ($header !== null) {
                $sheetRows = $rows;
                $format = 'contributions';
                break;
            }
        }

        if ($header === null) {
            throw ValidationException::withMessages([
                'iph_file' => 'Format Excel tidak dikenali. Gunakan format nilai IPH lama atau kolom Kabupaten/Kota, Perubahan IPH, dan Komoditas Andil Besar.',
            ]);
        }

        if ($format === 'contributions') {
            return $this->parseContributionUpload($sheetRows, $header, $iphPeriod);
        }

        $records = [];
        foreach (array_slice($sheetRows, $header['row'] + 1, null, true) as $rowIndex => $row) {
            $code = $this->normalizeCode($row[$header['code']] ?? null);
            $name = trim((string) ($row[$header['name']] ?? ''));
            if ($code === '' && $name === '' && $this->rowIsBlank($row)) {
                continue;
            }
            if ($code === '' || $name === '') {
                if ($this->rowHasPeriodValue($row, array_keys($header['weeks']))) {
                    throw ValidationException::withMessages([
                        'iph_file' => 'Kode BPS dan nama kabupaten/kota wajib diisi pada baris '.($rowIndex + 1).'.',
                    ]);
                }
                continue;
            }

            $type = $this->optionalCell($row, $header['type'] ?? null) ?: 'Aktual';
            if (! in_array(mb_strtolower($type), ['aktual', 'proksi', 'pembanding'], true)) {
                throw ValidationException::withMessages([
                    'iph_file' => 'Tipe pada baris '.($rowIndex + 1).' harus Aktual, Proksi, atau Pembanding.',
                ]);
            }
            $type = ucfirst(mb_strtolower($type));
            $source = $this->optionalCell($row, $header['source'] ?? null) ?: 'Unggahan Excel';
            if (mb_strlen($source) > 255) {
                throw ValidationException::withMessages([
                    'iph_file' => 'Sumber data pada baris '.($rowIndex + 1).' tidak boleh lebih dari 255 karakter.',
                ]);
            }

            foreach ($header['weeks'] as $columnIndex => $week) {
                $value = $this->parseValue($row[$columnIndex] ?? null);
                if ($value === null) {
                    continue;
                }

                $record = [
                    'period_date' => $week['period_date'],
                    'week_of_month' => $week['week_of_month'],
                    'regency_code' => $code,
                    'regency_name' => $name,
                    'province_name' => 'Jawa Timur',
                    'iph_change' => $value,
                    'status' => $type,
                    'data_source' => $source,
                    'updated_at' => now(),
                ];
                $recordKey = $week['period_date'].'|'.$week['week_of_month'].'|'.$code;
                if (isset($records[$recordKey])) {
                    throw ValidationException::withMessages([
                        'iph_file' => 'Terdapat nilai ganda untuk '.$name.' pada '.$week['label'].'.',
                    ]);
                }

                $records[$recordKey] = $record;
            }
        }

        return array_values($records);
    }

    private function parseContributionUpload(array $rows, array $header, ?string $iphPeriod): array
    {
        $week = $this->parseWeekHeader($iphPeriod);
        if ($week === null) {
            throw ValidationException::withMessages([
                'iph_period' => 'Periode wajib diisi dengan format seperti "M1 November 2026" untuk file komoditas.',
            ]);
        }

        $records = [];
        foreach (array_slice($rows, $header['row'] + 1, null, true) as $rowIndex => $row) {
            $regionName = trim((string) ($row[$header['region']] ?? ''));
            $iphChange = $this->parseValue($row[$header['iph']] ?? null);
            $commodities = $this->optionalCell($row, $header['commodities']);
            if ($regionName === '' && $iphChange === null && $commodities === '') {
                continue;
            }

            $regionCode = $this->contributionRegionCode($regionName);
            if ($regionCode === null) {
                continue;
            }
            if ($iphChange === null || $commodities === '') {
                throw ValidationException::withMessages([
                    'iph_file' => 'Perubahan IPH dan Komoditas Andil Besar wajib diisi untuk '.$regionName.' pada baris '.($rowIndex + 1).'.',
                ]);
            }

            if (isset($records[$regionCode])) {
                throw ValidationException::withMessages([
                    'iph_file' => 'Terdapat data ganda untuk '.$regionName.' pada '.$week['label'].'.',
                ]);
            }

            $records[$regionCode] = [
                'period_date' => $week['period_date'],
                'week_of_month' => $week['week_of_month'],
                'regency_code' => $regionCode,
                'regency_name' => self::CONTRIBUTION_REGION_NAMES[$regionCode],
                'province_name' => 'Jawa Timur',
                'iph_change' => $iphChange,
                'status' => 'Aktual',
                'main_commodities' => $commodities,
                'data_source' => 'Unggahan Excel',
                'updated_at' => now(),
            ];
        }

        return array_values($records);
    }

    private function findHeader(array $rows): ?array
    {
        foreach (array_slice($rows, 0, 20, true) as $rowIndex => $row) {
            $headers = array_map(fn ($value) => $this->normalizeHeader($value), $row);
            $codeIndex = $this->findHeaderIndex($headers, ['kodebps', 'kodekabupaten', 'kodekabkota', 'regencycode']);
            $nameIndex = $this->findHeaderIndex($headers, ['kabupatenkota', 'namakabupatenkota', 'regencyname']);
            $weekColumns = [];

            foreach ($row as $columnIndex => $value) {
                $week = $this->parseWeekHeader($value);
                if ($week !== null) {
                    $weekColumns[$columnIndex] = $week;
                }
            }

            if ($codeIndex !== null && $nameIndex !== null && $weekColumns !== []) {
                $typeIndex = $this->findHeaderIndex($headers, ['tipe', 'jenisdata']);
                $sourceIndex = $this->findHeaderIndex($headers, ['sumber', 'sumberdata']);

                return [
                    'row' => $rowIndex,
                    'code' => $codeIndex,
                    'name' => $nameIndex,
                    'weeks' => $weekColumns,
                    'type' => $typeIndex,
                    'source' => $sourceIndex,
                ];
            }
        }

        return null;
    }

    private function findContributionHeader(array $rows): ?array
    {
        foreach (array_slice($rows, 0, 20, true) as $rowIndex => $row) {
            $headers = array_map(fn ($value) => $this->normalizeHeader($value), $row);
            $regionIndex = $this->findHeaderIndex($headers, ['kabupatenkota', 'kabupaten', 'regencyname']);
            $iphIndex = $this->findHeaderIndex($headers, ['perubahaniph', 'iphchange']);
            $commoditiesIndex = $this->findHeaderIndex($headers, ['komoditasandilbesar', 'komoditaspenyumbang', 'maincommodities']);

            if ($regionIndex !== null && $iphIndex !== null && $commoditiesIndex !== null) {
                return [
                    'row' => $rowIndex,
                    'region' => $regionIndex,
                    'iph' => $iphIndex,
                    'commodities' => $commoditiesIndex,
                ];
            }
        }

        return null;
    }

    private function contributionRegionCode(string $regionName): ?string
    {
        $normalizedName = $this->normalizeHeader($regionName);
        if ($normalizedName === 'kotaprobolinggo') {
            return '3574';
        }

        $normalizedName = preg_replace('/^(kabupaten|kab)/', '', $normalizedName) ?? $normalizedName;

        return match ($normalizedName) {
            'situbondo' => '3512',
            'bondowoso' => '3511',
            'banyuwangi' => '3510',
            'jember' => '3509',
            'probolinggo' => '3513',
            'lumajang' => '3508',
            default => null,
        };
    }

    private function parseWeekHeader(mixed $value): ?array
    {
        $header = preg_replace('/\s+/u', ' ', trim((string) $value));
        if (! preg_match('/^M\s*([1-5])\s+([\pL]+)\s+(\d{4})$/iu', $header, $matches)) {
            return null;
        }

        $weekOfMonth = (int) $matches[1];
        $month = self::MONTHS[mb_strtolower($matches[2])] ?? null;
        $year = (int) $matches[3];
        if ($month === null || ! checkdate($month, 1, $year)) {
            return null;
        }

        return [
            'period_date' => sprintf('%04d-%02d-01', $year, $month),
            'week_of_month' => $weekOfMonth,
            'label' => 'M'.$weekOfMonth.' '.self::MONTH_NAMES[$month].' '.$year,
        ];
    }

    private function normalizeHeader(mixed $value): string
    {
        return preg_replace('/[^a-z0-9]/', '', strtolower(trim((string) $value))) ?? '';
    }

    private function findHeaderIndex(array $headers, array $aliases): ?int
    {
        foreach ($headers as $index => $header) {
            if (in_array($header, $aliases, true)) {
                return $index;
            }
        }

        return null;
    }

    private function normalizeCode(mixed $value): string
    {
        if (! is_string($value) && ! is_numeric($value)) {
            return '';
        }

        $code = trim((string) $value);
        if (is_numeric($code) && (float) $code === (float) (int) $code) {
            return (string) (int) $code;
        }

        return $code;
    }

    private function optionalCell(array $row, ?int $columnIndex): string
    {
        return $columnIndex === null ? '' : trim((string) ($row[$columnIndex] ?? ''));
    }

    private function rowIsBlank(array $row): bool
    {
        foreach ($row as $value) {
            if ($value !== null && trim((string) $value) !== '') {
                return false;
            }
        }

        return true;
    }

    private function rowHasPeriodValue(array $row, array $weekColumns): bool
    {
        foreach ($weekColumns as $columnIndex) {
            if ($this->parseValue($row[$columnIndex] ?? null) !== null) {
                return true;
            }
        }

        return false;
    }

    private function parseValue(mixed $value): ?float
    {
        if ($value === null || trim((string) $value) === '' || in_array(trim((string) $value), ['-', '—'], true)) {
            return null;
        }

        if (is_numeric($value)) {
            $number = (float) $value;
        } else {
            $formattedValue = str_replace([' ', '%'], '', trim((string) $value));
            if (str_contains($formattedValue, ',')) {
                $formattedValue = str_replace('.', '', $formattedValue);
                $formattedValue = str_replace(',', '.', $formattedValue);
            }
            if (! is_numeric($formattedValue)) {
                throw ValidationException::withMessages([
                    'iph_file' => 'Nilai IPH harus berupa angka, misalnya 1,13.',
                ]);
            }
            $number = (float) $formattedValue;
        }

        if (! is_finite($number) || abs($number) > 999999.99) {
            throw ValidationException::withMessages([
                'iph_file' => 'Nilai IPH berada di luar batas yang dapat disimpan.',
            ]);
        }

        return round($number, 2);
    }
}
