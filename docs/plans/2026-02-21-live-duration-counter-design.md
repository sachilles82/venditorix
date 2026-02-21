# Live Duration Counter Design

## Problem

The benchmark show page displays a skeleton for the duration cell while results are pending. The running counter starts from 0 on each page load instead of reflecting the actual elapsed time since the API call was sent.

## Goal

Show a live counter for all benchmark results that accurately measures the exact API call duration (request sent to model response received). No skeletons in the duration row.

## Changes

### 1. Database: `started_at` Column

Add `started_at` (timestamp, nullable) to `benchmark_results`. Set it in the job right before the API call fires — not when status changes to Running, but at the exact moment the call goes out.

### 2. Job: `RunBenchmarkModel`

Set `started_at` immediately before `$agent->prompt()`:

```php
$this->result->update(['started_at' => now()]);
$start = microtime(true);
$response = $agent->prompt(...);
```

This ensures `started_at` marks the precise API call start, and `duration_ms` measures the same span server-side.

### 3. Model: `BenchmarkResult`

Add `started_at` to `$fillable` and cast it as `datetime`.

### 4. Blade Template: Duration Row

Replace the current three-state rendering (Completed / Running / status-cell) with four states:

| Status | Display |
|--------|---------|
| Pending (no `started_at`) | Static `0,0s` in gray — waiting for job to start |
| Running (has `started_at`) | Live Alpine counter calculating real elapsed from `started_at` |
| Completed | Final `duration_ms` value (unchanged) |
| Error/Failed | Dash `—` |

The Running counter initializes its offset from the server-provided `started_at` timestamp:

```js
x-data="{ start: <epoch_ms_from_started_at>, elapsed: 0 }"
x-init="elapsed = (Date.now() - start) / 1000; setInterval(() => elapsed = (Date.now() - start) / 1000, 100)"
```

No skeletons anywhere in the duration row.

### 5. Factory Update

Add `started_at` to `BenchmarkResultFactory` for test support.
