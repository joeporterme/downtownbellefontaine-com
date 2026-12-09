<?php

namespace App\Filament\Pages;

use App\Models\SiteSetting;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use UnitEnum;

class SiteSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';
    protected static ?string $navigationLabel = 'Site Settings';
    protected static string|UnitEnum|null $navigationGroup = 'Settings';
    protected static ?int $navigationSort = 1;
    protected string $view = 'filament.pages.site-settings';

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill(SiteSetting::current()->attributesToArray());
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Site Identity')
                    ->columns(2)
                    ->schema([
                        TextInput::make('site_name')->required()->maxLength(255),
                        TextInput::make('tagline')->maxLength(255),
                        Textarea::make('default_meta_description')
                            ->label('Default meta description')
                            ->rows(2)->maxLength(255)->columnSpanFull()
                            ->helperText('Fallback description for pages without their own.'),
                        FileUpload::make('default_og_image')
                            ->label('Default social share image')
                            ->image()->disk('public')->directory('site')->maxSize(5120)
                            ->columnSpanFull()
                            ->helperText('Used when a page has no OG image. Recommended 1200x630px.'),
                    ]),
                Section::make('Contact')
                    ->columns(2)
                    ->schema([
                        TextInput::make('contact_email')->email()->maxLength(255),
                        TextInput::make('contact_phone')->tel()->maxLength(50),
                        TextInput::make('address')->maxLength(255),
                        TextInput::make('city')->maxLength(120),
                        TextInput::make('state')->maxLength(20),
                        TextInput::make('zip')->maxLength(20),
                    ]),
                Section::make('Contact Form')
                    ->description('Who gets an email when someone sends a message through the Contact page.')
                    ->schema([
                        TagsInput::make('contact_form_recipients')
                            ->label('Send contact form messages to')
                            ->placeholder('Type an email and press Enter')
                            ->splitKeys(['Tab', ',', ' '])
                            ->nestedRecursiveRules(['email'])
                            ->helperText(fn () => 'Add as many addresses as you like. Every message is also saved under Contact Messages. '
                                .(config('services.contact.recipient')
                                    ? 'If this is left empty, messages go to '.config('services.contact.recipient').'.'
                                    : 'If this is left empty, no email is sent.')),
                    ]),
                Section::make('Event Submissions')
                    ->description('Who gets an email when a business owner submits an event, or changes an approved one, so it can be reviewed.')
                    ->schema([
                        TagsInput::make('event_submission_recipients')
                            ->label('Send event submissions to')
                            ->placeholder('Type an email and press Enter')
                            ->splitKeys(['Tab', ',', ' '])
                            ->nestedRecursiveRules(['email'])
                            ->helperText('Add as many addresses as you like. Every submission also waits under Events with a Pending status. If this is left empty, the Contact Form addresses above are used.'),
                    ]),
                Section::make('Claim Your Business')
                    ->description('Who gets an email when someone claims an existing listing or asks to add their business.')
                    ->schema([
                        TagsInput::make('business_claim_recipients')
                            ->label('Send business requests to')
                            ->placeholder('Type an email and press Enter')
                            ->splitKeys(['Tab', ',', ' '])
                            ->nestedRecursiveRules(['email'])
                            ->helperText('Add as many addresses as you like. Every request is also saved under Businesses › Listing Requests. If this is left empty, the Contact Form addresses above are used.'),
                    ]),
                Section::make('Social Media')
                    ->columns(2)
                    ->schema([
                        TextInput::make('facebook_url')->label('Facebook URL')->url()->maxLength(255),
                        TextInput::make('instagram_url')->label('Instagram URL')->url()->maxLength(255),
                        TextInput::make('x_url')->label('X (Twitter) URL')->url()->maxLength(255),
                        TextInput::make('tiktok_url')->label('TikTok URL')->url()->maxLength(255),
                        TextInput::make('youtube_url')->label('YouTube URL')->url()->maxLength(255),
                    ]),
                Section::make('Analytics')
                    ->schema([
                        TextInput::make('gtm_container_id')
                            ->label('Google Tag Manager Container ID')
                            ->placeholder('GTM-XXXXXXX')
                            ->helperText('Loads the GTM container site-wide (manage GA4 and other tags inside Tag Manager). Leave the GA4 field below blank when using GTM to avoid double-counting.')
                            ->maxLength(50),
                        TextInput::make('google_analytics_id')
                            ->label('Google Analytics 4 ID (direct gtag)')
                            ->placeholder('G-XXXXXXXXXX')
                            ->helperText('Optional. Use only for a direct GA4 tag when NOT using GTM above.')
                            ->maxLength(50),
                    ]),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        SiteSetting::current()->update($this->form->getState());

        Notification::make()->title('Settings saved')->success()->send();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('save')
                ->label('Save changes')
                ->icon('heroicon-o-check')
                ->action('save'),
        ];
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }
}
