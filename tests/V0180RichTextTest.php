<?php

// File: tests/V0180RichTextTest.php
// Map: x-oc::wire.rich-text -> wire:ignore wrapper with $wire.entangle (deferred / live) -> props passed to x-oc::rich-text
// The rich text editor of 0.18.0 bound to a Livewire property.

declare(strict_types=1);

namespace Omniacss\Livewire\Tests;

class V0180RichTextTest extends TestCase
{
    public function test_wire_rich_text_entangles_the_property(): void
    {
        $html = $this->render('<x-oc::wire.rich-text model="body" id="mail" placeholder="Write your message" label="Mail text" paper upload-url="/signature-images" />');

        $this->assertStringContainsString('wire:ignore', $html);
        $this->assertStringContainsString('html: $wire.entangle(&#039;body&#039;)', $html);
        $this->assertStringNotContainsString(".live", $html);
        $this->assertStringContainsString('x-on:oc-rich-text-change="html = $event.detail.html"', $html);
        $this->assertStringContainsString('x-on:oc-rich-text-ready="api = $event.detail.api; sync()"', $html);
        // the props reach x-oc::rich-text
        $this->assertStringContainsString('class="oc-rich-text oc-rich-text--paper"', $html);
        $this->assertStringContainsString('id="mail"', $html);
        $this->assertStringContainsString('data-placeholder="Write your message"', $html);
        $this->assertStringContainsString('data-oc-upload-url="/signature-images"', $html);
        $this->assertStringContainsString('aria-label="Mail text"', $html);
        $this->assertStringNotContainsString('model="body"', $html);
    }

    public function test_live_sends_every_change(): void
    {
        $html = $this->render('<x-oc::wire.rich-text model="signature" live />');
        $this->assertStringContainsString('$wire.entangle(&#039;signature&#039;).live', $html);
    }
}
