{{-- OmniaCSS toast stack: listens for the `oc-toast` browser event (Livewire: $this->ocToast('success', 'Saved') from the WithOcToast trait;
     plain JavaScript: window.dispatchEvent(new CustomEvent('oc-toast', { detail: { type: 'info', title: 'Hi' } }))).
     0.18.0: detail.action = { label: 'Undo', event: 'undo-publish', params: {...} }: a button in the toast; a click dispatches that
     event (Livewire.dispatch when Livewire is loaded, so #[On('undo-publish')] runs; else a window event) and closes the toast.
     Props: top (stack at the top), timeout (ms, default 4000; 0 = stay until dismissed). Place it once in your layout.
     0.19.0: the stack is a popover="manual" in the top layer, above an open modal dialog. A modal dialog makes everything
     outside it inert (also a popover drawn above it), so while one is open the stack moves into the modal dialog opened last
     (not the last one in the page) and goes back to its own place when none is open; every dialog that opens or closes
     moves it again, also while a toast is showing: the toasts stay clickable. During a Livewire morph the stack waits at its
     own place (so what the server adds to the dialog is kept) and moves in again afterwards; a dialog that leaves the page
     gives it back to its own place. --}}
@props(['top' => false, 'timeout' => 4000])
<div wire:ignore popover="manual" {{ $attributes->class(['oc-toast-container', 'oc-toast-container--top' => $top])->merge(['data-oc-toast-stack' => '', 'data-timeout' => $timeout, 'aria-live' => 'polite']) }}></div>
@once
    <script>
        (() => {
            const glyphs = { success: '✓', error: '!', warning: '!', info: 'i' };
            // The modal dialog on top is the one opened last, wherever it sits in the page: keep the opening order.
            const opened = [];
            const topModal = () => {
                let open;
                try { open = [...document.querySelectorAll('dialog:modal')]; } catch { return null; }
                open.sort((a, b) => opened.indexOf(a) - opened.indexOf(b));
                return open[open.length - 1] || null;
            };
            const isOpen = (stack) => { try { return stack.matches(':popover-open'); } catch { return false; } };
            const homes = new WeakMap();
            const stacks = new Set();
            // A Livewire morph of the dialog (or a dialog that leaves the page) takes the stack out of the document:
            // put it back at its own place (or at the end of the body), unless the page now has another stack.
            const restore = (stack) => {
                if (stack.isConnected) return true;
                const mark = homes.get(stack);
                if (!mark || (!mark.isConnected && document.querySelector('[data-oc-toast-stack]'))) { stacks.delete(stack); return false; }
                if (mark.isConnected) mark.after(stack); else document.body.append(stack);
                return true;
            };
            // Livewire compares the children of a morphed dialog in order, so a stack inside it would take the place of what the
            // server adds at the end of the dialog. Before a morph the stack goes back to its own place; after it, it moves in again.
            // A morph that fails never reports `morphed`: the next task ends the wait anyway.
            const morphing = new Set();
            const settle = (el) => {
                if (!morphing.delete(el)) return;
                new Set([...stacks, ...document.querySelectorAll('[data-oc-toast-stack]')]).forEach(place);
            };
            const keep = () => {
                // The server HTML of a morphed dialog does not hold the stack: Livewire must not remove it (wire:ignore only skips updates).
                window.Livewire.hook('morph.removing', ({ el, skip }) => { if (el.matches && el.matches('[data-oc-toast-stack]')) skip(); });
                window.Livewire.hook('morph', ({ el }) => {
                    if (!el) return;
                    morphing.add(el);
                    setTimeout(() => settle(el));
                    stacks.forEach((stack) => {
                        if (!(stack.parentNode instanceof HTMLDialogElement) || !el.contains(stack)) return;
                        if (isOpen(stack)) stack.hidePopover();
                        const mark = homes.get(stack);
                        if (mark && mark.isConnected) mark.after(stack); else document.body.append(stack);
                    });
                });
                window.Livewire.hook('morphed', ({ el }) => settle(el));
            };
            if (window.Livewire && window.Livewire.hook) keep(); else document.addEventListener('livewire:init', keep, { once: true });
            // Show the stack on top of the top layer (inside the topmost modal dialog while one is open); hide it when empty.
            const place = (stack) => {
                if (!stack.showPopover) return; // no popover support: the stack stays a plain fixed corner
                if (!restore(stack)) return;
                stacks.add(stack);
                if (!homes.has(stack)) { const mark = document.createComment('oc-toast-stack'); stack.before(mark); homes.set(stack, mark); }
                const filled = stack.querySelector('.oc-toast') !== null;
                const dialog = filled && !morphing.size ? topModal() : null;
                if (isOpen(stack)) stack.hidePopover();
                if (dialog && stack.parentNode !== dialog) {
                    dialog.append(stack);
                } else if (!dialog) {
                    const mark = homes.get(stack);
                    if (mark.isConnected) { if (stack.previousSibling !== mark) mark.after(stack); } else if (stack.parentNode instanceof HTMLDialogElement) document.body.append(stack);
                }
                if (filled) stack.showPopover();
            };
            // Every dialog that opens or closes places the stack again (also while a toast is showing).
            new MutationObserver((records) => {
                let changed = false;
                for (const record of records) {
                    if (record.type === 'attributes') {
                        if (record.target.localName !== 'dialog') continue;
                        const at = opened.indexOf(record.target);
                        if (at > -1) opened.splice(at, 1);
                        if (record.target.hasAttribute('open')) opened.push(record.target);
                        changed = true;
                    } else if (opened.some((dialog) => !dialog.isConnected) || [...stacks].some((stack) => !stack.isConnected)) {
                        opened.splice(0, opened.length, ...opened.filter((dialog) => dialog.isConnected));
                        changed = true;
                    }
                }
                if (changed) new Set([...stacks, ...document.querySelectorAll('[data-oc-toast-stack]')]).forEach(place);
            }).observe(document.documentElement, { attributes: true, attributeFilter: ['open'], subtree: true, childList: true });
            const drop = (toast, stack) => { toast.remove(); place(stack); };
            const el = (tag, className, text) => {
                const node = document.createElement(tag);
                if (className) node.className = className;
                if (text !== undefined && text !== null) node.textContent = text;
                return node;
            };
            window.addEventListener('oc-toast', (event) => {
                const detail = Array.isArray(event.detail) ? event.detail[0] : event.detail;
                const stack = document.querySelector('[data-oc-toast-stack]') || [...stacks].find(restore);
                if (!stack || !detail) return;
                const type = ['success', 'error', 'warning', 'info'].includes(detail.type) ? detail.type : 'info';
                const toast = el('div', 'oc-toast oc-toast--' + type);
                toast.setAttribute('role', type === 'error' ? 'alert' : 'status');
                const icon = el('span', 'oc-toast-icon', glyphs[type]);
                icon.setAttribute('aria-hidden', 'true');
                const body = el('div', 'oc-toast-body');
                body.append(el('p', 'oc-toast-title', detail.title || ''));
                if (detail.description) body.append(el('p', 'oc-toast-description', detail.description));
                const close = el('button', 'oc-toast-close', '×');
                close.type = 'button';
                close.setAttribute('aria-label', 'Dismiss');
                close.addEventListener('click', () => drop(toast, stack));
                toast.append(icon, body);
                const action = detail.action;
                if (action && action.label) {
                    const button = el('button', 'oc-toast-action', action.label);
                    button.type = 'button';
                    button.addEventListener('click', () => {
                        if (action.event) {
                            if (window.Livewire && window.Livewire.dispatch) window.Livewire.dispatch(action.event, action.params || {});
                            else window.dispatchEvent(new CustomEvent(action.event, { detail: action.params || {} }));
                        }
                        drop(toast, stack);
                    });
                    toast.append(button);
                }
                toast.append(close);
                stack.append(toast);
                place(stack);
                const timeout = detail.timeout ?? (detail.action ? Math.max(10000, Number(stack.dataset.timeout || 4000)) : Number(stack.dataset.timeout || 4000));
                if (timeout > 0) setTimeout(() => drop(toast, stack), timeout);
            });
        })();
    </script>
@endonce
