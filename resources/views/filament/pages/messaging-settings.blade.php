<x-filament-panels::page>
    <form wire:submit="save" class="space-y-6" dusk="messaging-settings-form">
        {{ $this->form }}

        <div class="flex justify-end">
            <x-filament::button type="submit" color="warning" dusk="messaging-settings-save" wire:loading.attr="disabled" wire:target="save">
                <span wire:loading.remove wire:target="save">שמור הגדרות</span>
                <span wire:loading.inline-flex wire:target="save" class="items-center gap-2">
                    <span>שומר...</span>
                </span>
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
