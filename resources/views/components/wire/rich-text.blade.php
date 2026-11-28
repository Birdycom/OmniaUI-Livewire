{{-- File: resources/views/components/wire/rich-text.blade.php | Map: props -> wire:ignore wrapper (Alpine: html = $wire.entangle(model)) -> x-oc::rich-text
     -> oc-rich-text-change sets html -> a new html from the server goes into the editor (not while it has focus)
     OmniaUI rich text bound to a Livewire string property. Needs oc-squire.js, oc-purify.js and oc-rich-text.js
     (npm install squire-rte dompurify; npx omniaui copy-js squire purify rich-text). Props: model (the property, required),
     live (send every change at once, like wire:model.live; default false: sent with the next request). Everything else
     (placeholder, label, paper, invalid, disabled, readonly, upload-url, max-image-size, min-height, labels, toolbar, id)
     goes to x-oc::rich-text. wire:ignore keeps the editor between renders. Sanitize the HTML on the server too
     (for example with a HTML purifier) before you store or send it. --}}
@props(['model', 'live' => false])
@php
    $pass = [];
    foreach ($attributes->getAttributes() as $key => $val) {
        $pass[preg_match('/^(data-|aria-|wire:|x-|@)/', $key) || ! str_contains($key, '-') ? $key : \Illuminate\Support\Str::camel($key)] = $val;
    }
    $bag = new \Illuminate\View\ComponentAttributeBag($pass);
    $entangle = '$wire.entangle('.\Illuminate\Support\Js::from($model).')'.($live ? '.live' : '');
@endphp
<div wire:ignore
     x-data="{ html: {{ $entangle }}, api: null, sync() { this.api?.setValue(this.html ?? '') } }"
     x-init="api = $el.querySelector('.oc-rich-text')?._ocRichText ?? null; sync(); $watch('html', () => sync())"
     x-on:oc-rich-text-ready="api = $event.detail.api; sync()"
     x-on:oc-rich-text-change="html = $event.detail.html">
    <x-oc::rich-text :attributes="$bag" />
</div>
