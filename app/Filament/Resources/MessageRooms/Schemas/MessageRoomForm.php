<?php

namespace App\Filament\Resources\MessageRooms\Schemas;

use App\Enums\MessageAudienceType;
use App\Enums\MessageKind;
use App\Enums\MessagePollType;
use App\Enums\PersonaType;
use App\Enums\SubscriptionStatus;
use App\Enums\UserStatus;
use App\Models\Region;
use App\Models\User;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Schemas\Components\Wizard;
use Filament\Schemas\Components\Wizard\Step;
use Filament\Schemas\Schema;

class MessageRoomForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Wizard::make([
                    Step::make('תוכן')
                        ->schema([
                            Select::make('audience_type')
                                ->label('סוג שליחה')
                                ->options([
                                    MessageAudienceType::Direct->value => 'הודעה ישירה',
                                    MessageAudienceType::Bulk->value => 'שליחה לקבוצה נבחרת',
                                    MessageAudienceType::Segment->value => 'שליחה לסגמנט',
                                    MessageAudienceType::System->value => 'הודעת מערכת',
                                ])
                                ->default(MessageAudienceType::Direct->value)
                                ->required()
                                ->live(),
                            Select::make('message_kind')
                                ->label('סוג הודעה')
                                ->options([
                                    MessageKind::Plain->value => 'טקסט',
                                    MessageKind::System->value => 'מערכתית',
                                    MessageKind::Poll->value => 'סקר',
                                ])
                                ->default(MessageKind::Plain->value)
                                ->required()
                                ->live(),
                            TextInput::make('subject')
                                ->label('כותרת')
                                ->required(fn (Get $get): bool => in_array($get('audience_type'), [MessageAudienceType::Segment->value, MessageAudienceType::System->value], true))
                                ->maxLength(255),
                            Textarea::make('body')
                                ->label('תוכן ההודעה')
                                ->required()
                                ->rows(8)
                                ->maxLength(10000),
                            Section::make('מטא-דאטה להצגה')
                                ->schema([
                                    TextInput::make('icon')
                                        ->label('אייקון')
                                        ->maxLength(64),
                                    TextInput::make('action_label')
                                        ->label('טקסט כפתור')
                                        ->maxLength(120),
                                    TextInput::make('action_url')
                                        ->label('קישור כפתור')
                                        ->url()
                                        ->maxLength(500),
                                ]),
                            Section::make('הגדרות סקר')
                                ->visible(fn (Get $get): bool => $get('message_kind') === MessageKind::Poll->value)
                                ->schema([
                                    TextInput::make('poll.question')
                                        ->label('שאלת הסקר')
                                        ->required(fn (Get $get): bool => $get('message_kind') === MessageKind::Poll->value)
                                        ->maxLength(255),
                                    Select::make('poll.type')
                                        ->label('סוג סקר')
                                        ->options([
                                            MessagePollType::SingleChoice->value => 'בחירה אחת',
                                            MessagePollType::MultipleChoice->value => 'בחירה מרובה',
                                        ])
                                        ->default(MessagePollType::SingleChoice->value),
                                    DatePicker::make('poll.closes_at')
                                        ->label('סגירת הסקר')
                                        ->native(false),
                                    Repeater::make('poll.options')
                                        ->label('אפשרויות')
                                        ->defaultItems(2)
                                        ->minItems(2)
                                        ->schema([
                                            TextInput::make('label')
                                                ->label('אפשרות')
                                                ->required()
                                                ->maxLength(120),
                                        ]),
                                ]),
                        ]),
                    Step::make('קהל יעד')
                        ->schema([
                            Select::make('user_ids')
                                ->label('בחירת משתמשים')
                                ->multiple()
                                ->searchable()
                                ->preload()
                                ->options(fn (): array => User::query()
                                    ->orderBy('name')
                                    ->limit(200)
                                    ->get()
                                    ->mapWithKeys(fn (User $user): array => [
                                        (string) $user->getKey() => trim(($user->name ?: 'ללא שם').' · '.($user->email ?: (string) $user->getKey())),
                                    ])
                                    ->all())
                                ->visible(fn (Get $get): bool => in_array($get('audience_type'), [MessageAudienceType::Direct->value, MessageAudienceType::Bulk->value], true)),
                            Select::make('persona_type')
                                ->label('פרסונה')
                                ->options([
                                    PersonaType::Business->value => 'עסקי',
                                    PersonaType::Delivery->value => 'שליח',
                                ])
                                ->visible(fn (Get $get): bool => in_array($get('audience_type'), [MessageAudienceType::Segment->value, MessageAudienceType::System->value], true)),
                            Select::make('status')
                                ->label('סטטוס משתמש')
                                ->options(collect(UserStatus::cases())->mapWithKeys(fn (UserStatus $status): array => [
                                    $status->value => __('backoffice.statuses.'.$status->value),
                                ])->all())
                                ->visible(fn (Get $get): bool => in_array($get('audience_type'), [MessageAudienceType::Segment->value, MessageAudienceType::System->value], true)),
                            TextInput::make('latest_subscription_plan')
                                ->label('תוכנית מנוי אחרונה')
                                ->visible(fn (Get $get): bool => in_array($get('audience_type'), [MessageAudienceType::Segment->value, MessageAudienceType::System->value], true)),
                            Select::make('latest_subscription_status')
                                ->label('סטטוס מנוי אחרון')
                                ->options(collect(SubscriptionStatus::cases())->mapWithKeys(fn (SubscriptionStatus $status): array => [
                                    $status->value => $status->value,
                                ])->all())
                                ->visible(fn (Get $get): bool => in_array($get('audience_type'), [MessageAudienceType::Segment->value, MessageAudienceType::System->value], true)),
                            DatePicker::make('created_from')
                                ->label('נוצר מתאריך')
                                ->native(false)
                                ->visible(fn (Get $get): bool => in_array($get('audience_type'), [MessageAudienceType::Segment->value, MessageAudienceType::System->value], true)),
                            DatePicker::make('created_to')
                                ->label('נוצר עד תאריך')
                                ->native(false)
                                ->visible(fn (Get $get): bool => in_array($get('audience_type'), [MessageAudienceType::Segment->value, MessageAudienceType::System->value], true)),
                            Select::make('region_id')
                                ->label('אזור')
                                ->searchable()
                                ->options(fn (): array => Region::query()->orderBy('name_he')->pluck('name_he', 'id')->all())
                                ->visible(fn (Get $get): bool => in_array($get('audience_type'), [MessageAudienceType::Segment->value, MessageAudienceType::System->value], true)),
                            Repeater::make('advanced_filters')
                                ->label('מסננים מתקדמים')
                                ->defaultItems(0)
                                ->visible(fn (Get $get): bool => in_array($get('audience_type'), [MessageAudienceType::Segment->value, MessageAudienceType::System->value], true))
                                ->schema([
                                    Select::make('scope')
                                        ->label('תחום')
                                        ->options([
                                            'users' => 'משתמשים',
                                            'latest_subscription' => 'מנוי אחרון',
                                            'business' => 'פרופיל עסקי',
                                            'delivery' => 'פרופיל שליח',
                                        ])
                                        ->required(),
                                    TextInput::make('field')
                                        ->label('שדה')
                                        ->required()
                                        ->maxLength(64),
                                    Select::make('operator')
                                        ->label('אופרטור')
                                        ->options([
                                            'eq' => '=',
                                            'neq' => '!=',
                                            'in' => 'בתוך רשימה',
                                            'not_in' => 'לא ברשימה',
                                            'gte' => '>=',
                                            'lte' => '<=',
                                            'between' => 'בין',
                                        ])
                                        ->default('eq')
                                        ->required(),
                                    TextInput::make('value')
                                        ->label('ערך')
                                        ->required(),
                                ]),
                        ]),
                    Step::make('סקירה ושליחה')
                        ->schema([
                            View::make('filament.resources.message-rooms.campaign-review'),
                            TextInput::make('system_password')
                                ->label('סיסמת מערכת')
                                ->password()
                                ->revealable()
                                ->visible(fn (Get $get): bool => in_array($get('audience_type'), [MessageAudienceType::Segment->value, MessageAudienceType::System->value], true)),
                        ]),
                ])
                    ->columnSpanFull(),
            ]);
    }
}
