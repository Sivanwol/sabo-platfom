<?php

namespace App\Filament\Resources\FeatureToggleResource\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\View;
use Filament\Schemas\Components\Wizard;
use Filament\Schemas\Components\Wizard\Step;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;
use Livewire\Component;

class FeatureToggleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Wizard::make([
                Step::make('פרטי הפיצ׳ר')
                    ->key('feature-toggle-details')
                    ->beforeValidation(fn (Component $livewire) => $livewire->validateFeatureToggleDetailsStep())
                    ->schema([
                        TextInput::make('key')
                            ->label('מפתח')
                            ->placeholder('CHECKOUT_V2')
                            ->helperText('אותיות באנגלית בלבד, בפורמט uppercase, יחד עם מספרים, קו תחתון או סלאש. לא ניתן להזין טקסט בעברית.')
                            ->required()
                            ->live(onBlur: true)
                            ->unique(ignoreRecord: true)
                            ->rule('regex:/^[A-Z][A-Z0-9_\\/]*$/')
                            ->validationMessages([
                                'regex' => 'המפתח חייב להתחיל באות אנגלית גדולה ולהכיל רק אותיות באנגלית, מספרים, קו תחתון או סלאש.',
                            ])
                            ->afterStateUpdated(function (TextInput $component, Component $livewire, Set $set, ?string $state): void {
                                $normalizedState = filled($state) ? Str::upper(trim($state)) : $state;

                                if ($normalizedState !== $state) {
                                    $set('key', $normalizedState);
                                }

                                $livewire->validateOnly($component->getStatePath());
                            })
                            ->maxLength(120)
                            ->extraInputAttributes([
                                'dir' => 'ltr',
                                'style' => 'text-transform: uppercase;',
                                'autocomplete' => 'off',
                                'pattern' => '[A-Z][A-Z0-9_\\/]*',
                            ]),
                        Toggle::make('enabled')
                            ->label('פעיל')
                            ->default(true),
                        Textarea::make('description')
                            ->label('תיאור')
                            ->rows(4)
                            ->maxLength(1000)
                            ->helperText('טקסט פנימי לצוות. אפשר להשתמש בו כדי להסביר מה הפיצ׳ר עושה או איך הוא אמור לעבוד בקוד.'),
                        Section::make('עבודה דרך קוד')
                            ->schema([
                                View::make('filament.resources.feature-toggles.key-guidance'),
                            ]),
                        View::make('filament.resources.feature-toggles.validation-modal'),
                    ]),
                Step::make('קהל יעד')
                    ->key('feature-toggle-audience')
                    ->beforeValidation(fn (Component $livewire) => $livewire->validateFeatureToggleAudienceStep())
                    ->schema([
                        Hidden::make('selected_user_ids')
                            ->default([])
                            ->dehydrated(),
                        Hidden::make('existing_csv_emails')
                            ->default([])
                            ->dehydrated(),
                        Hidden::make('workflow_graph')
                            ->default([
                                'selected_group_id' => null,
                                'selected_node_id' => null,
                                'viewport' => [
                                    'x' => 0,
                                    'y' => 0,
                                    'zoom' => 1,
                                ],
                                'group_positions' => [],
                            ])
                            ->dehydrated(),
                        Tabs::make('Feature Toggle Audience')
                            ->contained(false)
                            ->tabs([
                                Tab::make('קבוצות בסיס')
                                    ->key('feature-toggle-base-groups')
                                    ->schema([
                                        View::make('filament.resources.feature-toggles.base-audience-picker'),
                                    ]),
                                Tab::make('יוזרים אינדיבידואליים')
                                    ->key('feature-toggle-explicit-users')
                                    ->schema([
                                        View::make('filament.resources.feature-toggles.explicit-users-picker'),
                                        FileUpload::make('csv_file')
                                            ->label('ייבוא משתמשים מ־CSV')
                                            ->acceptedFileTypes([
                                                'text/csv',
                                                'text/plain',
                                                'application/csv',
                                                'application/vnd.ms-excel',
                                            ])
                                            ->storeFiles(false)
                                            ->helperText('הקובץ מצטרף לאותו טאב של היוזרים, כדי שתוכל לראות ולשחק עם שתי הרשימות יחד.'),
                                    ]),
                                Tab::make('Workflow')
                                    ->key('feature-toggle-workflow')
                                    ->schema([
                                        View::make('filament.resources.feature-toggles.workflow-editor'),
                                    ]),
                            ]),
                        View::make('filament.resources.feature-toggles.validation-modal'),
                    ]),
                Step::make('סקירה')
                    ->key('feature-toggle-review')
                    ->schema([
                        View::make('filament.resources.feature-toggles.audience-preview'),
                    ]),
            ])
                ->extraAlpineAttributes([
                    'x-effect' => '$wire.syncFeatureToggleWizardStep(step)',
                ])
                ->columnSpanFull(),
        ]);
    }
}
