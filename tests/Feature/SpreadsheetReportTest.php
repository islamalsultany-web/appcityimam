<?php

namespace Tests\Feature;

use App\Models\AppUser;
use App\Models\OfficialReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Tests\TestCase;

class SpreadsheetReportTest extends TestCase
{
    use RefreshDatabase;

    private array $tempFiles = [];

    protected function tearDown(): void
    {
        foreach ($this->tempFiles as $path) {
            @unlink($path);
        }
        parent::tearDown();
    }

    private function excel(array $sheets, string $type = 'Xlsx'): UploadedFile
    {
        $book = new Spreadsheet;
        foreach ($sheets as $i => $data) {
            $sheet = $i === 0 ? $book->getActiveSheet() : $book->createSheet();
            $sheet->setTitle('Sheet '.($i + 1));
            $sheet->fromArray($data, null, 'A1', true);
        }
        $path = tempnam(sys_get_temp_dir(), 'report-excel-');
        $this->tempFiles[] = $path;
        $writer = IOFactory::createWriter($book, $type);
        $writer->setPreCalculateFormulas(false);
        $writer->save($path);
        $book->disconnectWorksheets();

        return new UploadedFile($path, 'report.'.strtolower($type), null, null, true);
    }

    private function login(): AppUser
    {
        $user = AppUser::factory()->create(['role' => 'asker', 'must_change_credentials' => false]);
        $user->givePermissionTo('official-reports.access');
        $this->actingAs($user);

        return $user;
    }

    private function analyze(array $files, array $extra = [])
    {
        return $this->post(route('official-reports.import-excel'), array_merge([
            'files' => $files, 'domain' => 'auto', 'header_row' => 1, 'use_ai' => '0',
        ], $extra), ['Accept' => 'application/json']);
    }

    public function test_multiple_excel_files_are_analyzed_and_result_can_be_saved_and_reopened(): void
    {
        Http::preventStrayRequests();
        $user = $this->login();
        $file = $this->excel([[['المهمة', 'الحالة', 'المسؤول'], ['مهمة أ', 'منجزة', 'أحمد'], ['مهمة ب', 'قيد التنفيذ', 'سارة']], [['المهمة', 'الحالة'], ['مهمة ج', 'منجزة']]]);
        $other = $this->excel([[['المهمة', 'الحالة'], ['مهمة د', 'مؤجلة']]], 'Xls');
        $response = $this->analyze([$file, $other])->assertOk()->assertJsonPath('ai_used', false)
            ->assertJsonPath('metrics.0.value', 2)->assertJsonPath('metrics.1.value', 3)->assertJsonPath('metrics.2.value', 4)
            ->assertJsonPath('accent', '#2563a6')->assertJsonPath('charts.0.values', [1, 1]);
        $data = $response->json();
        $content = array_intersect_key($data, array_flip(['theme', 'accent', 'font', 'chart', 'sections', 'charts', 'metrics']));
        $content += ['number' => '', 'prepared_on' => '2026-11-28', 'author' => $user->username, 'manager' => '', 'attachments' => ''];
        $this->postJson(route('official-reports.store'), ['title' => $data['title'], 'division' => 'الوحدة', 'frequency' => 'daily', 'starts_on' => '2026-11-28', 'ends_on' => '2026-11-28', 'content' => $content])->assertCreated();
        $report = OfficialReport::firstOrFail();
        $this->assertSame('أحمد', $report->content['sections'][1]['rows'][0][2]);
        $this->assertSame($data['charts'], $report->content['charts']);
        $this->get(route('official-reports.edit', $report))->assertOk()->assertSee('excel-files')->assertSee('excel-import-config');
        Http::assertNothingSent();
    }

    public function test_large_tables_are_split_without_losing_rows_or_columns(): void
    {
        $this->login();
        $rows = [['المهمة', 'الحالة', 'أ', 'ب', 'ج', 'د', 'هـ']];
        for ($i = 1; $i <= 101; $i++) {
            $rows[] = ['مهمة '.$i, 'مفتوحة', 'a', 'b', 'c', 'd', 'last-'.$i];
        }
        $data = $this->analyze([$this->excel([$rows])])->assertOk()->assertJsonPath('metrics.2.value', 101)->json();
        $this->assertCount(5, $data['sections']);
        $this->assertSame('last-101', $data['sections'][4]['rows'][0][0]);
        $this->assertSame(101, array_sum($data['charts'][0]['values']));
    }

    public function test_header_row_domain_override_and_fallback_chart(): void
    {
        $this->login();
        $file = $this->excel([[['عنوان الملف'], [], ['اسم الجهاز', 'الملاحظة'], ['حاسوب', 'جيد']]]);
        $this->analyze([$file], ['header_row' => 3, 'domain' => 'maintenance'])->assertOk()
            ->assertJsonPath('accent', '#b45b20')->assertJsonPath('charts.0.unit', 'خلية غير فارغة')
            ->assertJsonPath('sections.1.columns', ['اسم الجهاز', 'الملاحظة'])->assertJsonPath('metrics.2.value', 1);
    }

    public function test_ai_summarizes_record_contents_in_the_summary_section_and_failure_keeps_local_findings(): void
    {
        $this->login();
        config(['reporting.ai.key' => 'key', 'reporting.ai.model' => 'model', 'reporting.ai.endpoint' => 'https://ai.example.test/chat']);
        Http::fakeSequence('ai.example.test/*')->push([
            'choices' => [['message' => ['content' => 'تحليل مقترح وفق الإحصاءات.']]],
        ])->push([], 500);
        $rows = [[['اسم الموظف', 'الحالة'], ['PRIVATE_EMPLOYEE', 'حاضر']]];
        $this->analyze([$this->excel($rows)], ['use_ai' => '1'])->assertOk()->assertJsonPath('ai_used', true)
            ->assertJsonPath('sections.0.body', 'تحليل مقترح وفق الإحصاءات.');
        Http::assertSent(fn ($request) => ! str_contains($request->body(), 'PRIVATE_EMPLOYEE') && $request['model'] === 'model');
        $response = $this->analyze([$this->excel($rows)], ['use_ai' => '1'])->assertOk()->assertJsonPath('ai_used', false);
        $this->assertNotEmpty($response->json('warnings'));
        $this->assertDatabaseCount('official_reports', 0);
    }

    public function test_summary_describes_work_and_statuses_instead_of_file_inventory(): void
    {
        $this->login();
        $rows = [[['المهمة', 'الحالة', 'عدد الأجهزة'], ['إصلاح الشبكة', 'منجزة', 2], ['تحديث النظام', 'قيد التنفيذ', 3], ['المجموع', '', 5]]];
        $data = $this->analyze([$this->excel($rows)])->assertOk()->json();
        $summary = $data['sections'][0]['body'];
        $this->assertStringContainsString('إصلاح الشبكة', $summary);
        $this->assertStringContainsString('قيد التنفيذ', $summary);
        $this->assertStringContainsString('مجموع 5', $summary);
        $this->assertStringNotContainsString('تم تحليل', $summary);
        $this->assertStringNotContainsString('المجموع (1)', $summary);
        config(['reporting.ai.key' => 'key', 'reporting.ai.model' => 'model', 'reporting.ai.endpoint' => 'https://ai.example.test/chat']);
        Http::fake(['ai.example.test/*' => Http::response(['choices' => [['message' => ['content' => 'أُصلحت الشبكة، وتحديث النظام قيد التنفيذ.']]]])]);
        $this->analyze([$this->excel($rows)], ['use_ai' => '1'])->assertOk()->assertJsonPath('sections.0.body', 'أُصلحت الشبكة، وتحديث النظام قيد التنفيذ.');
        Http::assertSent(function ($request) {
            $analysis = json_decode(explode("\n", $request['messages'][2]['content'], 2)[1] ?? $request['messages'][2]['content'], true);
            return isset($analysis['record_examples'][0]['cells']) && str_contains($analysis['record_findings'], 'إصلاح الشبكة');
        });
    }

    public function test_ai_import_creates_four_subject_based_paragraphs_and_keeps_source_tables(): void
    {
        $this->login();
        config(['reporting.ai.key' => 'key', 'reporting.ai.model' => 'model', 'reporting.ai.endpoint' => 'https://ai.example.test/chat']);
        $narrative = ['summary' => 'أُنجز إصلاح الشبكة.', 'analysis' => 'تحديث النظام قيد التنفيذ ويحتاج إلى متابعة.',
            'challenges' => 'لا تتضمن السجلات معوقات محددة.', 'plan' => 'يُقترح متابعة تحديث النظام والتحقق من اكتماله.'];
        Http::fake(['ai.example.test/*' => Http::response(['choices' => [['message' => ['content' => json_encode($narrative, JSON_UNESCAPED_UNICODE)]]]])]);
        $rows = [[['المهمة', 'الحالة'], ['إصلاح الشبكة', 'منجزة'], ['تحديث النظام', 'قيد التنفيذ']]];
        $data = $this->analyze([$this->excel($rows)], ['use_ai' => '1'])->assertOk()->assertJsonPath('ai_used', true)->json();
        $this->assertSame(array_values($narrative), array_column(array_slice($data['sections'], 0, 4), 'body'));
        $this->assertSame($rows[0][1], $data['sections'][4]['rows'][0]);
        Http::assertSent(function ($request) {
            $this->assertStringContainsString('الخلايا في أي فقرة', $request['messages'][1]['content']);
            $this->assertStringContainsString('إصلاح الشبكة', $request['messages'][2]['content']);
            $this->assertStringContainsString('قيد التنفيذ', $request['messages'][2]['content']);
            return true;
        });
    }

    public function test_invalid_and_empty_workbooks_are_rejected(): void
    {
        $this->login();
        $this->analyze([UploadedFile::fake()->createWithContent('fake.xlsx', '<html>not excel</html>')])->assertUnprocessable();
        $this->analyze([$this->excel([[['المهمة']]])])->assertUnprocessable();
        $this->analyze([$this->excel([[['المهمة'], ['أ']]])], ['header_row' => 0])->assertUnprocessable();
        $this->assertDatabaseCount('official_reports', 0);
    }

    public function test_import_requires_login_and_checks_signed_in_user_credentials(): void
    {
        $file = $this->excel([[['الحالة'], ['مفتوحة']]]);
        $this->analyze([$file])->assertRedirect(route('login.form'));
        $user = $this->login();
        $user->update(['must_change_credentials' => true]);
        $this->analyze([$file])->assertRedirect(route('user.credentials.setup'));
    }

    public function test_import_and_save_exceed_the_previous_file_sheet_row_column_and_table_limits(): void
    {
        $user = $this->login();
        $headers = array_map(fn ($i) => 'عمود '.$i, range(1, 25));
        $rows = [$headers];
        for ($i = 1; $i <= 1031; $i++) {
            $rows[] = array_map(fn ($j) => 'R'.$i.'C'.$j, range(1, 25));
        }
        $sheets = [$rows];
        for ($i = 1; $i < 9; $i++) {
            $sheets[] = [['المهمة'], ['سجل '.$i]];
        }
        $files = [$this->excel($sheets)];
        for ($i = 1; $i < 6; $i++) {
            $files[] = $this->excel([[['المهمة'], ['ملف '.$i]]]);
        }
        $data = $this->analyze($files)->assertOk()->assertJsonPath('metrics.0.value', 6)
            ->assertJsonPath('metrics.1.value', 14)->assertJsonPath('metrics.2.value', 1044)->json();
        $this->assertGreaterThan(20, count($data['sections']));
        $this->assertGreaterThan(12, count($data['charts']));
        $this->assertSame('R1031C25', $data['sections'][55]['rows'][30][0]);
        $content = array_intersect_key($data, array_flip(['theme', 'accent', 'font', 'chart', 'sections', 'charts', 'metrics']));
        $content += ['number' => '', 'prepared_on' => '2026-11-28', 'author' => $user->username, 'manager' => '', 'attachments' => ''];
        $this->postJson(route('official-reports.store'), ['title' => $data['title'], 'division' => 'الوحدة', 'frequency' => 'daily', 'starts_on' => '2026-11-28', 'ends_on' => '2026-11-28', 'content' => $content])->assertCreated();
        $this->assertCount(count($data['sections']), OfficialReport::firstOrFail()->content['sections']);
        $this->assertCount(count($data['charts']), OfficialReport::firstOrFail()->content['charts']);
        $content['sections'] = [['title' => 'جدول دون تقسيم', 'body' => str_repeat('م', 13000), 'enabled' => true, 'columns' => $headers, 'rows' => array_slice($rows, 1)]];
        $report = OfficialReport::firstOrFail();
        $this->putJson(route('official-reports.update', $report), ['title' => $data['title'], 'division' => 'الوحدة', 'frequency' => 'daily', 'starts_on' => '2026-11-28', 'ends_on' => '2026-11-28', 'content' => $content])->assertOk();
        $saved = $report->fresh()->content['sections'][0];
        $this->assertCount(25, $saved['columns']);
        $this->assertCount(1031, $saved['rows']);
        $this->assertSame(13000, mb_strlen($saved['body']));
    }

    public function test_header_row_after_thirty_and_long_cells_are_preserved(): void
    {
        $this->login();
        $rows = array_fill(0, 30, []);
        $rows[] = ['المهمة'];
        $rows[] = [str_repeat('م', 1500)];
        $this->analyze([$this->excel([$rows])], ['header_row' => 31])->assertOk()->assertJsonPath('sections.1.rows.0.0', str_repeat('م', 1500));
    }

    public function test_chunked_upload_accepts_a_file_larger_than_four_megabytes(): void
    {
        $this->login();
        $file = $this->excel([[['المهمة'], ['ملف كبير']]]);
        $zip = new \ZipArchive;
        $zip->open($file->getRealPath());
        $zip->addFromString('padding.bin', str_repeat('x', 5 * 1024 * 1024));
        $zip->setCompressionName('padding.bin', \ZipArchive::CM_STORE);
        $zip->close();
        $contents = file_get_contents($file->getRealPath());
        $this->assertGreaterThan(4 * 1024 * 1024, strlen($contents));
        $upload = $this->postJson(route('official-reports.uploads.start'), ['name' => 'large.xlsx', 'size' => strlen($contents)])->assertCreated()->json();
        try {
            for ($offset = 0; $offset < strlen($contents); $offset += $upload['chunk_size']) {
                $part = substr($contents, $offset, $upload['chunk_size']);
                $this->post(route('official-reports.uploads.append', $upload['id']), ['offset' => $offset, 'chunk' => UploadedFile::fake()->createWithContent('part.bin', $part)], ['Accept' => 'application/json'])
                    ->assertOk()->assertJsonPath('received', $offset + strlen($part));
            }
            $this->postJson(route('official-reports.import-excel'), ['uploads' => [$upload['id']], 'domain' => 'auto', 'header_row' => 1, 'use_ai' => false])
                ->assertOk()->assertJsonPath('sections.1.rows.0.0', 'ملف كبير');
            $this->assertDirectoryDoesNotExist(storage_path('framework/report-uploads/'.$upload['id']));
        } finally {
            \Illuminate\Support\Facades\File::deleteDirectory(storage_path('framework/report-uploads/'.$upload['id']));
        }
    }

    public function test_chunk_upload_checks_session_ownership_offsets_and_completion(): void
    {
        $this->login();
        $upload = $this->postJson(route('official-reports.uploads.start'), ['name' => 'book.xlsx', 'size' => 4])->assertCreated()->json();
        $owner = session('report_excel_upload_owner');
        $url = route('official-reports.uploads.append', $upload['id']);
        $this->post($url, ['offset' => 1, 'chunk' => UploadedFile::fake()->createWithContent('part.bin', 'a')], ['Accept' => 'application/json'])->assertConflict();
        $this->postJson(route('official-reports.import-excel'), ['uploads' => [$upload['id']], 'domain' => 'auto', 'header_row' => 1, 'use_ai' => false])->assertUnprocessable();
        $this->withSession(['report_excel_upload_owner' => 'another-visitor']);
        $this->deleteJson(route('official-reports.uploads.delete', $upload['id']))->assertNotFound();
        $this->post($url, ['offset' => 0, 'chunk' => UploadedFile::fake()->createWithContent('part.bin', 'a')], ['Accept' => 'application/json'])->assertNotFound();
        $this->withSession(['report_excel_upload_owner' => $owner]);
        $this->deleteJson(route('official-reports.uploads.delete', $upload['id']))->assertNoContent();
    }

    public function test_numeric_summary_excludes_totals_and_does_not_sum_identifiers(): void
    {
        $this->login();
        $data = $this->analyze([$this->excel([[['الجهاز', 'الحالة', 'تكلفة الصيانة', 'رقم الجهاز'],
            ['أ', 'يعمل', 100, 1001], ['ب', 'عاطل', 200, 1002], ['الإجمالي', '', 300, ''],
        ]])])->assertOk()->json();
        $this->assertSame([300], $data['charts'][1]['values']);
        $this->assertSame(2, array_sum($data['charts'][0]['values']));
        $this->assertStringContainsString('تكلفة الصيانة: مجموع 300', $data['sections'][1]['body']);
        $this->assertStringNotContainsString('رقم الجهاز: مجموع', $data['sections'][1]['body']);
        $this->assertCount(3, $data['sections'][1]['rows']);
    }

    public function test_formulas_are_not_executed_and_missing_results_are_reported(): void
    {
        $this->login();
        $file = $this->excel([[['الجهاز', 'الحالة', 'التكلفة'], ['أ', 'عاطل', '=1+2']]]);
        $this->analyze([$file])->assertOk()->assertJsonPath('sections.1.rows.0.2', '0');
        $zip = new \ZipArchive;
        $zip->open($file->getRealPath());
        $xml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $xml = preg_replace('/(<f[^>]*>.*?<\/f>)<v>.*?<\/v>/s', '$1', $xml);
        $zip->addFromString('xl/worksheets/sheet1.xml', $xml);
        $zip->close();
        $response = $this->analyze([$file])->assertOk();
        $this->assertNotEmpty($response->json('warnings'));
        $this->assertSame('', $response->json('sections.1.rows.0.2'));
    }
}
