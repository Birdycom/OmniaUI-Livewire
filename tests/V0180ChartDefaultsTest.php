<?php

// File: tests/V0180ChartDefaultsTest.php
// Map: chart-line in a Livewire view: own data without labels (no demo text, months or data) -> variant spark (no axes, legend)
// Regression 0.18.0: missing props used to fall back to demo text, demo months and demo data; spark drew axes that overflowed a tile.

declare(strict_types=1);

namespace Omniacss\Livewire\Tests;

use Livewire\Component;
use Livewire\Livewire;

class V0180ChartDefaultsTest extends TestCase
{
    public function test_chart_line_in_a_livewire_view_shows_only_the_component_data(): void
    {
        Livewire::test(ChartDefaultsComponent::class)
            ->assertSeeHtml('aria-label="Orders 3"')
            ->assertSeeHtml('<ul class="oc-chart-line__cols" style="--n:5">')
            ->assertDontSeeHtml('oc-chart-line__x')
            ->assertDontSeeHtml('oc-chart-line__head')
            ->assertDontSee('Visitors')
            ->assertDontSee('January')
            ->assertDontSee('Desktop')
            ->set('values', [3, 5, 4, 8, 6, 7])
            ->assertSeeHtml('<ul class="oc-chart-line__cols" style="--n:6">');
    }

    public function test_spark_in_a_livewire_view_draws_no_axes_or_legend(): void
    {
        $html = $this->render(
            '<x-oc::chart-line variant="spark" :series="[[\'name\' => \'Sign-ups\', \'values\' => [42, 48, 45, 51]]]" :labels="[\'Week 1\', \'Week 2\', \'Week 3\', \'Week 4\']" />'
        );

        $this->assertStringContainsString('oc-chart-line--spark', $html);
        foreach (['oc-chart-line__y', 'oc-chart-line__x', 'oc-chart-legend'] as $class) {
            $this->assertStringNotContainsString('class="'.$class.'"', $html);
        }
        $this->assertStringContainsString('<strong>Week 1</strong>', $html);
    }
}

class ChartDefaultsComponent extends Component
{
    public array $values = [3, 5, 4, 8, 6];

    public function render(): string
    {
        return <<<'BLADE'
            <div><x-oc::chart-line :series="[['name' => 'Orders', 'values' => $values]]" /></div>
            BLADE;
    }
}
