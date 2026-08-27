<div>
    <!-- Select لاختيار أكثر من باص -->
    <div class="mb-2">
        <select wire:model="selectedBusIds" multiple class="border rounded px-2 py-1 w-full">
            @foreach($buses as $bus)
                <option value="{{ $bus->id }}">{{ $bus->busNumber }}</option>
            @endforeach
        </select>
    </div>

    <!-- الرسم البياني -->
    {{ $this->chart }}
</div>