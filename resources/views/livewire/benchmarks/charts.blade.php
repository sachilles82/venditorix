<div>
    @if(empty($this->chartData))
        <p>Noch keine Ergebnisse</p>
    @endif

    @foreach($this->availableRuns as $run)
        <span>{{ $run->scenario->name }}</span>
    @endforeach
</div>
