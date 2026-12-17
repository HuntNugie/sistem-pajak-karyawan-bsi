<?php

namespace Tests\Feature;

use App\Models\Jabatan;
use App\Models\Karyawan;
use App\Models\Penghasilan;
use App\Models\Pph21;
use App\Models\User;
use Database\Seeders\PtkpSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\View as ViewFacade;
use Illuminate\Testing\TestResponse;
use Illuminate\View\View;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RekapitulasiReportTest extends TestCase
{
    use RefreshDatabase;

    private const PERIOD = ['bulan' => 2, 'tahun' => 2026];

    private const EMPLOYEES = ['Ari Positif', 'Bela Nol', 'Citra Negatif', 'Dedi Koreksi', 'Eka Belum Input'];

    private const TOTALS = [
        'jumlah' => 5,
        'jumlah_input' => 4,
        'jumlah_terhitung' => 3,
        'gaji_pokok' => 24_000_000,
        'tunjangan' => 2_500_000,
        'bruto' => 26_500_000,
        'iuran' => 500_000,
        'pajak' => -75_000,
        'bersih' => 21_875_000,
    ];

    private Jabatan $job;

    private ?View $pdfView = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(PtkpSeeder::class);
        $this->job = Jabatan::create(['nama_jabatan' => 'Analis']);

        ViewFacade::composer('rekapitulasi.pdf', function (View $view): void {
            $this->pdfView = $view;
        });
    }

    public static function reportRoles(): iterable
    {
        yield 'admin' => ['admin'];
        yield 'pimpinan' => ['pimpinan'];
    }

    #[DataProvider('reportRoles')]
    public function test_both_roles_can_open_and_export_the_same_report_totals(string $role): void
    {
        $tax = $this->createReportData();
        $user = User::factory()->create(['role' => $role, 'password' => 'test-password']);

        $this->post(route('login.attempt'), ['username' => $user->username, 'password' => 'test-password'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);

        $index = $this->get(route('rekapitulasi.index', self::PERIOD))->assertOk();
        $this->assertReportRows($index, self::EMPLOYEES, self::TOTALS);
        $index->assertSee('3 / 5 terhitung')->assertSee('-Rp 75.000');
        $this->assertPrintAndPdfRows(self::PERIOD, self::EMPLOYEES, self::TOTALS);
        $this->get(route('rekapitulasi.show', $tax))->assertOk()
            ->assertSee('Citra Negatif')->assertSee('-Rp 200.000');

        if ($role === 'pimpinan') {
            foreach (['jabatan.index', 'karyawan.index', 'parameter-pajak.index', 'penghasilan.index', 'pph21.index'] as $route) {
                $this->get(route($route))->assertForbidden();
            }
        }
    }

    public function test_filters_apply_to_the_same_rows_and_totals_in_all_report_outputs(): void
    {
        $tax = $this->createReportData();
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $cases = [
            'month' => [['bulan' => 3], self::EMPLOYEES, 11_100_000],
            'year' => [['tahun' => 2025], self::EMPLOYEES, 12_000_000],
            'employee' => [['id_karyawan' => $tax->penghasilan->id_karyawan], ['Citra Negatif'], 7_750_000],
            'name' => [['q' => 'Dedi'], ['Dedi Koreksi'], 4_250_000],
            'nip' => [['q' => 'UJI-NOL-02'], ['Bela Nol'], 5_500_000],
            'TER' => [['jenis_perhitungan' => 'TER'], ['Ari Positif', 'Bela Nol'], 14_500_000],
            'Pasal 17' => [['jenis_perhitungan' => 'PASAL_17'], ['Citra Negatif'], 7_750_000],
            'calculated' => [['status' => 'terhitung'], ['Ari Positif', 'Bela Nol', 'Citra Negatif'], 22_250_000],
            'missing income' => [['status' => 'belum_input'], ['Eka Belum Input'], null],
            'missing tax' => [['status' => 'koreksi'], ['Dedi Koreksi'], 4_250_000],
        ];

        foreach ($cases as [$criteria, $employees, $gross]) {
            $filters = $criteria + self::PERIOD;
            $totals = ['jumlah' => count($employees), 'bruto' => $gross];

            $index = $this->get(route('rekapitulasi.index', $filters))->assertOk();
            $this->assertReportRows($index, $employees, $totals);
            $this->assertPrintAndPdfRows($filters, $employees, $totals);
        }
    }

    public function test_empty_period_and_no_matching_employees_preserve_null_totals(): void
    {
        $this->createReportData();
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $totals = array_fill_keys(array_keys(self::TOTALS), null);
        $totals = ['jumlah' => 5, 'jumlah_input' => 0, 'jumlah_terhitung' => 0] + $totals;
        $filters = ['bulan' => 4] + self::PERIOD;

        $index = $this->get(route('rekapitulasi.index', $filters))->assertOk();
        $this->assertReportRows($index, self::EMPLOYEES, $totals);
        $index->assertSee('0 / 5 terhitung')->assertSee('5 belum input')->assertSee('—');
        $this->assertPrintAndPdfRows($filters, self::EMPLOYEES, $totals);

        $filters += ['q' => 'Tidak ada karyawan ini'];
        $totals['jumlah'] = 0;
        $index = $this->get(route('rekapitulasi.index', $filters))->assertOk();
        $this->assertReportRows($index, [], $totals);
        $index->assertSee('Tidak ada karyawan yang cocok dengan filter ini.');
        $this->assertPrintAndPdfRows($filters, [], $totals);
    }

    public function test_summary_print_and_pdf_include_employees_from_every_page(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $employees = [];
        foreach (range(1, 16) as $number) {
            $name = sprintf('Karyawan Halaman %02d', $number);
            $employees[] = $name;
            $this->recordIncome($this->employee($name), $number * 100_000, 0, 0, 1_000);
        }

        $totals = ['jumlah' => 16, 'jumlah_input' => 16, 'jumlah_terhitung' => 16, 'bruto' => 13_600_000, 'pajak' => 16_000, 'bersih' => 13_584_000];
        $firstPage = $this->get(route('rekapitulasi.index', self::PERIOD))->assertOk();
        $secondPage = $this->get(route('rekapitulasi.index', self::PERIOD + ['page' => 2]))->assertOk();
        $this->assertReportRows($firstPage, array_slice($employees, 0, 15), $totals);
        $this->assertReportRows($secondPage, [$employees[15]], $totals);
        $this->assertSame(2, $secondPage->viewData('rekapList')->lastPage());
        $this->assertPrintAndPdfRows(self::PERIOD + ['page' => 2], $employees, $totals);
    }

    /**
     * @param  list<string>  $employees
     * @param  array<string, int|null>  $totals
     */
    private function assertReportRows(TestResponse $response, array $employees, array $totals): void
    {
        $this->assertSame($employees, $response->viewData('rekapList')->pluck('nama')->all());
        $this->assertSummary($response->viewData('summary'), $totals);
    }

    /**
     * @param  array{bulan: int, tahun: int, id_karyawan?: int, q?: string, jenis_perhitungan?: string, status?: string, page?: int}  $filters
     * @param  list<string>  $employees
     * @param  array<string, int|null>  $totals
     */
    private function assertPrintAndPdfRows(array $filters, array $employees, array $totals): void
    {
        $print = $this->get(route('rekapitulasi.print', $filters))->assertOk();
        $this->assertSame($employees, $print->viewData('records')->pluck('nama')->all());
        $this->assertSummary($print->viewData('summary'), $totals);

        $this->pdfView = null;
        $filename = sprintf('rekapitulasi-pph21-%04d-%02d.pdf', $filters['tahun'], $filters['bulan']);
        $pdf = $this->get(route('rekapitulasi.export-pdf', $filters))
            ->assertOk()->assertHeader('Content-Type', 'application/pdf')->assertDownload($filename);
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());
        $this->assertNotNull($this->pdfView);
        $data = $this->pdfView->getData();
        $this->assertSame($filters['bulan'], $data['filters']['bulan']);
        $this->assertSame($filters['tahun'], $data['filters']['tahun']);
        $this->assertSame($employees, $data['records']->pluck('nama')->all());
        $this->assertSummary($data['summary'], $totals);
    }

    /** @param array<string, int|null> $totals */
    private function assertSummary(Karyawan $summary, array $totals): void
    {
        $this->assertEqualsCanonicalizing(array_keys(self::TOTALS), array_keys($summary->getAttributes()));
        foreach ($totals as $metric => $expected) {
            $actual = $summary->getAttribute($metric);
            if ($expected === null) {
                $this->assertNull($actual, $metric);
            } else {
                $this->assertIsNumeric($actual, $metric);
                $this->assertEquals($expected, $actual, $metric);
            }
        }
    }

    private function createReportData(): Pph21
    {
        $ari = $this->employee('Ari Positif');
        $bela = $this->employee('Bela Nol', 'UJI-NOL-02');
        $citra = $this->employee('Citra Negatif');
        $dedi = $this->employee('Dedi Koreksi');
        $eka = $this->employee('Eka Belum Input');

        $this->recordIncome($ari, 8_000_000, 1_000_000, 200_000, 125_000);
        $this->recordIncome($bela, 5_000_000, 500_000, 100_000, 0);
        $income = $this->recordIncome($citra, 7_000_000, 750_000, 150_000, -200_000);
        $this->recordIncome($dedi, 4_000_000, 250_000, 50_000, null);
        $this->recordIncome($eka, 11_000_000, 100_000, 0, 325_000, month: 3);
        $this->recordIncome($ari, 12_000_000, 0, 0, 500_000, year: 2025);

        return $income->pph21()->firstOrFail();
    }

    private function employee(string $name, ?string $nip = null): Karyawan
    {
        return Karyawan::create([
            'nama' => $name,
            'nip' => $nip,
            'id_jabatan' => $this->job->getKey(),
            'status_ptkp' => 'TK/0',
            'status_kerja' => 'aktif',
        ]);
    }

    private function recordIncome(Karyawan $employee, int $salary, int $allowance, int $pension, ?int $tax, int $month = 2, int $year = 2026): Penghasilan
    {
        $gross = $salary + $allowance;
        $income = $employee->penghasilan()->create([
            'masa_pajak' => $month,
            'tahun_pajak' => $year,
            'gaji_pokok' => $salary,
            'tunjangan' => $allowance,
            'iuran_pensiun' => $pension,
            'penghasilan_bruto' => $gross,
        ]);

        if ($tax !== null) {
            $income->pph21()->create([
                'penghasilan_bruto' => $gross,
                'iuran_pensiun' => $pension,
                'jenis_perhitungan' => $tax < 0 ? 'PASAL_17' : 'TER',
                'pph_terutang' => $tax,
            ]);
        }

        return $income;
    }
}
