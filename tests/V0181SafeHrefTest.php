<?php

// File: tests/V0181SafeHrefTest.php
// Map: row actions with script hrefs (javascript: in six spellings) -> no "javascript:" in the table, the action becomes the
// button -> a safe href stays a link
// Regression (0.18.1): the Livewire data table wrote the row action href straight from actions().

declare(strict_types=1);

namespace Omniacss\Livewire\Tests;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Omniacss\Livewire\DataTable;

class V0181SafeHrefTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('people', function ($table): void {
            $table->id();
            $table->string('name');
        });
        DB::table('people')->insert(['name' => 'Customer 1']);
    }

    public function test_script_hrefs_in_row_actions_are_dropped(): void
    {
        $html = Livewire::test(V0181ScriptActionsTable::class)->html();
        $decoded = html_entity_decode(html_entity_decode($html, ENT_QUOTES | ENT_HTML5), ENT_QUOTES | ENT_HTML5);
        foreach ([$html, $decoded] as $text) {
            $this->assertDoesNotMatchRegularExpression('/javascript:|avascript:/i', $text);
        }
        $this->assertStringContainsString('href="/people/1"', $html);
        // without a safe href the action is the button, with its own classes
        $this->assertStringContainsString('<button class="oc-table-row-action" type="button" wire:click="">Action 1</button>', $html);
        $this->assertStringContainsString('class="oc-btn oc-btn--soft-primary oc-btn--icon oc-btn--sm oc-tooltip" type="button"', $html);
    }
}

class V0181ScriptActionsTable extends DataTable
{
    protected function columns(): array
    {
        return ['name' => 'Name'];
    }

    protected function query(): Builder
    {
        return DB::table('people');
    }

    protected function actions(mixed $row): array
    {
        $bad = ['javascript:alert(1)', ' JaVaScRiPt:alert(1)', "\tjavascript:x", '&#106;avascript:x', '&#106avascript:x', '&#x6A;avascript:x'];
        $actions = [['label' => 'Edit', 'href' => '/people/'.$row->id], 'not an action'];
        foreach ($bad as $i => $href) {
            $actions[] = ['label' => 'Action '.($i + 1), 'href' => $href];
            $actions[] = ['label' => 'Icon '.($i + 1), 'href' => $href, 'icon' => 'mdi:eye-outline'];
        }

        return $actions;
    }
}
