@php($issues = $this->getIssues())
<x-filament-widgets::widget>
    <x-filament::section :heading="__('admin.launch.heading')" collapsible :collapsed="count($issues['blockers']) > 8">
        <x-slot name="description">
            {{ count($issues['blockers']) === 0 ? __('admin.launch.ready') : __('admin.launch.blockers', ['count' => count($issues['blockers'])]) }}
        </x-slot>
        <ul class="space-y-1 text-sm">
            @foreach ($issues['blockers'] as $issue)
                <li><span class="font-semibold text-danger-600">{{ $issue->check }}:</span> {{ $issue->message }}</li>
            @endforeach
            @foreach ($issues['warnings'] as $issue)
                <li class="text-gray-500"><span class="font-semibold">{{ $issue->check }} (warning):</span> {{ $issue->message }}</li>
            @endforeach
        </ul>
    </x-filament::section>
</x-filament-widgets::widget>
