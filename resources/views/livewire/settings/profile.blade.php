<section class="w-full">
    @include('partials.settings-heading')

    <flux:heading class="sr-only">{{ __('Profile settings') }}</flux:heading>

    <x-settings.layout :heading="__('Profile')" :subheading="__('Update your name, student number and department')">
        <form wire:submit="updateProfileInformation" class="my-6 w-full space-y-6">
            <flux:input wire:model="name_surname" :label="__('Name and Surname')" type="text" required autofocus autocomplete="name" />

            <flux:input wire:model="student_no" :label="__('Student Number')" type="text" required disabled />

            <flux:select wire:model="department" :label="__('Department')" placeholder="Select your department..." required>
                @foreach (\App\Enums\Department::cases() as $department)
                    <flux:select.option :value="$department->value">{{ $department->value }}</flux:select.option>
                @endforeach
            </flux:select>

            <div class="flex items-center gap-4">
                <flux:button variant="primary" type="submit">{{ __('Save') }}</flux:button>
            </div>
        </form>

        @if ($this->showDeleteUser)
            <livewire:settings.delete-user-form />
        @endif
    </x-settings.layout>
</section>
