<?php

namespace Tests\Feature;

use App\Livewire\DataTransfer;
use App\Models\ActivityLog;
use App\Models\Budget;
use App\Models\Category;
use App\Models\Currency;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use App\Services\DataExchange;
use App\Support\Translator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Tests\TestCase;

class DataTransferTest extends TestCase
{
    use RefreshDatabase;

    private function boss(): User
    {
        return User::factory()->create(['role' => 'admin'])->fresh();
    }

    private function csv(string $text): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('list.csv', $text);
    }

    public function test_the_page_walks_from_the_choice_to_the_template(): void
    {
        $admin = $this->boss();
        $this->actingAs($admin)->get(route('impex.index'))->assertOk()->assertSee('Import or export')->assertSee('Which list');
        $this->actingAs(User::factory()->create(['role' => 'buyer']))->get(route('impex.index'))->assertForbidden();

        Livewire::actingAs($admin)->test(DataTransfer::class)
            ->call('choose', 'import')->assertSet('step', 2)->assertSee('Suppliers')->assertSee('Budgets')->assertDontSee('Purchase orders')
            ->call('pick', 'orders')->assertSet('step', 2)
            ->call('pick', 'products')->assertSet('step', 3)->assertSee('The file looks like this')->assertSee('sku')->assertSee('PPE-0001')->assertSee('Excel template')
            ->call('back')->assertSet('step', 2)->call('back')->assertSet('step', 1);
    }

    public function test_every_list_has_a_template_that_matches_its_columns(): void
    {
        $data = app(DataExchange::class);
        foreach (DataExchange::SETS as $key => $set) {
            $this->assertTrue(\Illuminate\Support\Facades\Route::has($set[4]), $key);
            if ($set[5]) {
                [$head, $rows] = $data->template($key);
                $this->assertSame(array_column($data->columns($key), 0), $head);
                $this->assertCount(count($head), $rows[0]);
            } else {
                $this->assertSame([], $data->columns($key));
            }
        }
        $this->assertStringContainsString('.xlsx', Livewire::actingAs($this->boss())->test(DataTransfer::class)->call('choose', 'import')->call('pick', 'categories')->call('template')->effects['download']['name']);
    }

    public function test_an_import_runs_in_parts_and_reports_every_skipped_row(): void
    {
        $admin = $this->boss();
        Category::create(['name' => 'Steel', 'slug' => 'steel']);
        Supplier::factory()->create(['name' => 'Old Supplier']);
        $rows = "name,email,city,contact,phone,category\n";
        for ($i = 1; $i <= 45; $i++) {
            $rows .= "Imported Co {$i},co{$i}@example.test,Baku,,,Steel\n";
        }
        $rows .= "Old Supplier,,,,,\n,missing@example.test,,,,\nBad Mail Co,not-an-email,,,,\nNo Cat Co,,,,,Unknown\n";

        $page = Livewire::actingAs($admin)->test(DataTransfer::class)->call('choose', 'import')->call('pick', 'suppliers')
            ->set('file', $this->csv($rows))->call('check')->assertSet('total', 49)->assertSee('Imported Co 1')->assertSee('Start the import');
        $this->assertSame(1, Supplier::count());

        $page->call('start')->assertSet('step', 4)->call('work')->assertSet('done', 40)->assertSet('finished', false)->assertSee('Rows done')
            ->call('work')->assertSet('finished', true)->assertSet('step', 5)->assertSet('saved', 45)->assertSet('skipped', 4)
            ->assertSee('The import is finished')->assertSee('Row 47: "Old Supplier" already exists.')->assertSee('Row 48: the name is empty.')
            ->assertSee('Row 49: "not-an-email" is not an email address.')->assertSee('Row 50: the category "Unknown" does not exist.')
            ->assertSee(route('suppliers.index', ['status' => 'pending']), false);
        $this->assertSame(46, Supplier::count());
        $this->assertSame('pending', Supplier::where('name', 'Imported Co 7')->value('status'));
        $this->assertTrue(ActivityLog::where('area', 'Import')->where('action', 'Imported suppliers: 45 saved, 4 skipped')->exists());
        // A finished import cannot be run a second time.
        $page->call('work');
        $this->assertSame(46, Supplier::count());
    }

    public function test_a_file_without_the_required_columns_is_refused_before_anything_is_saved(): void
    {
        Livewire::actingAs($this->boss())->test(DataTransfer::class)->call('choose', 'import')->call('pick', 'products')
            ->set('file', $this->csv("name,unit\nHelmet,pcs\n"))->call('check')->assertSet('total', 0)->assertSet('step', 3);
        $this->assertSame(0, Product::count());
    }

    public function test_categories_products_and_budgets_are_imported_by_their_rules(): void
    {
        $data = app(DataExchange::class);
        Currency::firstOrCreate(['code' => 'USD'], ['name' => 'US dollar', 'symbol' => '$', 'active' => true]);

        $this->assertNull($data->save('categories', ['name' => 'Safety', 'parent' => '']));
        $this->assertNull($data->save('categories', ['name' => 'Helmets', 'parent' => 'Safety']));
        $this->assertSame(Category::where('name', 'Safety')->value('id'), Category::where('name', 'Helmets')->value('parent_id'));
        $this->assertStringContainsString('already exists', $data->save('categories', ['name' => 'Safety', 'parent' => '']));
        $this->assertStringContainsString('does not exist', $data->save('categories', ['name' => 'Boots', 'parent' => 'Nowhere']));

        $this->assertNull($data->save('products', ['sku' => 'PPE-1', 'name' => 'Helmet', 'unit' => 'pcs', 'category' => 'Helmets', 'description' => '']));
        $this->assertSame('the SKU "PPE-1" already exists.', $data->save('products', ['sku' => 'PPE-1', 'name' => 'Helmet 2', 'unit' => 'pcs']));
        $this->assertSame('the unit is empty.', $data->save('products', ['sku' => 'PPE-2', 'name' => 'Gloves', 'unit' => '']));

        $this->assertNull($data->save('budgets', ['year' => '2027', 'category' => 'Safety', 'amount' => '1250.50', 'currency' => 'USD']));
        $this->assertSame(125050, Budget::where('year', 2027)->value('amount_cents'));
        $this->assertSame('the amount must be a number above zero.', $data->save('budgets', ['year' => '2027', 'category' => 'Safety', 'amount' => '0']));
        $this->assertSame('the year must be four digits.', $data->save('budgets', ['year' => '27', 'category' => 'Safety', 'amount' => '10']));
    }

    public function test_an_export_writes_the_file_logs_it_and_never_holds_passwords(): void
    {
        $admin = $this->boss();
        Supplier::factory()->count(3)->create();
        $page = Livewire::actingAs($admin)->test(DataTransfer::class)->call('choose', 'export')->assertSee('Purchase orders')->assertSee('Users')
            ->call('pick', 'suppliers')->assertSet('total', 3)->assertSee('rows will be in the file')->set('format', 'csv')
            ->call('start')->assertSet('step', 4)->call('download')->assertSet('step', 5)->assertSee('The export is ready')->assertSee(route('suppliers.index'), false);
        $this->assertStringEndsWith('.csv', $page->effects['download']['name']);
        $this->assertTrue(ActivityLog::where('area', 'Export')->where('action', 'Exported suppliers: 3 rows')->exists());

        [$head, $rows] = app(DataExchange::class)->export('users');
        $this->assertNotContains('password', $head);
        $this->assertStringNotContainsString($admin->password, json_encode(iterator_to_array($rows)));
    }

    public function test_the_page_is_translated(): void
    {
        $admin = $this->boss();
        $pages = [Livewire::actingAs($admin)->test(DataTransfer::class)->html(),
            Livewire::actingAs($admin)->test(DataTransfer::class)->call('choose', 'import')->html(),
            Livewire::actingAs($admin)->test(DataTransfer::class)->call('choose', 'export')->html(),
            Livewire::actingAs($admin)->test(DataTransfer::class)->call('choose', 'import')->call('pick', 'budgets')->html(),
            Livewire::actingAs($admin)->test(DataTransfer::class)->call('choose', 'export')->call('pick', 'users')->html()];
        foreach (['az', 'ru'] as $locale) {
            foreach ($pages as $html) {
                $this->assertSame([], array_values(array_filter(Translator::untranslated($html, $locale), fn ($t) => ! preg_match('/^(CSV|Excel \(\.xlsx\)|Format|\.\.\.|[A-Z]|\*)$/u', $t))), "Import / export text without a {$locale} translation.");
            }
        }
    }
}
