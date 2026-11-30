<?php

// File: tests/V0180PopoverTest.php
// Map: x-oc::popover with model -> Alpine entangle on the panel -> show() opens with the trigger as source ->
//      model off cancels a waiting open (data-oc-settling) -> no inline style
// 0.18.0: with oc-popover.js a Livewire popover opened while a sheet slides in waits until its trigger stands still.

declare(strict_types=1);

namespace Omniacss\Livewire\Tests;

class V0180PopoverTest extends TestCase
{
    public function test_popover_with_model_opens_from_its_trigger_and_can_cancel_a_wait(): void
    {
        $html = $this->render('<x-oc::wire.sheet name="layer" title="Layer of Company 1"><x-oc::popover id="dims" model="dimensionsOpen"><x-oc::popover.trigger>Dimensions</x-oc::popover.trigger><x-oc::popover.content title="Dimensions">Customer 1</x-oc::popover.content></x-oc::popover></x-oc::wire.sheet>');

        $this->assertStringContainsString('popovertarget="dims"', $html);
        $this->assertMatchesRegularExpression('/<div id="dims"[^>]*class="oc-popover"[^>]*popover/', $html);
        $this->assertStringContainsString("open: \$wire.entangle('dimensionsOpen')", $html);
        $this->assertStringContainsString('wire:ignore.self', $html);
        // show(): the trigger with popovertarget is the source, so CSS anchors the panel there and oc-popover.js waits for it
        $this->assertStringContainsString("document.querySelector(`[popovertarget='\${CSS.escape(this.\$el.id)}']`)", $html);
        $this->assertStringContainsString('this.$el.showPopover({ source: t })', $html);
        // the model turned off while the open waits: removing data-oc-settling cancels it
        $this->assertStringContainsString("\$el.matches(':popover-open') ? \$el.hidePopover() : \$el.removeAttribute('data-oc-settling')", $html);
        $this->assertStringContainsString("x-on:toggle=\"open = \$event.newState === 'open'\"", $html);
        $this->assertDoesNotMatchRegularExpression('/<div id="dims"[^>]*style=/', $html);
    }
}
