<?php

namespace Tests\Feature;

use App\Models\Jabatan;
use App\Models\Karyawan;
use App\Models\Penghasilan;
use App\Models\Pph21;
use App\Models\TarifTer;
use App\Models\User;
use App\StatusPtkp;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\PtkpSeeder;
use Database\Seeders\TarifPasal17Seeder;
use Database\Seeders\TarifTerSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PayrollWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed([PtkpSeeder::class, TarifTerSeeder::class, TarifPasal17Seeder::class]);
        $this->admin = User::factory()->create(['role' => 'admin', 'password' => 'test-password']);
    }

    public function test_login_and_authorization_for_both_roles(): void
    {
        $this->get(route('rekapitulasi.export-pdf'))->assertRedirect(route('login'));
        $this->get(route('login'))->assertOk()->assertDontSee('admin123');
        $this->post(route('login.attempt'), ['username' => $this->admin->username, 'password' => 'test-password'])
            ->assertRedirect(route('rekapitulasi.export-pdf'));
        $this->get(route('dashboard'))->assertOk();
        $this->post(route('logout'))->assertRedirect(route('login'));

        $leader = User::factory()->create(['role' => 'pimpinan']);
        $this->actingAs($leader)->get(route('dashboard'))->assertOk();
        $this->get(route('rekapitulasi.index'))->assertOk();
        foreach (['jabatan.index', 'karyawan.index', 'penghasilan.index', 'pph21.index', 'parameter-pajak.index'] as $name) {
            $this->get(route($name))->assertForbidden();
        }
        $this->post(route('penghasilan.store'), [])->assertForbidden();
    }

    public function test_jabatan_crud_and_protection(): void
    {
        $this->actingAs($this->admin)->get(route('jabatan.create'))->assertOk();
        $data = ['nama_jabatan' => 'Analis', 'tunjangan_jabatan' => 0];
        $this->post(route('jabatan.store'), $data)->assertRedirect(route('jabatan.index'));
        $job = Jabatan::firstOrFail();
        $this->get(route('jabatan.index'))->assertOk()->assertSee('Analis');
        $this->get(route('jabatan.edit', $job))->assertOk();
        $this->post(route('jabatan.store'), $data)->assertSessionHasErrors('nama_jabatan');
        $this->put(route('jabatan.update', $job), ['nama_jabatan' => 'Analis', 'tunjangan_jabatan' => -1])
            ->assertSessionHasErrors('tunjangan_jabatan');
        $this->put(route('jabatan.update', $job), ['nama_jabatan' => 'Analis Data', 'tunjangan_jabatan' => 500000])
            ->assertSessionHas('success');
        $person = $this->person('Karyawan jabatan', $job);
        $this->delete(route('jabatan.destroy', $job))->assertSessionHas('error');
        $this->delete(route('karyawan.destroy', $person))->assertSessionHas('success');
        $this->delete(route('jabatan.destroy', $job))->assertSessionHas('success');
        $this->assertModelMissing($job);
    }

    public static function ptkpCases(): iterable
    {
        yield ['TK', 0, 'TK/0', 'A', 54000000];
        yield ['TK', 1, 'TK/1', 'A', 58500000];
        yield ['TK', 2, 'TK/2', 'B', 63000000];
        yield ['TK', 3, 'TK/3', 'B', 67500000];
        yield ['K', 0, 'K/0', 'A', 58500000];
        yield ['K', 1, 'K/1', 'B', 63000000];
        yield ['K', 2, 'K/2', 'B', 67500000];
        yield ['K', 3, 'K/3', 'C', 72000000];
    }

    #[DataProvider('ptkpCases')]
    public function test_ptkp_is_derived_and_validated_by_the_backend(string $marriage, int $dependants, string $code, string $category, int $nominal): void
    {
        $job = Jabatan::create(['nama_jabatan' => 'Analis']);
        $this->actingAs($this->admin)->post(route('karyawan.store'), [
            'nama' => 'PTKP Test', 'id_jabatan' => $job->id_jabatan,
            'status_perkawinan' => $marriage, 'jumlah_tanggungan' => $dependants,
            'status_ptkp' => 'INVALID', 'status_kerja' => 'aktif',
        ])->assertSessionHas('success');
        $this->assertDatabaseHas('karyawan', ['nama' => 'PTKP Test', 'status_ptkp' => $code]);
        $this->assertDatabaseHas('ptkp', ['status_ptkp' => $code, 'kategori_ter' => $category, 'nilai_ptkp' => $nominal]);
        $this->assertSame($category, StatusPtkp::from($code)->kategoriTer());
    }

    public function test_employee_pages_preserve_an_existing_nip_and_protect_payroll_history(): void
    {
        $person = $this->person('Riwayat Payroll');
        $person->update(['nip' => 'BSI-101']);
        $data = ['nama' => 'Karyawan Edit', 'nip' => 'BSI-101', 'id_jabatan' => $person->id_jabatan, 'status_perkawinan' => 'TK', 'jumlah_tanggungan' => 0, 'status_kerja' => 'aktif'];
        $this->actingAs($this->admin)->get(route('karyawan.create'))->assertOk()
            ->assertSee('name="nip" value="" placeholder="Dibuat otomatis saat disimpan" disabled', false);
        $this->get(route('karyawan.edit', $person))->assertOk()
            ->assertSee('name="nip" value="BSI-101" placeholder="Dibuat otomatis saat disimpan" disabled', false);
        $this->put(route('karyawan.update', $person), array_replace($data, ['nip' => 'BSI-AA-999']))->assertSessionHas('success');
        $this->assertSame('BSI-101', $person->fresh()->nip);
        $this->post(route('penghasilan.store'), $this->income($person, 1))->assertSessionHas('success');
        $this->get(route('karyawan.show', $person))->assertOk()->assertSee('Riwayat penghasilan')->assertSee('Karyawan Edit');
        $this->delete(route('karyawan.destroy', $person))->assertSessionHas('error');
        $this->assertModelExists($person);
        $this->put(route('karyawan.update', $person), array_replace($data, ['status_kerja' => 'berhenti']))->assertSessionHasErrors(['bulan_berhenti', 'tahun_berhenti']);
    }

    public function test_nips_are_generated_and_the_employee_table_shows_newest_first(): void
    {
        $legacy = $this->person('Karyawan lama');
        $legacy->update(['nip' => 'BSI-AA-002']);
        $data = [
            'nama' => 'Karyawan baru', 'id_jabatan' => $legacy->id_jabatan,
            'status_perkawinan' => 'TK', 'jumlah_tanggungan' => 0, 'status_kerja' => 'aktif',
            'nip' => 'MASUKAN-MANUAL',
        ];

        $this->actingAs($this->admin)->post(route('karyawan.store'), $data)->assertSessionHas('success');
        $this->post(route('karyawan.store'), array_replace($data, ['nama' => 'Karyawan terbaru']))->assertSessionHas('success');
        $this->assertDatabaseHas('karyawan', ['nama' => 'Karyawan baru', 'nip' => 'BSI-AA-003']);
        $this->assertDatabaseHas('karyawan', ['nama' => 'Karyawan terbaru', 'nip' => 'BSI-AA-004']);
        $this->get(route('karyawan.index'))->assertOk()->assertSeeInOrder([
            'Karyawan terbaru', 'Karyawan baru', 'Karyawan lama',
        ]);
    }

    public function test_default_database_seeder_does_not_create_simulated_payroll(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('karyawan', 0);
        $this->assertDatabaseCount('penghasilan', 0);
        $this->assertDatabaseCount('pph21', 0);
    }

    public function test_parameter_pages_and_overlap_validation(): void
    {
        $this->actingAs($this->admin);
        foreach (['ptkp', 'ter', 'pasal17', 'biaya_jabatan'] as $tab) {
            $this->get(route('parameter-pajak.index', ['tab' => $tab]))->assertOk();
        }
        $this->post(route('parameter-pajak.ptkp.store'), ['status_ptkp' => 'TK/9', 'nilai_ptkp' => 1])
            ->assertSessionHasErrors('status_ptkp');
        $this->post(route('parameter-pajak.ptkp.store'), ['status_ptkp' => 'TK/0', 'nilai_ptkp' => 54000000])
            ->assertSessionHasErrors('status_ptkp');
        $this->put(route('parameter-pajak.ptkp.update', 'TK/0'), ['nilai_ptkp' => 54000000, 'kategori_ter' => 'C'])
            ->assertSessionHas('success');
        $this->assertDatabaseHas('ptkp', ['status_ptkp' => 'TK/0', 'kategori_ter' => 'A']);
        $this->post(route('parameter-pajak.tarif-ter.store'), ['kategori_ter' => 'A', 'batas_bawah' => 1, 'batas_atas' => 100, 'tarif' => 1])
            ->assertSessionHasErrors('batas_bawah');
        $this->post(route('parameter-pajak.tarif-pasal17.store'), ['batas_bawah' => 100, 'batas_atas' => 200, 'tarif' => 1])
            ->assertSessionHasErrors('batas_bawah');
    }

    public function test_income_automatically_calculates_tax_and_take_home_pay(): void
    {
        $person = $this->person('Payroll TER');
        $data = $this->income($person, 1, 9000000, 1000000);
        $this->actingAs($this->admin)->get(route('penghasilan.create'))->assertOk();
        $this->post(route('penghasilan.store'), $data)->assertSessionHas('success');
        $record = Penghasilan::with('pph21')->firstOrFail();
        $this->assertEquals(10000000, $record->penghasilan_bruto);
        $this->assertEquals(200000, $record->pph21->pph_terutang);
        $this->assertEquals(9600000, $record->gaji_bersih);
        $this->assertSame('TER', $record->pph21->jenis_perhitungan);
        $this->get(route('penghasilan.index'))->assertOk()->assertSee('Payroll TER');
        $this->get(route('penghasilan.edit', $record))->assertOk();
        $this->get(route('pph21.index', ['bulan' => 1, 'tahun' => 2026]))->assertOk();
        $this->get(route('rekapitulasi.show', $record->pph21))->assertOk();
        $this->post(route('penghasilan.store'), $data)->assertSessionHasErrors('id_karyawan');

        $person->jabatan->update(['tunjangan_jabatan' => 8000000]);
        $this->post(route('pph21.calculate-single', $record))->assertSessionHas('success');
        $this->assertDatabaseCount('pph21', 1);
        $this->assertEquals(1000000, $record->fresh()->tunjangan);
    }

    public function test_final_period_is_refreshed_when_an_earlier_income_changes_or_is_deleted(): void
    {
        $person = $this->person('Payroll Final');
        $this->actingAs($this->admin);
        foreach (range(1, 12) as $month) {
            $this->post(route('penghasilan.store'), $this->income($person, $month))->assertSessionHas('success');
        }
        $january = $person->penghasilan()->where('masa_pajak', 1)->firstOrFail();
        $december = $person->penghasilan()->where('masa_pajak', 12)->firstOrFail();
        $this->assertEquals(2880000, $december->pph21->pph_setahun);
        $this->assertEquals(680000, $december->pph21->pph_terutang);
        $this->assertEquals(9120000, $december->gaji_bersih);
        $this->put(route('penghasilan.update', $january), $this->income($person, 1, 10000000, 1000000))->assertSessionHas('success');
        $this->assertEquals(2930000, $december->fresh()->pph21->pph_setahun);
        $this->assertEquals(600000, $december->fresh()->pph21->pph_terutang);
        $this->delete(route('penghasilan.destroy', $january))->assertSessionHas('success');
        $this->assertEquals(2415000, $december->fresh()->pph21->pph_setahun);
        $this->assertEquals(415000, $december->fresh()->pph21->pph_terutang);
        $this->assertDatabaseCount('pph21', 11);
    }

    public function test_moving_income_recalculates_old_and_new_tax_years(): void
    {
        $person = $this->person('Payroll Pindah');
        $this->actingAs($this->admin);
        foreach ([2025, 2026] as $year) {
            $this->post(route('penghasilan.store'), $this->income($person, 12, 60000000, 0, $year))->assertSessionHas('success');
        }
        $this->post(route('penghasilan.store'), $this->income($person, 1))->assertSessionHas('success');
        $january = $person->penghasilan()->where('masa_pajak', 1)->firstOrFail();
        $this->put(route('penghasilan.update', $january), $this->income($person, 1, 10000000, 0, 2025))->assertSessionHas('success');
        $this->assertEquals(730000, $person->penghasilan()->where('tahun_pajak', 2025)->where('masa_pajak', 12)->firstOrFail()->pph21->pph_setahun);
        $this->assertEquals(265000, $person->penghasilan()->where('tahun_pajak', 2026)->where('masa_pajak', 12)->firstOrFail()->pph21->pph_setahun);
    }

    public function test_stop_month_is_final_and_post_stop_income_is_rejected(): void
    {
        $person = $this->person('Payroll Berhenti');
        $this->actingAs($this->admin);
        $this->post(route('penghasilan.store'), $this->income($person, 2))->assertSessionHas('success');
        $this->put(route('karyawan.update', $person), [
            'nama' => $person->nama, 'id_jabatan' => $person->id_jabatan, 'status_perkawinan' => 'TK', 'jumlah_tanggungan' => 0,
            'status_kerja' => 'berhenti', 'bulan_berhenti' => 2, 'tahun_berhenti' => 2026,
        ])->assertSessionHas('success');
        $this->assertDatabaseHas('pph21', ['jenis_perhitungan' => 'PASAL_17']);
        $this->post(route('penghasilan.store'), $this->income($person, 3))->assertSessionHasErrors('masa_pajak');
        $this->assertDatabaseCount('penghasilan', 1);
    }

    public function test_official_pp58_annex_boundaries_and_worked_example(): void
    {
        foreach ([
            ['A', 43_850_000, 16.0], ['A', 43_850_001, 17.0],
            ['B', 71_000_000, 21.0], ['B', 71_000_001, 22.0],
            ['C', 965_000_000, 32.0], ['C', 965_000_001, 33.0],
        ] as [$category, $gross, $rate]) {
            $this->assertEquals($rate, TarifTer::findTarifForBruto($category, $gross)?->tarif);
        }

        $person = $this->person('Contoh PP 58');
        $person->update(['status_ptkp' => 'K/0']);
        $this->actingAs($this->admin);
        foreach (range(1, 12) as $month) {
            $income = array_replace($this->income($person, $month), ['iuran_pensiun' => 100000]);
            $this->post(route('penghasilan.store'), $income)->assertSessionHas('success');
        }

        $december = $person->penghasilan()->where('masa_pajak', 12)->firstOrFail();
        $this->assertEquals(54300000, $december->pph21->pkp);
        $this->assertEquals(2715000, $december->pph21->pph_setahun);
        $this->assertEquals(515000, $december->pph21->pph_terutang);
    }

    public function test_master_changes_do_not_replace_established_tax_year_parameters(): void
    {
        $person = $this->person('Snapshot PTKP');
        $this->actingAs($this->admin)->post(route('penghasilan.store'), $this->income($person, 1))->assertSessionHas('success');
        $person->update(['status_ptkp' => 'K/3']);
        TarifTer::where('kategori_ter', 'A')->where('tarif', 2)->update(['tarif' => 99]);

        $this->post(route('penghasilan.store'), $this->income($person, 2))->assertSessionHas('success');
        $this->post(route('penghasilan.store'), $this->income($person, 1, 10000000, 0, 2027))->assertSessionHas('success');

        $this->assertEquals(200000, $person->penghasilan()->where('masa_pajak', 2)->firstOrFail()->pph21->pph_terutang);
        $this->assertEquals(150000, $person->penghasilan()->where('tahun_pajak', 2027)->firstOrFail()->pph21->pph_terutang);
    }

    public function test_missing_tax_configuration_rolls_back_income(): void
    {
        TarifTer::query()->delete();
        $person = $this->person('Payroll Rollback');
        $this->actingAs($this->admin)->post(route('penghasilan.store'), $this->income($person, 1))->assertSessionHas('error');
        $this->assertDatabaseCount('penghasilan', 0);
        $this->assertDatabaseCount('pph21', 0);
    }

    public function test_report_uses_monthly_gross_includes_missing_employees_and_exports_pdf(): void
    {
        $person = $this->person('Dihitung');
        $missing = $this->person('Belum Input');
        $uncomputed = $this->person('Perlu Koreksi');
        $this->actingAs($this->admin);
        $this->post(route('penghasilan.store'), $this->income($person, 1))->assertSessionHas('success');
        $this->post(route('penghasilan.store'), $this->income($person, 12))->assertSessionHas('success');
        Penghasilan::create($this->income($uncomputed, 12) + ['penghasilan_bruto' => 10000000]);

        $filters = ['bulan' => 12, 'tahun' => 2026];
        $this->actingAs(User::factory()->create(['role' => 'pimpinan']));
        $this->get(route('rekapitulasi.index', $filters))->assertOk()
            ->assertSee('Belum Input')->assertSee('Perlu Koreksi')
            ->assertViewHas('summary', fn ($summary) => (int) $summary->bruto === 20000000 && (int) $summary->bersih === 10000000 && (int) $summary->pajak === -200000);
        $this->get(route('rekapitulasi.index', $filters + ['status' => 'belum_input']))
            ->assertOk()->assertViewHas('rekapList', fn ($rows) => $rows->total() === 1 && $rows->first()->is($missing));
        $this->get(route('rekapitulasi.index', $filters + ['q' => 'Dihitung', 'jenis_perhitungan' => 'PASAL_17']))
            ->assertOk()->assertViewHas('rekapList', fn ($rows) => $rows->total() === 1 && $rows->first()->is($person));
        $this->get(route('rekapitulasi.print', $filters))->assertOk()->assertSee('Perlu Koreksi');
        $result = $this->get(route('rekapitulasi.export-pdf', $filters))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $result->getContent());
        $this->get(route('rekapitulasi.show', Pph21::where('jenis_perhitungan', 'PASAL_17')->firstOrFail()))->assertOk();
    }

    private function person(string $name, ?Jabatan $job = null): Karyawan
    {
        $job ??= Jabatan::firstOrCreate(['nama_jabatan' => 'Analis'], ['tunjangan_jabatan' => 500000]);

        return Karyawan::create(['nama' => $name, 'id_jabatan' => $job->getKey(), 'status_ptkp' => 'TK/0', 'status_kerja' => 'aktif']);
    }

    private function income(Karyawan $person, int $month, int $salary = 10000000, int $allowance = 0, int $year = 2026): array
    {
        return ['id_karyawan' => $person->getKey(), 'masa_pajak' => $month, 'tahun_pajak' => $year, 'gaji_pokok' => $salary, 'tunjangan' => $allowance, 'iuran_pensiun' => 200000];
    }
}
