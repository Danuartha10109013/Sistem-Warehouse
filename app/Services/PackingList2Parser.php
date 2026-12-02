<?php

namespace App\Services;

use App\Models\PackingList2Item;
use Carbon\Carbon;

class PackingList2Parser
{
    /**
     * Parse raw pasted TSV text from Excel.
     *
     * @param string $rawText
     * @return array
     */
    public function parse(string $rawText): array
    {
        // Pastikan encoding UTF-8 aman
        $cleanText = mb_convert_encoding($rawText, 'UTF-8', 'UTF-8');
        $cleanText = trim($cleanText);

        if (empty($cleanText)) {
            return [
                'rows' => [],
                'total_rows' => 0,
                'valid_rows' => 0,
                'invalid_rows' => 0,
                'all_valid' => false,
                'message' => 'Teks tempelan kosong.',
            ];
        }

        // Baca stream TSV (fgetcsv otomatis menangani sel berkutip ganda dari Excel dengan enter/koma)
        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $cleanText);
        rewind($stream);

        $parsedRows = [];
        $lineIndex = 0;
        $isFirstRow = true;

        while (($columns = fgetcsv($stream, 0, "\t", '"', '\\')) !== false) {
            $lineIndex++;

            // Abaikan baris yang benar-benar kosong
            if (empty($columns)) {
                continue;
            }

            // Bersihkan setiap kolom
            $trimmedCols = array_map(function ($col) {
                return trim(mb_convert_encoding($col ?? '', 'UTF-8', 'UTF-8'));
            }, $columns);

            // Periksa apakah baris ini adalah baris jeda kosong dari Excel (misal hanya berisi tab-tab kosong tanpa data teks/angka)
            $nonEmptyCols = array_filter($trimmedCols, function ($val) {
                return $val !== '';
            });

            // Jika seluruh sel di baris ini kosong, atau tidak ada data penting sama sekali -> lewati (skip baris jeda)
            if (count($nonEmptyCols) === 0) {
                continue;
            }

            // Deteksi baris header jika ada
            if ($isFirstRow && $this->isHeaderRow($trimmedCols)) {
                $isFirstRow = false;
                continue;
            }
            $isFirstRow = false;

            // Lewati jika tidak sengaja meng-copy baris header di tengah jeda
            if ($this->isHeaderRow($trimmedCols)) {
                continue;
            }

            $parsedRows[] = [
                'row_number' => count($parsedRows) + 1,
                'raw_columns' => $trimmedCols,
            ];
        }
        fclose($stream);

        // Validasi per baris
        $processedRows = [];
        $validCount = 0;
        $invalidCount = 0;

        $lastValidTanggal = null;

        foreach ($parsedRows as $item) {
            $cols = $item['raw_columns'];
            $rowNum = $item['row_number'];
            $errors = [];

            // 1. Periksa jumlah kolom (minimal 8 kolom untuk mengakomodasi format variasi)
            if (count($cols) < 8) {
                $errors[] = "Jumlah kolom minimal 8 (terdeteksi " . count($cols) . " kolom).";
            }

            // DETEKSI TEMPLATE:
            // Template A (Lengkap 13-15 kolom): Kolom 6 adalah Tanggal (24/11/2026), Kolom 8 adalah Panjang (948), Kolom 9 Time
            // Template B (Ringkas/Tanpa Storage Bin & Tanggal):
            // Di Template B, setelah No Coil (kolom 4):
            // - Kolom 5 atau 6 adalah angka Panjang (misal: 1.133,)
            // - Kolom berikutnya adalah Time Scan (misal: 10/26/26 3:46 PM)
            $isTemplateB = false;
            // Cek apakah kolom 5 atau 6 bukan format tanggal melainkan angka panjang / time scan
            if (isset($cols[6]) && preg_match('/^\d{1,2}\/\d{1,2}\/\d{2,4}\s+\d{1,2}:\d{2}/', trim($cols[6]))) {
                // Kolom 6 adalah Time Scan (10/26/26 3:46 PM), berarti kolom 5 adalah Panjang (1.133,)
                $isTemplateB = true;
            } elseif (isset($cols[7]) && preg_match('/^\d{1,2}\/\d{1,2}\/\d{2,4}\s+\d{1,2}:\d{2}/', trim($cols[7]))) {
                // Kolom 7 adalah Time Scan, kolom 6 adalah Panjang
                $isTemplateB = true;
            } elseif (isset($cols[6]) && !str_contains($cols[6], '/') && !str_contains($cols[6], '-') && is_numeric(str_replace([',', '.', ' '], '', $cols[6]))) {
                // Kolom 6 berisi angka murni bukan tanggal (contoh: 1.133,)
                $isTemplateB = true;
            }

            if ($isTemplateB) {
                // MAPPING TEMPLATE B:
                // [0] Kode, [1] Nama Produk, [2] Qty, [3] Unit, [4] No Coil
                // [5] atau [6] Panjang, berikutnya Time Scan, berikutnya Kondisi, Tujuan, Keterangan/Rit
                $kode        = $cols[0] ?? '';
                $namaProduk  = $cols[1] ?? '';
                $rawQty      = $cols[2] ?? '';
                $uom         = $cols[3] ?? '';
                $noCoil      = $cols[4] ?? '';
                $storageBin  = null;
                $rawTanggal  = ''; // Template B tidak punya tanggal produksi
                $pengirim    = null;

                // Cari posisi panjang & time scan
                $rawPanjang  = '';
                $rawTime     = '';
                $kondisi     = 'BAIK';
                $tujuan      = '';
                $keterangan  = '';

                for ($i = 5; $i < count($cols); $i++) {
                    $val = trim($cols[$i]);
                    if ($val === '') continue;

                    // Deteksi Time Scan (misal: 10/26/26 3:46 PM)
                    if (empty($rawTime) && preg_match('/\d{1,2}:\d{2}/', $val)) {
                        $rawTime = $val;
                        continue;
                    }

                    // Deteksi Kondisi (BAIK / RUSAK)
                    if (in_array(strtoupper($val), ['BAIK', 'RUSAK'])) {
                        $kondisi = strtoupper($val);
                        continue;
                    }

                    // Deteksi Tujuan (L01, CBT, SDG, L10, dst)
                    if (empty($tujuan) && in_array(strtoupper($val), ['L01', 'CBT', 'SDG', 'L10', 'WH-L01', 'WH-L10', 'L-01', 'L-10'])) {
                        $tujuan = strtoupper($val);
                        continue;
                    }

                    // Deteksi Panjang (angka sebelum time scan)
                    if (empty($rawPanjang) && empty($rawTime) && is_numeric(str_replace([',', '.', ' '], '', $val))) {
                        $rawPanjang = $val;
                        continue;
                    }

                    // Kolom paling akhir / dokumen rit
                    $keterangan = $val;
                }
            } else {
                // MAPPING TEMPLATE A (STANDAR LENGKAP):
                $kode        = $cols[0] ?? '';
                $namaProduk  = $cols[1] ?? '';
                $rawQty      = $cols[2] ?? '';
                $uom         = $cols[3] ?? '';
                $noCoil      = $cols[4] ?? '';
                $storageBin  = $cols[5] ?? '';
                $rawTanggal  = $cols[6] ?? '';
                $pengirim    = $cols[7] ?? '';
                $rawPanjang  = $cols[8] ?? '';
                $rawTime     = $cols[9] ?? '';
                $kondisi     = $cols[10] ?? '';
                $tujuan      = $cols[11] ?? '';
                $keterangan  = $cols[14] ?? ($cols[13] ?? ($cols[12] ?? ''));

                // Normalisasi posisi jika bergeser
                if (empty($kondisi) && !empty($cols[11]) && in_array(strtoupper($cols[11]), ['BAIK', 'RUSAK'])) {
                    $kondisi = $cols[11];
                    $tujuan  = $cols[12] ?? '';
                }
            }

            // Fallback kondisi & tujuan
            if (empty($kondisi)) {
                $kondisi = 'BAIK';
            }
            if (empty($tujuan)) {
                foreach ($cols as $c) {
                    $up = strtoupper(trim($c));
                    if (in_array($up, ['L01', 'CBT', 'SDG', 'L10', 'WH-L01', 'WH-L10', 'L-01', 'L-10'])) {
                        $tujuan = $up;
                        break;
                    }
                }
            }
            if (empty($tujuan)) {
                $tujuan = 'L01';
            }

            // 2. Validasi KODE & NAMA PRODUK
            // Jika Kode kosong tapi Nama Produk ada, isi Kode otomatis dengan '-' atau kode aman
            if (empty($kode) && !empty($namaProduk)) {
                $kode = '-';
            } elseif (empty($kode)) {
                $errors[] = "KODE tidak boleh kosong.";
            }

            if (empty($namaProduk)) {
                $errors[] = "NAMA PRODUK tidak boleh kosong.";
            }

            // 3. Validasi QTY (angka > 0, hapus pemisah ribuan)
            $cleanQty = $this->parseNumber($rawQty);
            if ($cleanQty === null || $cleanQty <= 0) {
                $errors[] = "QTY harus berupa angka lebih besar dari 0 (nilai: '{$rawQty}').";
            }

            // 4. Validasi UOM (Normalisasi 'kg' -> 'Kilogram')
            if (empty($uom)) {
                $uom = 'Kilogram';
            } else {
                $uomTrim = trim($uom);
                if (strtolower($uomTrim) === 'kg') {
                    $uom = 'Kilogram';
                }
            }

            // 5. Validasi NO COIL (wajib diisi, no koil sama diizinkan)
            if (empty($noCoil)) {
                $errors[] = "NO COIL / ATTRIBUTE wajib diisi.";
            }

            // 6. Validasi TANGGAL: Jika kosong, fallback ke tanggal baris sebelumnya atau hari ini
            $formattedTanggal = null;
            if (!empty($rawTanggal)) {
                $formattedTanggal = $this->parseTanggal($rawTanggal);
                if (!$formattedTanggal) {
                    $errors[] = "Format TANGGAL harus valid (contoh: 24/11/2026, nilai: '{$rawTanggal}').";
                } else {
                    $lastValidTanggal = $formattedTanggal;
                }
            } else {
                // Tanggal kosong di template 2: gunakan tanggal baris sebelumnya atau tanggal hari ini
                $formattedTanggal = $lastValidTanggal ?? Carbon::today();
            }

            // 7. Validasi PANJANG (angka > 0 jika diisi, boleh kosong)
            $cleanPanjang = null;
            if (trim((string) $rawPanjang) !== '') {
                $cleanPanjang = $this->parseNumber($rawPanjang);
                if ($cleanPanjang === null || $cleanPanjang < 0) {
                    $errors[] = "PANJANG harus berupa angka positif (nilai: '{$rawPanjang}').";
                }
            }

            // 8. Validasi TIME (boleh kosong, dukung format AM/PM maupun 24 jam)
            $formattedTime = null;
            if (!empty($rawTime)) {
                $formattedTime = $this->parseTime($rawTime);
                // Jika tidak cocok format time standar, abaikan (jangan gagalkan seluruh baris)
            }

            // 9. Validasi KONDISI dan TUJUAN
            if (empty($tujuan)) {
                $tujuan = 'L01'; // Default tujuan jika tidak terdeteksi
            }

            $isValid = count($errors) === 0;
            if ($isValid) {
                $validCount++;
            } else {
                $invalidCount++;
            }

            $ritNumber = $this->extractRitNumber($keterangan);

            $processedRows[] = [
                'row_number'        => $rowNum,
                'kode'              => $kode,
                'code_product'      => $kode,
                'nama_produk'       => $namaProduk,
                'product_name'      => $namaProduk,
                'qty'               => $cleanQty ?? 0,
                'quantity'          => $cleanQty ?? 0,
                'qty_raw'           => $rawQty,
                'uom'               => $uom,
                'unit'              => $uom,
                'no_coil'           => $noCoil,
                'attribute'         => $noCoil,
                'storage_bin'       => $storageBin,
                'storagen_bin'      => $storageBin,
                'tanggal'           => $formattedTanggal ? $formattedTanggal->format('Y-m-d') : null,
                'tanggal_display'   => $formattedTanggal ? $formattedTanggal->format('d/m/Y') : $rawTanggal,
                'production'        => $formattedTanggal ? $formattedTanggal->format('d/m/Y') : $rawTanggal,
                'pengirim'          => !empty($pengirim) ? $pengirim : null,
                'no_so'             => !empty($pengirim) ? $pengirim : null,
                'panjang'           => $cleanPanjang ?? 0,
                'length'            => $cleanPanjang ?? 0,
                'panjang_raw'       => $rawPanjang,
                'time'              => $formattedTime ? $formattedTime->format('Y-m-d H:i:s') : null,
                'time_display'      => $formattedTime ? $formattedTime->format('m/d/Y H:i:s') : $rawTime,
                'time_scan'         => $formattedTime ? $formattedTime->format('m/d/Y H:i:s') : $rawTime,
                'kondisi'           => $kondisi,
                'condition'         => $kondisi,
                'tujuan'            => $tujuan,
                'loc'               => $tujuan,
                'keterangan'        => $keterangan,
                'ket'               => $keterangan,
                'rit_number'        => $ritNumber,
                'is_valid'          => $isValid,
                'errors'            => $errors,
            ];
        }

        // Hitung pengelompokan batch berdasarkan kombinasi Rit dan Tujuan (LOC)
        $batchGroups = [];
        foreach ($processedRows as $r) {
            $ritStr = $r['rit_number'] !== null ? 'Rit ' . $r['rit_number'] : 'Tanpa Rit';
            $tujuanStr = !empty($r['tujuan']) ? strtoupper(trim($r['tujuan'])) : 'TANPA LOC';
            $key = $ritStr . ' - ' . $tujuanStr;
            $batchGroups[$key] = ($batchGroups[$key] ?? 0) + 1;
        }

        return [
            'rows'         => $processedRows,
            'total_rows'   => count($processedRows),
            'valid_rows'   => $validCount,
            'invalid_rows' => $invalidCount,
            'all_valid'    => count($processedRows) > 0 && $invalidCount === 0,
            'rit_groups'   => $batchGroups,
            'batch_groups' => $batchGroups,
        ];
    }

    /**
     * Ekstrak nomor rit dari kolom keterangan (contoh: "8", "RIT 8", "T 8").
     */
    public function extractRitNumber(?string $keterangan): ?string
    {
        if ($keterangan === null) {
            return null;
        }
        $keterangan = trim($keterangan);
        if ($keterangan === '') {
            return null;
        }

        if (preg_match('/^\d+$/', $keterangan)) {
            return (string) ((int) $keterangan);
        }

        if (preg_match('/rit\s*[-#:]?\s*([a-zA-Z0-9]+)/i', $keterangan, $matches)) {
            $val = $matches[1];
            return ctype_digit($val) ? (string) ((int) $val) : strtoupper($val);
        }

        if (preg_match('/^[a-zA-Z0-9]+$/', $keterangan)) {
            return strtoupper($keterangan);
        }

        if (preg_match('/\b(\d+)\b/', $keterangan, $matches)) {
            return (string) ((int) $matches[1]);
        }

        if (preg_match('/(\d+)/', $keterangan, $matches)) {
            return (string) ((int) $matches[1]);
        }

        return null;
    }

    /**
     * Deteksi apakah baris adalah header tabel.
     */
    protected function isHeaderRow(array $cols): bool
    {
        $headerKeywords = [
            'CODE PRODUCT', 'KODE', 'PRODUCT NAME', 'NAMA PRODUK', 
            'QUANTITY', 'QTY', 'UNIT', 'UOM', 'ATTRIBUTE', 'NO COIL', 
            'STORAGEN BIN', 'STORAGE BIN', 'PRODUCTION', 'NO. SO', 'NO SO', 
            'LENGTH', 'PANJANG', 'TIME SCAN', 'CONDITION', 'LOC', 'KET'
        ];
        $matchCount = 0;
        foreach ($cols as $c) {
            $upper = strtoupper($c);
            foreach ($headerKeywords as $kw) {
                if (str_contains($upper, $kw)) {
                    $matchCount++;
                    break;
                }
            }
        }
        return $matchCount >= 2;
    }

    /**
     * Hapus pemisah ribuan (baik format Indonesia 1.017 maupun format US 1,017) dan ubah ke angka float.
     */
    public function parseNumber(?string $val): ?float
    {
        if ($val === null) return null;
        $val = trim($val);
        if ($val === '') return null;

        // Hilangkan spasi jika ada
        $val = str_replace(' ', '', $val);

        // Kasus 1: Mengandung titik dan koma (misal 1.017,50 atau 1,017.50)
        if (strpos($val, '.') !== false && strpos($val, ',') !== false) {
            if (strrpos($val, ',') > strrpos($val, '.')) {
                // Format Indonesia: 1.017,50 -> titik ribuan, koma desimal
                $val = str_replace('.', '', $val);
                $val = str_replace(',', '.', $val);
            } else {
                // Format US: 1,017.50 -> koma ribuan, titik desimal
                $val = str_replace(',', '', $val);
            }
        } elseif (strpos($val, '.') !== false) {
            // Kasus 2: Hanya mengandung titik (misal 1.017 atau 12.345.678)
            // Di Excel Indonesia, 1.017 adalah seribu tujuh belas (pemisah ribuan)
            if (preg_match('/^\d{1,3}(\.\d{3})+$/', $val)) {
                $val = str_replace('.', '', $val);
            }
        } elseif (strpos($val, ',') !== false) {
            // Kasus 3: Hanya mengandung koma (misal 1,017 atau 3,760)
            if (preg_match('/^\d{1,3}(,\d{3})+$/', $val)) {
                $val = str_replace(',', '', $val);
            } else {
                // Desimal berkoma, misal 1017,5
                $val = str_replace(',', '.', $val);
            }
        }

        $clean = preg_replace('/[^0-9.-]/', '', $val);
        if (!is_numeric($clean)) {
            return null;
        }

        return (float) $clean;
    }

    /**
     * Parsing eksplisit format TANGGAL (mendukung dd/mm/yyyy, mm/dd/yyyy, yyyy-mm-dd, maupun d/m/y).
     */
    public function parseTanggal(?string $val): ?Carbon
    {
        if (empty($val)) return null;
        $val = trim($val);

        $formats = [
            '!d/m/Y',
            '!d/m/y',
            '!m/d/Y',
            '!m/d/y',
            '!Y-m-d',
        ];

        foreach ($formats as $fmt) {
            try {
                $dt = Carbon::createFromFormat($fmt, $val);
                if ($dt) {
                    return $dt;
                }
            } catch (\Exception $e) {
                // Next format
            }
        }

        try {
            return Carbon::parse($val);
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Parsing eksplisit format TIME (mendukung format 24 jam maupun 12 jam AM/PM, misal 10/26/26 3:46 PM).
     */
    public function parseTime(?string $val): ?Carbon
    {
        if (empty($val)) return null;
        $val = trim($val);

        $formats = [
            'm/d/Y H:i:s',
            'm/d/Y H:i',
            'm/d/Y g:i:s A',
            'm/d/Y g:i A',
            'm/d/y g:i:s A',
            'm/d/y g:i A',
            'd/m/Y H:i:s',
            'd/m/Y H:i',
            'd/m/Y g:i:s A',
            'd/m/Y g:i A',
            'Y-m-d H:i:s',
            'Y-m-d g:i A',
        ];

        foreach ($formats as $fmt) {
            try {
                $dt = Carbon::createFromFormat($fmt, $val);
                if ($dt) {
                    return $dt;
                }
            } catch (\Exception $e) {
                // Next format
            }
        }

        try {
            return Carbon::parse($val);
        } catch (\Exception $e) {
            return null;
        }
    }
}
