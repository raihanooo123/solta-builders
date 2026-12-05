@php
    $reveal = $this->reveal();
    $config = $this->editorConfig();
    $blockers = $reveal->blockers();
    $alignment = $reveal->alignmentFingerprint();
    $content = $reveal->contentFingerprint();
    $previewUrl = $this->previewUrl();
@endphp

<x-filament-panels::page>
    {{-- Scoped styles: the admin has no custom theme, so utility classes may not exist. --}}
    <style>
        .xr-stack { display: grid; grid-template-columns: minmax(0, 1fr); gap: 1rem; }
        .xr-check { display: flex; gap: 0.6rem; align-items: flex-start; font-size: 0.875rem; }
        .xr-check input { margin-top: 0.2rem; flex: none; }
        .xr-row { display: flex; flex-wrap: wrap; gap: 0.75rem; align-items: center; }
        .xr-layout { display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.5rem; }
        @media (min-width: 1280px) { .xr-layout { grid-template-columns: minmax(0, 3fr) minmax(0, 2fr); align-items: start; } }
        .xr-frame { position: relative; aspect-ratio: 4 / 3; overflow: hidden; border-radius: 0.5rem; background: repeating-conic-gradient(#d1d5db 0 25%, #f3f4f6 0 50%) 0 0 / 24px 24px; }
        .xr-frame:focus-visible { outline: 3px solid #d4a63a; outline-offset: 3px; }
        .xr-frame img { position: absolute; max-width: none; user-select: none; pointer-events: none; }
        .xr-pins { cursor: crosshair; touch-action: none; }
        .xr-pin { position: absolute; transform: translate(-50%, -50%); width: 2rem; height: 2rem; border-radius: 9999px; border: 2px solid #fff; background: #d4a63a; color: #151618; font-weight: 700; font-size: 0.8rem; cursor: grab; box-shadow: 0 2px 6px rgb(0 0 0 / 0.4); display: flex; align-items: center; justify-content: center; }
        .xr-pin[data-selected="true"] { background: #fff; }
        .xr-pin:focus-visible { outline: 3px solid #151618; outline-offset: 2px; }
        .xr-pin-label { position: absolute; transform: translateY(-50%); padding: 0.15rem 0.45rem; border-radius: 0.25rem; background: rgb(21 22 24 / 0.85); color: #fff; font-size: 0.75rem; font-weight: 600; white-space: nowrap; pointer-events: none; }
        .xr-note { border-left: 4px solid #b7860b; background: #fbf6e9; color: #1f2124; padding: 0.6rem 0.8rem; border-radius: 0.25rem; font-size: 0.875rem; }
        .xr-help { font-size: 0.875rem; opacity: 0.8; }
        .xr-control { display: grid; gap: 0.25rem; font-size: 0.875rem; }
        .xr-control-row { display: grid; grid-template-columns: minmax(0, 1fr) 5.5rem; gap: 0.5rem; align-items: center; }
        .xr-control input[type="range"] { width: 100%; accent-color: #b7860b; }
        .xr-number { width: 100%; border: 1px solid rgb(156 163 175 / 0.6); border-radius: 0.375rem; padding: 0.3rem 0.45rem; background: transparent; color: inherit; font-size: 0.875rem; }
        .xr-text { width: 100%; border: 1px solid rgb(156 163 175 / 0.6); border-radius: 0.375rem; padding: 0.4rem 0.55rem; background: transparent; color: inherit; }
        .xr-tabs { display: inline-flex; border: 1px solid rgb(156 163 175 / 0.6); border-radius: 0.5rem; overflow: hidden; }
        .xr-tabs button { padding: 0.4rem 0.8rem; font-size: 0.875rem; font-weight: 600; }
        .xr-tabs button[aria-pressed="true"] { background: #b7860b; color: #151618; }
        .xr-pin-row { display: grid; gap: 0.5rem; grid-template-columns: 2rem minmax(0, 1fr) 4.5rem 4.5rem; align-items: end; border: 0; padding: 0; margin: 0; min-width: 0; }
        .xr-pin-row > :last-child { grid-column: 2 / -1; justify-self: start; }
        .xr-badge { display: inline-flex; align-items: center; gap: 0.35rem; font-size: 0.8rem; font-weight: 600; padding: 0.15rem 0.55rem; border-radius: 9999px; }
        .xr-ok { background: #d1fae5; color: #065f46; }
        .xr-todo { background: #fee2e2; color: #991b1b; }
        .xr-neutral { background: #e5e7eb; color: #1f2937; }
        .xr-gates { display: grid; gap: 0.35rem; font-size: 0.9rem; }
        .xr-preview-scroll { overflow-x: auto; border: 1px solid rgb(156 163 175 / 0.5); border-radius: 0.5rem; }
        .xr-preview-scroll iframe { display: block; height: 780px; border: 0; background: #fff; }
        .xr-sr { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; }
    </style>

    {{--
        Browser half of the editor. Same frame maths as App\Support\Portfolio\RevealFrame
        and resources/js/lib/reveal-frame.ts. The server re-checks everything.
    --}}
    <script>
        window.soltaRevealEditor = (config) => ({
            img: { finished: config.finished, behind: config.behind },
            frames: { finished: { ...config.finishedFrame }, behind: { ...config.behindFrame } },
            savedFrames: JSON.stringify({ finished: config.finishedFrame, behind: config.behindFrame }),
            pins: config.pins.map((pin) => ({ ...pin })),
            savedPins: JSON.stringify(config.pins),
            status: config.status,
            limits: config.limits,
            target: 'behind',
            opacity: 50,
            confirmChecked: false,
            busy: false,
            dragging: null,
            selected: null,

            round(value, places = 2) { const factor = 10 ** places; return Math.round(value * factor) / factor; },
            clamp(value, min, max) { return Math.min(max, Math.max(min, Number(value) || 0)); },
            aspect(which) { return this.img[which].width / this.img[which].height; },
            box(which) {
                const aspect = this.aspect(which);
                return aspect >= 4 / 3 ? { width: (3 * aspect / 4) * 100, height: 100 } : { width: 100, height: (4 / aspect / 3) * 100 };
            },
            photoStyle(which) {
                const frame = this.frames[which];
                const box = this.box(which);
                return `left: calc(50% + ${frame.x}%); top: calc(50% + ${frame.y}%); width: ${box.width}%; height: ${box.height}%; transform: translate(-50%, -50%) rotate(${frame.rotate}deg) scale(${frame.scale});`;
            },
            covers(which) {
                const frame = this.frames[which];
                const aspect = this.aspect(which);
                const [baseWidth, baseHeight] = aspect >= 4 / 3 ? [3 * aspect, 3] : [4, 4 / aspect];
                const halfWidth = baseWidth * frame.scale / 2;
                const halfHeight = baseHeight * frame.scale / 2;
                const centreX = frame.x / 100 * 4;
                const centreY = frame.y / 100 * 3;
                const angle = frame.rotate * Math.PI / 180;
                return [[-2, -1.5], [2, -1.5], [2, 1.5], [-2, 1.5]].every(([cornerX, cornerY]) => {
                    const dx = cornerX - centreX;
                    const dy = cornerY - centreY;
                    const localX = dx * Math.cos(angle) + dy * Math.sin(angle);
                    const localY = -dx * Math.sin(angle) + dy * Math.cos(angle);
                    return Math.abs(localX) <= halfWidth + 0.001 && Math.abs(localY) <= halfHeight + 0.001;
                });
            },
            get covered() { return this.covers('finished') && this.covers('behind'); },
            get framesDirty() { return JSON.stringify(this.frames) !== this.savedFrames; },
            get pinsDirty() { return JSON.stringify(this.pins) !== this.savedPins; },
            get frame() { return this.frames[this.target]; },
            range(key) {
                const limits = this.limits;
                return {
                    x: [-limits.shift, limits.shift],
                    y: [-limits.shift, limits.shift],
                    scale: [limits.minScale, limits.maxScale],
                    rotate: [-limits.rotate, limits.rotate],
                }[key];
            },
            set(key, value) {
                if (key === 'rotate' && this.target === 'finished') {
                    return;
                }
                const [min, max] = this.range(key);
                this.frames[this.target][key] = this.round(this.clamp(value, min, max), key === 'scale' ? 3 : 2);
            },
            nudge(event) {
                const steps = {
                    ArrowLeft: ['x', -0.2], ArrowRight: ['x', 0.2], ArrowUp: ['y', -0.2], ArrowDown: ['y', 0.2],
                    '+': ['scale', 0.005], '=': ['scale', 0.005], '-': ['scale', -0.005],
                    '[': ['rotate', -0.1], ']': ['rotate', 0.1],
                };
                const step = steps[event.key];
                if (! step) {
                    return;
                }
                event.preventDefault();
                this.set(step[0], this.frame[step[0]] + step[1] * (event.shiftKey ? 10 : 1));
            },
            reset() {
                this.frames[this.target] = { x: 0, y: 0, scale: 1, rotate: 0 };
            },
            async saveFrames(confirm = false) {
                this.busy = true;
                try {
                    this.status = await this.$wire.saveFrames(this.frames.finished, this.frames.behind);
                    this.savedFrames = JSON.stringify(this.frames);
                    if (confirm) {
                        this.status = await this.$wire.confirmAlignment();
                        this.confirmChecked = false;
                    }
                } finally {
                    this.busy = false;
                }
            },

            point(event) {
                const rect = this.$refs.pinFrame.getBoundingClientRect();
                return {
                    x: this.round(this.clamp((event.clientX - rect.left) / rect.width * 100, 0, 100)),
                    y: this.round(this.clamp((event.clientY - rect.top) / rect.height * 100, 0, 100)),
                };
            },
            addPin(event) {
                if (event.target.closest('[data-pin]') || this.pins.length >= this.limits.pins) {
                    return;
                }
                this.pins.push({ text: '', ...this.point(event) });
                const index = this.pins.length - 1;
                this.selected = index;
                // After the list has rendered and the click has finished moving focus.
                this.$nextTick(() => requestAnimationFrame(() => document.getElementById(`xr-pin-text-${index}`)?.focus()));
            },
            startDrag(index, event) {
                event.currentTarget.setPointerCapture(event.pointerId);
                this.dragging = index;
                this.selected = index;
            },
            drag(index, event) {
                if (this.dragging !== index) {
                    return;
                }
                Object.assign(this.pins[index], this.point(event));
            },
            endDrag() {
                this.dragging = null;
            },
            pinKey(index, event) {
                const moves = { ArrowLeft: ['x', -0.5], ArrowRight: ['x', 0.5], ArrowUp: ['y', -0.5], ArrowDown: ['y', 0.5] };
                if (event.key === 'Delete' || event.key === 'Backspace') {
                    event.preventDefault();
                    this.removePin(index);
                    return;
                }
                const move = moves[event.key];
                if (! move) {
                    return;
                }
                event.preventDefault();
                const pin = this.pins[index];
                pin[move[0]] = this.round(this.clamp(pin[move[0]] + move[1] * (event.shiftKey ? 10 : 1), 0, 100));
            },
            setPin(index, key, value) {
                this.pins[index][key] = this.round(this.clamp(value, 0, 100));
            },
            removePin(index) {
                this.pins.splice(index, 1);
                this.selected = null;
            },
            pinName(index) {
                const pin = this.pins[index];
                return @js(__('admin.reveal.pin', ['number' => '#'])).replace('#', index + 1)
                    + (pin.text ? `: ${pin.text}` : '') + ` (${pin.x}%, ${pin.y}%)`;
            },
            async savePins() {
                this.busy = true;
                try {
                    this.status = await this.$wire.savePins(this.pins);
                    this.savedPins = JSON.stringify(this.pins);
                } finally {
                    this.busy = false;
                }
            },
        });
    </script>

    <div class="xr-stack">
        <div class="xr-row">
            @if ($reveal->isLive())
                <span class="xr-badge xr-ok">{{ __('admin.reveal.status.live') }}</span>
            @elseif ($reveal->changedSincePublishing())
                <span class="xr-badge xr-todo">{{ __('admin.reveal.status.changed') }}</span>
            @else
                <span class="xr-badge xr-neutral">{{ __('admin.reveal.status.draft') }}</span>
            @endif
        </div>

        @if ($reveal->isLive())
            <p class="xr-note">{{ __('admin.reveal.live_warning') }}</p>
        @endif
    </div>

    {{-- 1. Photos --}}
    <x-filament::section :heading="__('admin.reveal.steps.photos')" :description="__('admin.reveal.intro')">
        <div class="xr-stack">
            <p class="xr-note">{{ __('admin.reveal.checklist') }}</p>
            <form wire:submit="savePhotos" class="xr-stack">
                {{ $this->form }}
                <div>
                    <x-filament::button type="submit">{{ __('admin.reveal.save_photos') }}</x-filament::button>
                </div>
            </form>
        </div>
    </x-filament::section>

    @if ($alignment !== null && $config === null)
        <p class="xr-note" role="status">{{ __('admin.reveal.processing') }}</p>
    @endif

    @if ($config !== null)
        <div
            wire:key="xr-editor-{{ $reveal->getFirstMedia('finished')?->uuid }}-{{ $reveal->getFirstMedia('behind')?->uuid }}"
            wire:ignore
            x-data="soltaRevealEditor(@js($config))"
            class="xr-stack"
        >
            {{-- 2. Crop and align --}}
            <x-filament::section :heading="__('admin.reveal.steps.align')" :description="__('admin.reveal.align_help')">
                <div class="xr-layout">
                    <div class="xr-stack">
                        <div
                            class="xr-frame"
                            tabindex="0"
                            role="group"
                            aria-label="{{ __('admin.reveal.align_help') }}"
                            x-on:keydown="nudge($event)"
                        >
                            <img :src="img.finished.src" alt="" :style="photoStyle('finished')">
                            <img :src="img.behind.src" alt="" :style="photoStyle('behind') + `opacity: ${opacity / 100};`">
                        </div>
                        <label class="xr-control">
                            <span>{{ __('admin.reveal.overlay') }}: <span x-text="`${opacity}%`"></span></span>
                            <input type="range" min="0" max="100" step="1" x-model.number="opacity">
                        </label>
                    </div>

                    <div class="xr-stack">
                        <div class="xr-tabs" role="group" aria-label="{{ __('admin.reveal.adjust') }}">
                            <button type="button" x-on:click="target = 'finished'" :aria-pressed="target === 'finished'">{{ __('admin.reveal.adjust_finished') }}</button>
                            <button type="button" x-on:click="target = 'behind'" :aria-pressed="target === 'behind'">{{ __('admin.reveal.adjust_behind') }}</button>
                        </div>

                        @foreach (['x' => ['shift_x', 0.1], 'y' => ['shift_y', 0.1], 'scale' => ['zoom', 0.005], 'rotate' => ['rotate', 0.1]] as $key => [$label, $step])
                            <div class="xr-control" @if ($key === 'rotate') x-show="target === 'behind'" @endif>
                                <label for="xr-{{ $key }}-range">{{ __("admin.reveal.{$label}") }}</label>
                                <div class="xr-control-row">
                                    <input
                                        id="xr-{{ $key }}-range"
                                        type="range"
                                        step="{{ $step }}"
                                        :min="range('{{ $key }}')[0]"
                                        :max="range('{{ $key }}')[1]"
                                        :value="frame.{{ $key }}"
                                        x-on:input="set('{{ $key }}', $event.target.value)"
                                    >
                                    <input
                                        class="xr-number"
                                        type="number"
                                        step="{{ $step }}"
                                        aria-label="{{ __("admin.reveal.{$label}") }}"
                                        :min="range('{{ $key }}')[0]"
                                        :max="range('{{ $key }}')[1]"
                                        :value="frame.{{ $key }}"
                                        x-on:change="set('{{ $key }}', $event.target.value); $event.target.value = frame.{{ $key }}"
                                    >
                                </div>
                            </div>
                        @endforeach

                        <div>
                            <x-filament::button color="gray" size="sm" x-on:click="reset()">{{ __('admin.reveal.reset') }}</x-filament::button>
                        </div>

                        <p class="xr-note" role="alert" x-show="! covered" x-cloak>{{ __('admin.reveal.uncovered') }}</p>

                        <div class="xr-row">
                            <span class="xr-badge xr-ok" x-show="status.alignmentConfirmed && ! framesDirty" x-cloak>{{ __('admin.reveal.alignment_confirmed') }}</span>
                            <span class="xr-badge xr-todo" x-show="! status.alignmentConfirmed || framesDirty" x-cloak>{{ __('admin.reveal.gates.alignment') }}</span>
                        </div>

                        <x-filament::button color="gray" x-on:click="saveFrames()" x-bind:disabled="busy">{{ __('admin.reveal.save_alignment') }}</x-filament::button>

                        <label class="xr-check">
                            <x-filament::input.checkbox x-model="confirmChecked" />
                            <span>{{ __('admin.reveal.confirm_label') }}</span>
                        </label>
                        <x-filament::button x-on:click="saveFrames(true)" x-bind:disabled="busy || ! confirmChecked || ! covered">
                            {{ __('admin.reveal.confirm_alignment') }}
                        </x-filament::button>
                    </div>
                </div>
            </x-filament::section>

            {{-- 3. Pins --}}
            <x-filament::section :heading="__('admin.reveal.steps.pins')" :description="__('admin.reveal.pins_help', ['max' => $config['limits']['pins']])">
                <div class="xr-layout">
                    <div class="xr-stack">
                        <p class="xr-note" role="status" x-show="status.pinsNeedChecking" x-cloak>{{ __('admin.reveal.pins_recheck') }}</p>
                        <div class="xr-frame xr-pins" x-ref="pinFrame" x-on:click="addPin($event)">
                            <img :src="img.behind.src" alt="" :style="photoStyle('behind')">
                            <template x-for="(pin, index) in pins" :key="index">
                                <div>
                                    <span
                                        class="xr-pin-label"
                                        aria-hidden="true"
                                        x-show="pin.text"
                                        x-text="pin.text"
                                        :style="pin.x > 55 ? `right: calc(${100 - pin.x}% + 1.25rem); top: ${pin.y}%` : `left: calc(${pin.x}% + 1.25rem); top: ${pin.y}%`"
                                    ></span>
                                    <button
                                        type="button"
                                        class="xr-pin"
                                        data-pin
                                        :data-selected="selected === index"
                                        :style="`left: ${pin.x}%; top: ${pin.y}%`"
                                        :aria-label="pinName(index)"
                                        x-text="index + 1"
                                        x-on:pointerdown="startDrag(index, $event)"
                                        x-on:pointermove="drag(index, $event)"
                                        x-on:pointerup="endDrag()"
                                        x-on:pointercancel="endDrag()"
                                        x-on:focus="selected = index"
                                        x-on:keydown="pinKey(index, $event)"
                                    ></button>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div class="xr-stack">
                        <p class="xr-help" x-show="pins.length === 0">{{ __('admin.reveal.no_pins') }}</p>
                        <template x-for="(pin, index) in pins" :key="index">
                            <fieldset class="xr-pin-row">
                                <legend class="xr-sr" x-text="pinName(index)"></legend>
                                <span class="xr-pin" style="position: static; transform: none;" aria-hidden="true" x-text="index + 1"></span>
                                <label class="xr-control">
                                    <span>{{ __('admin.reveal.pin_label') }}</span>
                                    <input class="xr-text" type="text" :id="`xr-pin-text-${index}`" :maxlength="limits.pinText" x-model="pin.text" required>
                                </label>
                                <label class="xr-control">
                                    <span>{{ __('admin.reveal.pin_x') }}</span>
                                    <input class="xr-number" type="number" min="0" max="100" step="0.5" :value="pin.x" x-on:change="setPin(index, 'x', $event.target.value)">
                                </label>
                                <label class="xr-control">
                                    <span>{{ __('admin.reveal.pin_y') }}</span>
                                    <input class="xr-number" type="number" min="0" max="100" step="0.5" :value="pin.y" x-on:change="setPin(index, 'y', $event.target.value)">
                                </label>
                                <x-filament::button color="danger" size="sm" outlined x-on:click="removePin(index)">{{ __('admin.reveal.remove_pin') }}</x-filament::button>
                            </fieldset>
                        </template>
                        <div>
                            <x-filament::button x-on:click="savePins()" x-bind:disabled="busy">{{ __('admin.reveal.save_pins') }}</x-filament::button>
                        </div>
                    </div>
                </div>
            </x-filament::section>
        </div>
    @endif

    {{-- 4. Preview: a fresh link per version; opening it records the preview. --}}
    @if ($previewUrl !== null && $config !== null)
        <x-filament::section :heading="__('admin.reveal.steps.preview')" :description="__('admin.reveal.preview_help')">
            <div wire:key="xr-preview-{{ $content }}" wire:ignore x-data="{ src: null, url: @js($previewUrl), device: 'phone' }" class="xr-stack">
                <div class="xr-row">
                    <x-filament::button x-on:click="src = url">{{ __('admin.reveal.show_preview') }}</x-filament::button>
                    <div class="xr-tabs" role="group" aria-label="{{ __('admin.reveal.steps.preview') }}">
                        <button type="button" x-on:click="device = 'phone'" :aria-pressed="device === 'phone'">{{ __('admin.reveal.phone') }}</button>
                        <button type="button" x-on:click="device = 'desktop'" :aria-pressed="device === 'desktop'">{{ __('admin.reveal.desktop') }}</button>
                    </div>
                    <x-filament::link :href="$previewUrl" target="_blank" rel="noopener" x-on:click="setTimeout(() => $wire.$refresh(), 2000)">
                        {{ __('admin.reveal.open_preview') }}
                    </x-filament::link>
                </div>
                <template x-if="src">
                    <div class="xr-preview-scroll">
                        <iframe
                            :src="src"
                            title="{{ __('admin.reveal.steps.preview') }}"
                            :style="device === 'phone' ? 'width: 390px' : 'width: 1280px'"
                            x-on:load="$wire.$refresh()"
                        ></iframe>
                    </div>
                </template>
            </div>
        </x-filament::section>
    @endif

    {{-- 5. Publish --}}
    <x-filament::section :heading="__('admin.reveal.steps.publish')">
        <div class="xr-stack">
            <ul class="xr-gates">
                @foreach (\App\Models\ProjectReveal::GATES as $gate)
                    <li>
                        @if (in_array($gate, $blockers, true))
                            <span class="xr-badge xr-todo">✗ {{ __('admin.reveal.to_do') }}</span>
                        @else
                            <span class="xr-badge xr-ok">✓ {{ __('admin.reveal.done') }}</span>
                        @endif
                        {{ __("admin.reveal.gates.{$gate}") }}
                    </li>
                @endforeach
            </ul>
            <div class="xr-row">
                <x-filament::button wire:click="publish" :disabled="$blockers !== []">{{ __('admin.reveal.publish') }}</x-filament::button>
                @if ($reveal->published_for !== null)
                    <x-filament::button color="gray" wire:click="unpublish">{{ __('admin.reveal.unpublish') }}</x-filament::button>
                @endif
            </div>
        </div>
    </x-filament::section>
</x-filament-panels::page>
