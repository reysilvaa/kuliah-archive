<?php

namespace App\Http\Controllers;

use App\Helpers\Koperasi\Report\DebitKreditReport;
use App\Helpers\Koperasi\Report\PinjamanReport;
use App\Helpers\Koperasi\Report\PotonganReport;
use App\Helpers\Koperasi\Report\ShuReport;
use App\Helpers\Koperasi\Report\TransferReport;
use App\Helpers\Koperasi\ValidationHelper;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;

class ReportrekapController extends MSJBaseController
{
    private array $reportConfig = [
        'pinjaman' => [
            'title' => 'Laporan Pinjaman',
            'class' => PinjamanReport::class,
            'icon' => 'fas fa-money-bill-wave',
        ],
        'shu' => [
            'title' => 'Laporan SHU',
            'class' => ShuReport::class,
            'icon' => 'fas fa-trophy',
        ],
        'potongan' => [
            'title' => 'Laporan Potongan',
            'class' => PotonganReport::class,
            'icon' => 'fas fa-cut',
        ],
        'debitkredit' => [
            'title' => 'Laporan Debit & Kredit',
            'class' => DebitKreditReport::class,
            'icon' => 'fas fa-exchange-alt',
        ],
        'transfer' => [
            'title' => 'Laporan Transfer',
            'class' => TransferReport::class,
            'icon' => 'fas fa-paper-plane',
        ],
    ];

    public function index($data)
    {
        $data = $this->initialize($data);

        if (in_array('anggot', $data['users_rules'])) {
            return $this->error($data, 'Anggota tidak memiliki akses untuk menu laporan');
        }

        $data['report_types'] = $this->reportConfig;
        $this->log('V', $data['dmenu'], 'Akses Report Rekap Dashboard');

        return view($data['url'], $data);
    }

    public function show($data)
    {
        $data = $this->initialize($data);

        $type = $data['idencrypt'];

        if (! isset($this->reportConfig[$type])) {
            return $this->error($data, 'Tipe laporan tidak valid');
        }

        if (in_array('anggot', $data['users_rules'])) {
            return $this->error($data, 'Anggota tidak memiliki akses untuk menu laporan');
        }

        $config = $this->reportConfig[$type];
        $data['url_menu_dashboard'] = $data['url_menu'];
        $data['url'] = 'KOP006.reportrekap.show';
        $data['title_menu'] = $config['title'];
        $data['report_type'] = $type;

        $data['table_header'] = DB::table('sys_table')
            ->where('dmenu', 'KOP601')
            ->where(function ($query) use ($type) {
                $query->whereRaw('FIND_IN_SET(?, note) > 0', [$type]);
            })
            ->orderBy('urut')
            ->get();

        $sessionKey = 'generated_report_'.$type;
        $generatedData = Session::get($sessionKey);

        if ($generatedData) {
            $allData = collect($generatedData['data']);
            $perPage = 15;
            $currentPage = request()->get('page', 1);

            $paginatedData = new LengthAwarePaginator(
                $allData->forPage($currentPage, $perPage),
                $allData->count(),
                $perPage,
                $currentPage,
                [
                    'path' => request()->url(),
                    'pageName' => 'page',
                ]
            );

            $data['report_data'] = $paginatedData;
            $data['report_totals'] = $this->calculateTotals($allData->toArray(), $type);
            $data['summary'] = $generatedData['summary'];
            $data['applied_filters'] = $generatedData['filters'];
            $data['generated_at'] = $generatedData['generated_at'];
            $data['generated_by'] = $generatedData['generated_by'];
            $this->log('V', $data['dmenu'], 'Akses '.$config['title']);
        } else {
            // Auto-generate report for transfer type with current month and year
            if ($type === 'transfer') {
                $request = request();
                $request->merge([
                    'bulan' => date('m'),
                    'tahun' => date('Y'),
                ]);

                // Generate report data directly without returning JSON
                $config = $this->reportConfig[$type];
                try {
                    $reportData = $config['class']::generate($request);

                    Session::put('generated_report_'.$type, [
                        'data' => $reportData['data'],
                        'summary' => $reportData['summary'],
                        'filters' => $reportData['filters'],
                        'generated_at' => now(),
                        'generated_by' => $this->getUsername(),
                    ]);

                    // Redirect to reload the page with generated data
                    return redirect()->to($data['url_menu'].'/show/'.$type);
                } catch (\Exception $e) {
                    $data['report_data'] = [];
                    $data['summary'] = [];
                    $data['applied_filters'] = [];
                    $data['report_totals'] = [];
                }
            } else {
                $data['report_data'] = [];
                $data['summary'] = [];
                $data['applied_filters'] = [];
                $data['report_totals'] = [];
            }
        }

        return view($data['url'], $data);
    }

    public function store($type = null)
    {
        if (is_array($type)) {
            $data = $this->initialize($type);
            $type = $data['idencrypt'];
        } else {
            $data = [
                'page' => 'reportrekap',
                'action' => 'generate',
                'idencrypt' => $type,
                'gmenu' => 'KOP006',
                'dmenu' => 'KOP601',
                'url_menu' => 'reportrekap',
            ];
            $data = $this->initialize($data);
        }
        if (! isset($this->reportConfig[$type])) {
            return response()->json([
                'success' => false,
                'message' => 'Tipe laporan tidak valid',
            ], 400);
        }

        $config = $this->reportConfig[$type];

        $rules = [
            'tahun' => 'required|numeric|min:2020|max:'.(date('Y') + 2),
            'min_shu' => 'nullable|numeric|min:0',
            'max_shu' => 'nullable|numeric|gte:min_shu',
        ];

        if ($type === 'shu') {
            $rules['bulan'] = 'nullable|string|max:3';
        } else {
            $rules['bulan'] = 'required|string|max:3';
        }

        if ($type === 'pinjaman') {
            $rules['status'] = 'required|string|in:all,0,1,2,3,4,5,-1';
            $rules['nik'] = 'nullable|string|max:20';
        } elseif ($type === 'potongan') {
            $rules['jenis_potongan'] = 'required|string|in:all,simpanan,cicilan';
        } elseif ($type === 'debitkredit') {
            $rules['type'] = 'required|string|in:all,debit,kredit';
        }

        $validation = ValidationHelper::validateCustom($rules);

        $bulan = request()->input('bulan');
        if (! empty($bulan) && $bulan !== 'all' && ! in_array($bulan, ['01', '02', '03', '04', '05', '06', '07', '08', '09', '10', '11', '12'])) {
            if ($validation['success']) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validasi gagal: Bulan harus dalam format 01-12 atau "all"',
                    'errors' => ['bulan' => ['Bulan harus dalam format 01-12 atau "all"']],
                ], 422);
            }
            $validation['errors']->add('bulan', 'Bulan harus dalam format 01-12 atau "all"');
        }

        if (! $validation['success']) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal: '.$validation['errors']->first(),
                'errors' => $validation['errors'],
            ], 422);
        }

        try {
            $requestData = request()->all();
            foreach (['bulan', 'status', 'jenis_potongan', 'type'] as $field) {
                if (isset($requestData[$field]) && $requestData[$field] === 'all') {
                    $requestData[$field] = '';
                }
            }
            request()->merge($requestData);

            $reportData = $config['class']::generate(request());

            Session::put('generated_report_'.$type, [
                'data' => $reportData['data'],
                'summary' => $reportData['summary'],
                'filters' => $reportData['filters'],
                'generated_at' => now(),
                'generated_by' => $this->getUsername(),
            ]);

            $this->log('C', $data['dmenu'], 'Generate '.$config['title']);

            return response()->json([
                'success' => true,
                'message' => 'Laporan berhasil di-generate',
                'redirect_url' => url($data['url_menu'].'/show/'.$type),
                'data_count' => is_countable($reportData['data']) ? count($reportData['data']) : 0,
            ]);
        } catch (\Exception $e) {
            $this->log('E', $data['dmenu'], 'Error generate: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: '.$e->getMessage(),
            ], 500);
        }
    }

    public function getExportData(array $data): array
    {
        $referer = request()->header('referer', '');
        $type = null;

        if (preg_match('/\/reportrekap\/show\/(\w+)/', $referer, $matches)) {
            $type = $matches[1];
        } else {
            $sessionKeys = array_keys(session()->all());
            foreach ($sessionKeys as $key) {
                if (str_starts_with($key, 'generated_report_')) {
                    $type = str_replace('generated_report_', '', $key);
                    break;
                }
            }
        }

        if (! $type) {
            throw new \Exception('Report type tidak dapat ditentukan. Pastikan Anda mengakses export dari halaman laporan yang valid.');
        }

        if (! isset($this->reportConfig[$type])) {
            throw new \Exception("Report type '{$type}' tidak valid atau tidak didukung.");
        }

        // Get custom table headers for this report type
        $tableHeaders = DB::table('sys_table')
            ->where(['gmenu' => $data['gmenuid'], 'dmenu' => $data['dmenu'], 'list' => '1'])
            ->where(function ($query) use ($type) {
                $query->where('note', 'LIKE', "%{$type}%")
                    ->orWhere('note', '');
            })
            ->orderBy('urut')
            ->get();

        // Set custom export configuration
        $data['export_config'] = [
            'table_headers' => $tableHeaders,
            'title' => $this->reportConfig[$type]['title'],
        ];

        $sessionKey = 'generated_report_'.$type;
        $generatedData = session($sessionKey);

        if ($generatedData && isset($generatedData['data'])) {
            $exportData = collect($generatedData['data'])->map(function ($item) {
                return (object) $item;
            });

            $data['table_detail'] = $exportData;

            $totals = $this->calculateTotals($generatedData['data'], $type);
            $data['export_totals'] = $totals;

        } else {
            try {
                $reportData = $this->reportConfig[$type]['class']::generate(request());
                $exportData = collect($reportData['data'] ?? [])->map(function ($item) {
                    return (object) $item;
                });
                $data['table_detail'] = $exportData;

                $totals = $this->calculateTotals($reportData['data'] ?? [], $type);
                $data['export_totals'] = $totals;

            } catch (\Exception $e) {
                $data['table_detail'] = collect([]);
                $data['export_totals'] = [];
            }
        }

        return $data;
    }

    private function calculateTotals(array $data, string $type): array
    {
        $collection = collect($data);

        switch ($type) {
            case 'debitkredit':
                return [
                    'total_count' => $collection->count(),
                    'total_nominal' => $collection->sum('nominal'),
                    'total_debit' => $collection->where('type', 'debit')->sum('nominal'),
                    'total_kredit' => $collection->where('type', 'kredit')->sum('nominal'),
                ];

            case 'pinjaman':
                return [
                    'total_count' => $collection->count(),
                    'total_paket' => $collection->sum('jumlah_paket'),
                    'total_nominal_transfer' => $collection->sum(function ($item) {
                        return is_array($item)
                            ? ($item['nominal_transfer'] ?? 0)
                            : ($item->nominal_transfer ?? 0);
                    }),
                    'total_bunga_pinjaman' => $collection->sum('bunga_pinjaman'),
                    'total_pinjaman' => $collection->sum('total_pinjaman'),
                ];

            case 'potongan':
                return [
                    'total_count' => $collection->count(),
                    'total_simpanan' => $collection->sum('simpanan'),
                    'total_cicilan' => $collection->sum('cicilan_pinjaman'),
                    'total_potongan' => $collection->sum('total_potongan'),
                ];

            case 'shu':
                return [
                    'total_count' => $collection->count(),
                    'total_simpanan' => $collection->sum('simpanan_total'),
                    'total_bunga' => $collection->sum('bunga_total'),
                    'total_hasil_simpanan' => $collection->sum('hasil_persen_simpanan'),
                    'total_hasil_bunga' => $collection->sum('hasil_persen_bunga'),
                    'total_shu' => $collection->sum('total_shu'),
                ];

            default:
                return [
                    'total_count' => $collection->count(),
                ];
        }
    }
}
