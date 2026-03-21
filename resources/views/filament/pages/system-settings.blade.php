<x-filament-panels::page>
    <form wire:submit="save" class="space-y-6" dusk="system-settings-form">
        {{ $this->form }}

        <div class="flex justify-end">
            <x-filament::button type="submit" color="warning" dusk="system-settings-save" wire:loading.attr="disabled" wire:target="save">
                <span wire:loading.remove wire:target="save">{{ __('backoffice.system_settings.actions.save') }}</span>
                <span wire:loading.inline-flex wire:target="save" class="items-center gap-2">
                    <span>{{ __('backoffice.system_settings.actions.saving') }}</span>
                </span>
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
