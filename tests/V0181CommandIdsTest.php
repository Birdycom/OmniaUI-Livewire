<?php

// File: tests/V0181CommandIdsTest.php
// Map: <x-oc::command> without an id inside a Livewire component -> the base carries the wire:id -> the same ids after a
//      Livewire update (only that component renders again)
// Regression (0.18.1 bugscan round 3): a page counter alone restarted at 1 on a Livewire update, so the ids changed.

declare(strict_types=1);

namespace Omniacss\Livewire\Tests;

use Livewire\Component;
use Livewire\Livewire;

class V0181CommandIdsTest extends TestCase
{
    public function test_a_palette_without_an_id_keeps_its_ids_over_livewire_renders(): void
    {
        $test = Livewire::test(CommandIdsComponent::class);
        $id = $test->id();
        $first = $test->html();
        $this->assertStringContainsString('id="oc-command-'.$id.'-1-list"', $first);
        $this->assertStringContainsString('id="oc-command-'.$id.'-2-list"', $first);
        $test->set('query', 'invoice');
        $second = $test->html();
        $this->assertStringContainsString('id="oc-command-'.$id.'-1-list"', $second);
        $this->assertStringContainsString('aria-activedescendant="oc-command-'.$id.'-1-option-New_20_invoice"', $second);
    }
}

class CommandIdsComponent extends Component
{
    public string $query = '';

    public function render(): string
    {
        return <<<'BLADE'
            <div>
                <x-oc::command :items="[['label' => 'New invoice', 'selected' => true]]" />
                <x-oc::command :items="[['label' => 'New invoice', 'selected' => true]]" />
            </div>
        BLADE;
    }
}
