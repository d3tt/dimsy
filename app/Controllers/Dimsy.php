<?php

namespace App\Controllers;

class Dimsy extends BaseController
{
    private const INTERNAL_TABLES = [
        'riwayat_upload_sistem',
        'migrations',
        'ci_sessions',
    ];

    private const PENDUKUNG_TABLES = [
        'data_pengeluaran',
        'informasi_usaha',
        'stok_kapasitas_dummy',
        'ringkasan_kategori',
        'ringkasan_kanal',
    ];

    private function ambilDataMysql(): array
    {
        $tablesInfo     = [];
        $produkAktif    = 0;
        $jumlahKategori = 0;
        $jumlahOutlet   = 0;
        $daftarOutlet   = [];
        $dbError        = null;

        try {
            $db     = \Config\Database::connect();
            $dbName = $db->getDatabase();

            $rows = $db->query(
                "SELECT TABLE_NAME, UPDATE_TIME, CREATE_TIME
                 FROM information_schema.TABLES
                 WHERE TABLE_SCHEMA = ?
                 ORDER BY TABLE_NAME ASC",
                [$dbName]
            )->getResultArray();

            foreach ($rows as $r) {
                $rawName = (string) $r['TABLE_NAME'];
                $tbl     = strtolower($rawName);

                // Kecualikan tabel internal sistem/log agar jumlah tabel tetap 15
                if (in_array($tbl, self::INTERNAL_TABLES, true)) {
                    continue;
                }

                $countRow = $db->query("SELECT COUNT(*) AS total FROM `{$rawName}`")->getRowArray();
                $waktuRaw = $r['UPDATE_TIME'] ?: $r['CREATE_TIME'];

                $tablesInfo[$tbl] = [
                    'nama'       => $rawName,
                    'baris'      => (int) ($countRow['total'] ?? 0),
                    'diperbarui' => $waktuRaw ? date('d M Y', strtotime($waktuRaw)) : '-',
                ];
            }

            if (isset($tablesInfo['fix_data_produk'])) {
                $produkAktif    = $tablesInfo['fix_data_produk']['baris'];
                $kat            = $db->query("SELECT COUNT(DISTINCT TRIM(kategori_produk)) AS total FROM `fix_data_produk` WHERE kategori_produk IS NOT NULL")->getRowArray();
                $jumlahKategori = (int) ($kat['total'] ?? 0);
            }

            if (isset($tablesInfo['fix_data_penjualan_produk'])) {
                $outlets      = $db->query("SELECT DISTINCT TRIM(tempat_penjualan) AS outlet FROM `fix_data_penjualan_produk` WHERE tempat_penjualan IS NOT NULL AND TRIM(tempat_penjualan) != ''")->getResultArray();
                $daftarOutlet = array_values(array_unique(array_column($outlets, 'outlet')));
                $jumlahOutlet = count($daftarOutlet);
            }
        } catch (\Throwable $e) {
            $dbError = $e->getMessage();
        }

        return [
            'tablesInfo'     => $tablesInfo,
            'produkAktif'    => $produkAktif,
            'jumlahKategori' => $jumlahKategori,
            'jumlahOutlet'   => $jumlahOutlet,
            'daftarOutlet'   => $daftarOutlet,
            'dbError'        => $dbError,
        ];
    }

    public function home()
    {
        return view('home_landing');
    }

    public function index()
    {
        $dbData = $this->ambilDataMysql();
        $tabelUtama = array_filter(
            $dbData['tablesInfo'],
            static fn($_, $key) => ! in_array(strtolower((string) $key), self::INTERNAL_TABLES, true),
            ARRAY_FILTER_USE_BOTH
        );

        return view('dimsy_chat', [
            'tablesMysql'  => array_values($tabelUtama),
            'totalTabelDb' => count($tabelUtama),
        ]);
    }

    public function dashboardView()
    {
        return view('dashboard/index');
    }

    public function apiChat()
    {
        $rawBody = (string) $this->request->getBody();
        if (trim($rawBody) === '') {
            $jsonArr = $this->request->getJSON(true);
            $rawBody = json_encode(is_array($jsonArr) ? $jsonArr : [], JSON_UNESCAPED_UNICODE);
        }

        $aiBaseUrl = rtrim((string) (getenv('AI_BACKEND_URL') ?: 'http://127.0.0.1:8000'), '/');
        $client    = \Config\Services::curlrequest();

        try {
            $response = $client->post($aiBaseUrl . '/api/chat', [
                'headers'     => ['Content-Type' => 'application/json'],
                'body'        => $rawBody,
                'http_errors' => false,
                'timeout'     => 60,
            ]);

            return $this->response
                ->setStatusCode($response->getStatusCode())
                ->setContentType('application/json')
                ->setBody($response->getBody());
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(500)->setJSON([
                'status'  => 'error',
                'jawaban' => 'Mohon maaf ya Owner, server AI belum merespons saat ini. Pastikan backend Python sudah berjalan ya.',
                'message' => $e->getMessage(),
            ]);
        }
    }

    public function dataSistem()
    {
        $dbData     = $this->ambilDataMysql();
        $tablesInfo = $dbData['tablesInfo'];

        $definisiAgent = [
            [
                'id'        => 'sentimen',
                'nama'      => 'Agent Sentiment',
                'algoritma' => 'TF-IDF + Naive Bayes',
                'tabel'     => ['ulasan_pelanggan', 'ringkasan_kategori', 'ringkasan_kanal'],
            ],
            [
                'id'        => 'produk',
                'nama'      => 'Agent Product',
                'algoritma' => 'DFS + Expert System',
                'tabel'     => ['fix_data_produk', 'hpp_produk_aktual', 'fix_data_penjualan_produk'],
            ],
            [
                'id'        => 'penjualan',
                'nama'      => 'Agent Sales',
                'algoritma' => 'BFS + ANN',
                'tabel'     => ['fix_data_penjualan_produk', 'rekap_penjualan', 'rekap_keuangan'],
            ],
            [
                'id'        => 'marketing',
                'nama'      => 'Agent Marketing',
                'algoritma' => 'GA + Rule-Based',
                'tabel'     => ['fix_data_penjualan_produk', 'rekap_penjualan', 'hpp_produk_aktual', 'informasi_usaha'],
            ],
            [
                'id'        => 'resep',
                'nama'      => 'Agent Recipe',
                'algoritma' => 'Expert System',
                'tabel'     => ['komposisi_produk', 'data_bahanbaku', 'stok_gudang_dummy'],
            ],
            [
                'id'        => 'stok',
                'nama'      => 'Agent Inventory',
                'algoritma' => 'DFS + Evolutionary',
                'tabel'     => ['stok_gudang_dummy', 'pergerakan_stok_dummy', 'stok_kapasitas_dummy'],
            ],
            [
                'id'        => 'foodwaste',
                'nama'      => 'Agent Food Waste',
                'algoritma' => 'Fuzzy Logic',
                'tabel'     => ['pergerakan_stok_dummy', 'data_bahanbaku', 'data_pengeluaran', 'hpp_produk_aktual'],
            ],
        ];

        $ringkasanAgent  = [];
        $agentAktifCount = 0;

        foreach ($definisiAgent as $ag) {
            $tabelTersedia   = [];
            $tabelBelumAda   = [];
            $totalBarisAgent = 0;
            $tglTerbaru      = '-';

            foreach ($ag['tabel'] as $namaTbl) {
                if (isset($tablesInfo[$namaTbl])) {
                    $info            = $tablesInfo[$namaTbl];
                    $tabelTersedia[] = $info;
                    $totalBarisAgent += $info['baris'];
                    $tglTerbaru      = $info['diperbarui'];
                } else {
                    $tabelBelumAda[] = $namaTbl;
                }
            }

            if (count($tabelTersedia) > 0) {
                $agentAktifCount++;
            }

            $ringkasanAgent[] = [
                'id'             => $ag['id'],
                'nama'           => $ag['nama'],
                'algoritma'      => $ag['algoritma'],
                'tabel_tersedia' => $tabelTersedia,
                'tabel_belum'    => $tabelBelumAda,
                'jumlah_dataset' => count($tabelTersedia),
                'total_baris'    => $totalBarisAgent,
                'diperbarui'     => $tglTerbaru,
            ];
        }

        // Tambahkan baris Data Lainnya tepat di bawah Agent Food Waste
        $tabelLainnya = [];
        $tglLainnya   = '-';
        foreach (self::PENDUKUNG_TABLES as $key) {
            if (isset($tablesInfo[$key])) {
                $info = $tablesInfo[$key];
                $tabelLainnya[] = $info;
                if ($info['diperbarui'] !== '-') {
                    $tglLainnya = $info['diperbarui'];
                }
            }
        }

        if (! empty($tabelLainnya)) {
            $ringkasanAgent[] = [
                'id'             => 'lainnya',
                'nama'           => 'Data Lainnya',
                'algoritma'      => 'Tabel Pendukung',
                'tabel_tersedia' => $tabelLainnya,
                'tabel_belum'    => [],
                'jumlah_dataset' => count($tabelLainnya),
                'total_baris'    => array_sum(array_column($tabelLainnya, 'baris')),
                'diperbarui'     => $tglLainnya,
            ];
        }

        return view('data_sistem', [
            'ringkasanAgent'  => $ringkasanAgent,
            'tablesInfo'      => $tablesInfo,
            'totalTabelDb'    => count($tablesInfo),
            'agentAktifCount' => $agentAktifCount,
            'produkAktif'     => $dbData['produkAktif'],
            'jumlahKategori'  => $dbData['jumlahKategori'],
            'jumlahOutlet'    => $dbData['jumlahOutlet'],
            'daftarOutlet'    => $dbData['daftarOutlet'],
            'dbError'         => $dbData['dbError'],
        ]);
    }

    public function detailTabel(string $namaTabel)
    {
        try {
            $db     = \Config\Database::connect();
            $dbName = $db->getDatabase();

            // Validasi whitelist: hanya boleh baca tabel yang benar-benar ada di database 'dimsy'
            $validTable = $db->query(
                "SELECT TABLE_NAME
                 FROM information_schema.TABLES
                 WHERE TABLE_SCHEMA = ? AND LOWER(TABLE_NAME) = LOWER(?)",
                [$dbName, $namaTabel]
            )->getRowArray();

            if (! $validTable) {
                return $this->response->setStatusCode(404)->setJSON([
                    'status'  => 'error',
                    'message' => 'Tabel tidak ditemukan di database dimsy.',
                ]);
            }

            $realTable = $validTable['TABLE_NAME'];
            $colsMeta  = $db->query("SHOW COLUMNS FROM `{$realTable}`")->getResultArray();
            $columns   = array_column($colsMeta, 'Field');

            $search = trim((string) $this->request->getGet('q'));
            $page   = max(1, (int) ($this->request->getGet('page') ?? 1));
            $limit  = min(100, max(10, (int) ($this->request->getGet('limit') ?? 50)));
            $offset = ($page - 1) * $limit;

            $whereSql = '';
            $bindings = [];

            if ($search !== '' && ! empty($columns)) {
                $likes = [];
                foreach ($columns as $col) {
                    $likes[]    = "CAST(`{$col}` AS CHAR) LIKE ?";
                    $bindings[] = '%' . $search . '%';
                }
                $whereSql = ' WHERE ' . implode(' OR ', $likes);
            }

            // Jika tombol Unduh Tabel .csv diklik
            if ($this->request->getGet('export') === 'csv') {
                $allRows = $db->query("SELECT * FROM `{$realTable}`{$whereSql}", $bindings)->getResultArray();
                $fp = fopen('php://temp', 'r+');
                fputcsv($fp, $columns);
                foreach ($allRows as $r) {
                    $line = [];
                    foreach ($columns as $col) {
                        $line[] = $r[$col] ?? '';
                    }
                    fputcsv($fp, $line);
                }
                rewind($fp);
                $csvContent = stream_get_contents($fp);
                fclose($fp);

                return $this->response
                    ->setHeader('Content-Type', 'text/csv; charset=utf-8')
                    ->setHeader('Content-Disposition', 'attachment; filename="' . $realTable . '.csv"')
                    ->setBody("\xEF\xBB\xBF" . $csvContent);
            }

            $totalRow   = $db->query("SELECT COUNT(*) AS total FROM `{$realTable}`{$whereSql}", $bindings)->getRowArray();
            $total      = (int) ($totalRow['total'] ?? 0);
            $totalPages = max(1, (int) ceil($total / $limit));

            if ($page > $totalPages) {
                $page   = $totalPages;
                $offset = ($page - 1) * $limit;
            }

            $pageBindings = array_merge($bindings, [$limit, $offset]);
            $rows = $db->query(
                "SELECT * FROM `{$realTable}`{$whereSql} LIMIT ? OFFSET ?",
                $pageBindings
            )->getResultArray();

            return $this->response->setJSON([
                'status'      => 'success',
                'table'       => $realTable,
                'columns'     => $columns,
                'rows'        => $rows,
                'total'       => $total,
                'page'        => $page,
                'limit'       => $limit,
                'total_pages' => $totalPages,
            ]);
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(500)->setJSON([
                'status'  => 'error',
                'message' => $e->getMessage(),
            ]);
        }
    }

    public function uploadData()
    {
        $files = $this->request->getFileMultiple('files');

        if (empty($files)) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'Tidak ada file yang diterima.',
            ]);
        }

        $uploadPath = WRITEPATH . 'uploads/datasets/';
        if (! is_dir($uploadPath)) {
            mkdir($uploadPath, 0755, true);
        }

        $savedFiles = [];
        $totalBaris = 0;

        foreach ($files as $file) {
            if ($file->isValid() && ! $file->hasMoved()) {
                $ext = strtolower($file->getClientExtension());
                if (! in_array($ext, ['csv', 'xlsx', 'xls'], true)) {
                    continue;
                }

                $namaAsli = $file->getClientName();
                $namaBaru = date('Ymd_His_') . $file->getRandomName();
                $file->move($uploadPath, $namaBaru);

                $baris = 0;
                if ($ext === 'csv' && ($handle = fopen($uploadPath . $namaBaru, 'r')) !== false) {
                    fgetcsv($handle);
                    while (($row = fgetcsv($handle)) !== false) {
                        if (count(array_filter($row)) > 0) {
                            $baris++;
                        }
                    }
                    fclose($handle);
                }

                $totalBaris += $baris;
                $savedFiles[] = [
                    'nama'  => $namaAsli,
                    'path'  => 'writable/uploads/datasets/' . $namaBaru,
                    'baris' => $baris,
                ];
            }
        }

        return $this->response->setJSON([
            'status'      => 'success',
            'total_file'  => count($savedFiles),
            'total_baris' => $totalBaris,
            'files'       => $savedFiles,
        ]);
    }
}