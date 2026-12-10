<div>
    @if($visible)
        <div id="eventhub-toast" class="toast-feedback toast-{{ $type }}" role="status" aria-live="polite" wire:click="dismiss">
            {{ $message }}
        </div>
    @endif
</div>
