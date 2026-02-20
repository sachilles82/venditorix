@if($result->status === \App\Enums\BenchmarkResultStatus::Running)
    <flux:icon.arrow-path class="mx-auto size-4 animate-spin text-amber-500" />
@elseif($result->status === \App\Enums\BenchmarkResultStatus::Failed || $result->status === \App\Enums\BenchmarkResultStatus::Error)
    <flux:badge size="sm" color="red">{{ __('Fehler') }}</flux:badge>
@else
    <span class="text-zinc-400 dark:text-zinc-500">&mdash;</span>
@endif
