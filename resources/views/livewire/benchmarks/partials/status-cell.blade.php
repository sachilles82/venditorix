@if($result->status === \App\Enums\BenchmarkResultStatus::Failed || $result->status === \App\Enums\BenchmarkResultStatus::Error)
    <flux:badge size="sm" color="red">{{ __('Fehler') }}</flux:badge>
@else
    <flux:skeleton.group animate="shimmer">
        <flux:skeleton.line class="mx-auto w-16" />
    </flux:skeleton.group>
@endif
