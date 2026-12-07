<?php

namespace App\Controllers;

class DataSistem extends BaseController
{
    private const SYSTEM_TABLES = [
        'riwayat_upload_sistem',
        'migrations',
        'ci_sessions',
    ];

    /**
     * Pemetaan alternatif nama sheet/file ke nama tabel di database MySQL `dimsy`.
     */
    private const SHEET_ALIASES = [
        'data_produk'           => 'fix_data_produk',
        'data_penjualan_produk' => 'fix_data_penjualan_produk',
    ];

    private function db()
    {
        return \Config\Database::connect();
    }

    private function isSafeIdentifier(string $name): bool
    {
        return (bool) preg_match('/^[a-zA-Z0-9_]+$/', $name);
    }

    private function getDataTables(): array
    {
        $db = $this->db();
        $out = [];
        foreach ($db->listTables() as $tbl) {
            $tblName = (string) $tbl;
            if ($this->isSafeIdentifier($tblName) && ! in_array(strtolower($tblName), self::SYSTEM_TABLES, true)) {
                $out[] = $tblName;
            }
        }
        return $out;
    }

    private function ensureTrackingSchema(): void
    {
        $db = $this->db();

        $db->query("
            CREATE TABLE IF NOT EXISTS `riwayat_upload_sistem` (
                `id_upload` VARCHAR(40) NOT NULL,
                `nama_file` VARCHAR(255) NOT NULL,
                `ukuran_kb` DECIMAL(10,1) NOT NULL DEFAULT 0,
                `daftar_tabel` TEXT NULL,
                `total_baris` INT NOT NULL DEFAULT 0,
                `uploaded_at` DATETIME NOT NULL,
                PRIMARY KEY (`id_upload`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        foreach ($this->getDataTables() as $table) {
            if (! $db->fieldExists('upload_batch_id', $table)) {
                $db->query("ALTER TABLE `{$table}` ADD COLUMN `upload_batch_id` VARCHAR(40) NULL DEFAULT NULL");
            }
        }
    }

    private function clearAiCaches(): void
    {
        $tmp = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR);
        foreach (glob($tmp . DIRECTORY_SEPARATOR . 'dimsy_*_cache.json') ?: [] as $file) {
            @unlink($file);
        }
    }

    private function colLettersToIndex(string $letters): int
    {
        $letters = strtoupper($letters);
        $num = 0;
        for ($i = 0, $len = strlen($letters); $i < $len; $i++) {
            $num = $num * 26 + (ord($letters[$i]) - 64);
        }
        return max(0, $num - 1);
    }

    private function deleteDirectoryRecursive(string $dir): void
    {
        if (! is_dir($dir)) {
            return;
        }
        $items = scandir($dir) ?: [];
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $path = $dir . DIRECTORY_SEPARATOR . $item;
            if (is_dir($path)) {
                $this->deleteDirectoryRecursive($path);
            } else {
                @unlink($path);
            }
        }
        @rmdir($dir);
    }

    /**
     * Ekstrak arsip .xlsx ke folder sementara tanpa ekstensi ZipArchive (Windows PowerShell / Unix unzip).
     */
    private function extractXlsxWithoutZipArchive(string $filePath): ?string
    {
        $tmpDir = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'dimsy_xlsx_' . uniqid('', true);
        if (! @mkdir($tmpDir, 0755, true) && ! is_dir($tmpDir)) {
            return null;
        }

        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            $psFile = str_replace("'", "''", $filePath);
            $psDest = str_replace("'", "''", $tmpDir);
            $cmd = "powershell -NoProfile -NonInteractive -Command \"Add-Type -AssemblyName System.IO.Compression.FileSystem; [System.IO.Compression.ZipFile]::ExtractToDirectory('{$psFile}', '{$psDest}')\"";
            @exec($cmd, $out, $code);
        } else {
            $escFile = escapeshellarg($filePath);
            $escDest = escapeshellarg($tmpDir);
            @exec("unzip -q -o {$escFile} -d {$escDest}", $out, $code);
        }

        if (($code ?? 1) !== 0 || ! is_file($tmpDir . DIRECTORY_SEPARATOR . 'xl' . DIRECTORY_SEPARATOR . 'workbook.xml')) {
            $this->deleteDirectoryRecursive($tmpDir);
            return null;
        }

        return $tmpDir;
    }

    private function readXlsxSheets(string $filePath): array
    {
        $zip = null;
        $extractedDir = null;

        if (class_exists(\ZipArchive::class)) {
            $zip = new \ZipArchive();
            if ($zip->open($filePath) !== true) {
                throw new \RuntimeException('File Excel (.xlsx) tidak dapat dibuka.');
            }
        } else {
            $extractedDir = $this->extractXlsxWithoutZipArchive($filePath);
            if ($extractedDir === null) {
                throw new \RuntimeException('File .xlsx gagal dibaca karena ekstensi ZipArchive tidak aktif dan ekstraksi cadangan tidak tersedia. Gunakan file .csv atau aktifkan extension=zip di php.ini.');
            }
        }

        $readEntry = static function (string $entryName) use ($zip, $extractedDir) {
            if ($zip !== null) {
                return $zip->getFromName($entryName);
            }
            $fullPath = $extractedDir . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $entryName);
            return is_file($fullPath) ? file_get_contents($fullPath) : false;
        };

        $sharedStrings = [];
        $ssXmlStr = $readEntry('xl/sharedStrings.xml');
        if ($ssXmlStr !== false) {
            $ssXml = @simplexml_load_string($ssXmlStr);
            if ($ssXml !== false && isset($ssXml->si)) {
                foreach ($ssXml->si as $si) {
                    if (isset($si->t)) {
                        $sharedStrings[] = (string) $si->t;
                    } elseif (isset($si->r)) {
                        $buf = '';
                        foreach ($si->r as $run) {
                            $buf .= (string) ($run->t ?? '');
                        }
                        $sharedStrings[] = $buf;
                    } else {
                        $sharedStrings[] = '';
                    }
                }
            }
        }

        $relsMap = [];
        $relsStr = $readEntry('xl/_rels/workbook.xml.rels');
        if ($relsStr !== false) {
            $relsXml = @simplexml_load_string($relsStr);
            if ($relsXml !== false) {
                foreach ($relsXml->Relationship as $rel) {
                    $id = (string) $rel['Id'];
                    $target = ltrim((string) $rel['Target'], '/');
                    if (! str_starts_with($target, 'xl/')) {
                        $target = 'xl/' . $target;
                    }
                    $relsMap[$id] = $target;
                }
            }
        }

        $wbStr = $readEntry('xl/workbook.xml');
        if ($wbStr === false) {
            if ($zip !== null) {
                $zip->close();
            }
            if ($extractedDir !== null) {
                $this->deleteDirectoryRecursive($extractedDir);
            }
            throw new \RuntimeException('Struktur workbook.xml tidak ditemukan di dalam file.');
        }

        $wbXml = @simplexml_load_string($wbStr);
        $sheetsResult = [];

        if ($wbXml !== false && isset($wbXml->sheets->sheet)) {
            $idxFallback = 1;
            foreach ($wbXml->sheets->sheet as $sheetNode) {
                $sheetName = (string) $sheetNode['name'];
                $rAttrs = $sheetNode->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships');
                $rId = isset($rAttrs['id']) ? (string) $rAttrs['id'] : '';
                $sheetPath = ($rId !== '' && isset($relsMap[$rId]))
                    ? $relsMap[$rId]
                    : "xl/worksheets/sheet{$idxFallback}.xml";
                $idxFallback++;

                $wsStr = $readEntry($sheetPath);
                if ($wsStr === false) {
                    continue;
                }

                $wsXml = @simplexml_load_string($wsStr);
                if ($wsXml === false || ! isset($wsXml->sheetData->row)) {
                    continue;
                }

                $rows = [];
                foreach ($wsXml->sheetData->row as $rowNode) {
                    $rowArr = [];
                    $maxCol = -1;
                    foreach ($rowNode->c as $cNode) {
                        $ref = (string) ($cNode['r'] ?? '');
                        $colIdx = preg_match('/^([A-Z]+)/i', $ref, $m)
                            ? $this->colLettersToIndex($m[1])
                            : ($maxCol + 1);
                        $maxCol = max($maxCol, $colIdx);

                        $type = (string) ($cNode['t'] ?? '');
                        $val = '';
                        if ($type === 's') {
                            $ssIdx = (int) ($cNode->v ?? 0);
                            $val = $sharedStrings[$ssIdx] ?? '';
                        } elseif ($type === 'inlineStr') {
                            if (isset($cNode->is->t)) {
                                $val = (string) $cNode->is->t;
                            } elseif (isset($cNode->is->r)) {
                                foreach ($cNode->is->r as $run) {
                                    $val .= (string) ($run->t ?? '');
                                }
                            }
                        } else {
                            $val = isset($cNode->v) ? (string) $cNode->v : '';
                        }
                        $rowArr[$colIdx] = $val;
                    }

                    if ($maxCol >= 0) {
                        $fullRow = [];
                        for ($i = 0; $i <= $maxCol; $i++) {
                            $fullRow[] = $rowArr[$i] ?? null;
                        }
                        $rows[] = $fullRow;
                    }
                }

                $sheetsResult[$sheetName] = $rows;
            }
        }

        if ($zip !== null) {
            $zip->close();
        }
        if ($extractedDir !== null) {
            $this->deleteDirectoryRecursive($extractedDir);
        }

        return $sheetsResult;
    }

    private function readCsvRows(string $filePath): array
    {
        $rows = [];
        if (($handle = fopen($filePath, 'r')) !== false) {
            $firstLine = fgets($handle);
            $delimiter = (is_string($firstLine) && substr_count($firstLine, ';') > substr_count($firstLine, ','))
                ? ';'
                : ',';
            rewind($handle);
            while (($data = fgetcsv($handle, 0, $delimiter)) !== false) {
                $rows[] = $data;
            }
            fclose($handle);
        }
        return $rows;
    }

    public function status()
    {
        $this->ensureTrackingSchema();
        $db = $this->db();

        $tablesInfo = [];
        foreach ($this->getDataTables() as $tbl) {
            $totalRow = $db->table($tbl)->countAllResults();
            $uploadedRow = $db->table($tbl)->where('upload_batch_id IS NOT NULL', null, false)->countAllResults();
            $tablesInfo[] = [
                'nama_tabel'   => $tbl,
                'total_baris'  => $totalRow,
                'baris_upload' => $uploadedRow,
                'baris_awal'   => max(0, $totalRow - $uploadedRow),
            ];
        }

        $uploads = $db->table('riwayat_upload_sistem')
            ->orderBy('uploaded_at', 'DESC')
            ->get()
            ->getResultArray();

        return $this->response->setJSON([
            'status'  => 'ok',
            'tables'  => $tablesInfo,
            'uploads' => $uploads,
        ]);
    }

    public function upload()
    {
        $this->ensureTrackingSchema();

        $file = $this->request->getFile('file_data') ?: $this->request->getFile('file');
        if (! $file) {
            $multi = $this->request->getFileMultiple('files');
            if (is_array($multi) && isset($multi[0]) && $multi[0]->isValid()) {
                $file = $multi[0];
            }
        }
        if (! $file) {
            foreach ($this->request->getFiles() as $f) {
                if (is_array($f) && isset($f[0]) && $f[0]->isValid()) {
                    $file = $f[0];
                    break;
                }
                if (is_object($f) && method_exists($f, 'isValid') && $f->isValid()) {
                    $file = $f;
                    break;
                }
            }
        }

        if (! $file || ! $file->isValid()) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'File tidak valid atau belum dipilih.',
            ]);
        }

        $ext = strtolower($file->getClientExtension());
        if (! in_array($ext, ['xlsx', 'csv'], true)) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'Format file harus .xlsx atau .csv.',
            ]);
        }

        $db = $this->db();
        $tableMap = [];
        foreach ($this->getDataTables() as $t) {
            $tableMap[strtolower($t)] = $t;
        }
        foreach (self::SHEET_ALIASES as $alias => $realTbl) {
            if (isset($tableMap[strtolower($realTbl)])) {
                $tableMap[strtolower($alias)] = $tableMap[strtolower($realTbl)];
            }
        }

        $batchId = 'UPL-' . date('Ymd-His') . '-' . random_int(100, 999);
        $origName = $file->getClientName();
        $sizeKb = round($file->getSizeByUnit('kb'), 1);

        try {
            if ($ext === 'csv') {
                $baseName = pathinfo($origName, PATHINFO_FILENAME);
                $sheets = [$baseName => $this->readCsvRows($file->getTempName())];
            } else {
                $sheets = $this->readXlsxSheets($file->getTempName());
            }
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'Gagal membaca file: ' . $e->getMessage(),
            ]);
        }

        $affectedTables = [];
        $totalInserted = 0;

        $db->transStart();
        foreach ($sheets as $sheetName => $rows) {
            $sheetKey = strtolower(trim((string) $sheetName));
            if (! isset($tableMap[$sheetKey]) || count($rows) < 2) {
                continue;
            }

            $targetTable = $tableMap[$sheetKey];
            $dbFields = array_flip($db->getFieldNames($targetTable));

            $headerIdx = 0;
            $nonEmpty0 = array_filter($rows[0], static fn($v) => $v !== null && trim((string) $v) !== '');
            if (count($nonEmpty0) === 0 && isset($rows[1])) {
                $headerIdx = 1;
            }

            $headers = array_map(static fn($h) => trim((string) $h), $rows[$headerIdx]);
            $batchInsert = [];

            for ($r = $headerIdx + 1, $max = count($rows); $r < $max; $r++) {
                $rawRow = $rows[$r];
                $record = [];
                $hasData = false;

                foreach ($headers as $colIdx => $colName) {
                    if ($colName === '' || ! isset($dbFields[$colName]) || $colName === 'upload_batch_id') {
                        continue;
                    }
                    $val = $rawRow[$colIdx] ?? null;
                    if (is_string($val)) {
                        $val = trim($val);
                    }
                    if ($val !== null && (string) $val !== '') {
                        $hasData = true;
                    }

                    if (
                        is_numeric($val)
                        && (str_contains($colName, 'tanggal') || str_contains($colName, 'update'))
                        && (float) $val > 20000
                        && (float) $val < 100000
                    ) {
                        $unixTs = (int) round(((float) $val - 25569) * 86400);
                        $val = gmdate('Y-m-d', $unixTs);
                    }

                    $record[$colName] = ($val === '' || $val === null) ? null : $val;
                }

                if (! $hasData) {
                    continue;
                }

                $record['upload_batch_id'] = $batchId;
                $batchInsert[] = $record;
            }

            if (! empty($batchInsert)) {
                foreach (array_chunk($batchInsert, 250) as $chunk) {
                    $db->table($targetTable)->ignore(true)->insertBatch($chunk);
                }
                $cnt = count($batchInsert);
                $affectedTables[] = "{$targetTable} ({$cnt})";
                $totalInserted += $cnt;
            }
        }
        $db->transComplete();

        if ($db->transStatus() === false) {
            return $this->response->setStatusCode(500)->setJSON([
                'status'  => 'error',
                'message' => 'Terjadi kesalahan transaksi saat menyimpan data ke database.',
            ]);
        }

        if ($totalInserted === 0) {
            return $this->response->setStatusCode(422)->setJSON([
                'status'  => 'error',
                'message' => 'Tidak ada sheet/kolom yang cocok dengan tabel di Data Sistem atau data sudah pernah diunggah.',
            ]);
        }

        $db->table('riwayat_upload_sistem')->insert([
            'id_upload'    => $batchId,
            'nama_file'    => $origName,
            'ukuran_kb'    => $sizeKb,
            'daftar_tabel' => implode(', ', $affectedTables),
            'total_baris'  => $totalInserted,
            'uploaded_at'  => date('Y-m-d H:i:s'),
        ]);

        $this->clearAiCaches();

        return $this->response->setJSON([
            'status'       => 'ok',
            'id_upload'    => $batchId,
            'total_baris'  => $totalInserted,
            'daftar_tabel' => $affectedTables,
            'message'      => "Berhasil mengunggah {$totalInserted} baris ke " . count($affectedTables) . ' tabel.',
        ]);
    }

    public function hapusUpload()
    {
        $this->ensureTrackingSchema();
        $payload = $this->request->getJSON(true) ?: $this->request->getPost();
        $idUpload = trim((string) ($payload['id_upload'] ?? ''));

        if ($idUpload === '') {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'ID batch upload tidak valid.',
            ]);
        }

        $db = $this->db();
        $deletedRows = 0;

        $db->transStart();
        foreach ($this->getDataTables() as $tbl) {
            $db->table($tbl)->where('upload_batch_id', $idUpload)->delete();
            $deletedRows += max(0, $db->affectedRows());
        }
        $db->table('riwayat_upload_sistem')->where('id_upload', $idUpload)->delete();
        $db->transComplete();

        if ($db->transStatus() === false) {
            return $this->response->setStatusCode(500)->setJSON([
                'status'  => 'error',
                'message' => 'Gagal menghapus data batch upload dari database.',
            ]);
        }

        $this->clearAiCaches();

        return $this->response->setJSON([
            'status'  => 'ok',
            'message' => "Batch upload {$idUpload} ({$deletedRows} baris) berhasil dihapus.",
        ]);
    }

    public function hapusTabel()
    {
        $this->ensureTrackingSchema();
        $payload = $this->request->getJSON(true) ?: $this->request->getPost();
        $namaTabel = trim((string) ($payload['nama_tabel'] ?? ''));
        $mode = trim((string) ($payload['mode'] ?? 'upload_only'));

        $allowed = $this->getDataTables();
        if (! in_array($namaTabel, $allowed, true)) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'Nama tabel tidak dikenali atau dilindungi sistem.',
            ]);
        }

        $db = $this->db();

        $db->transStart();
        if ($mode === 'all') {
            $db->table($namaTabel)->truncate();
            $msg = "Seluruh isi tabel {$namaTabel} berhasil dikosongkan.";
        } else {
            $db->table($namaTabel)->where('upload_batch_id IS NOT NULL', null, false)->delete();
            $cnt = max(0, $db->affectedRows());
            $msg = "Sebanyak {$cnt} baris hasil upload pada tabel {$namaTabel} berhasil dihapus.";
        }

        $uploads = $db->table('riwayat_upload_sistem')->get()->getResultArray();
        foreach ($uploads as $u) {
            $sisa = 0;
            foreach ($allowed as $tbl) {
                $sisa += $db->table($tbl)->where('upload_batch_id', $u['id_upload'])->countAllResults();
            }
            if ($sisa === 0) {
                $db->table('riwayat_upload_sistem')->where('id_upload', $u['id_upload'])->delete();
            }
        }
        $db->transComplete();

        if ($db->transStatus() === false) {
            return $this->response->setStatusCode(500)->setJSON([
                'status'  => 'error',
                'message' => 'Gagal memperbarui data tabel.',
            ]);
        }

        $this->clearAiCaches();

        return $this->response->setJSON([
            'status'  => 'ok',
            'message' => $msg,
        ]);
    }
}