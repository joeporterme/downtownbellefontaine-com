<?php

namespace App\Filament\Resources\BusinessClaims\Schemas;

use App\Models\BusinessClaim;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;

class BusinessClaimForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Section::make(fn ($record) => $record?->isClaim() ? 'Listing claim' : 'New business request')
                    ->description(fn ($record) => $record?->isClaim()
                        ? 'Nothing on the listing has changed. Use "Open listing" to make any updates you agree with.'
                        : 'Use "Create listing" to start a hidden (Pending) listing from this request, then review and approve it.')
                    ->columnSpan(2)
                    ->columns(2)
                    ->schema([
                        TextEntry::make('business.name')
                            ->label('Claimed listing')
                            ->visible(fn ($record) => $record?->isClaim())
                            ->placeholder('Listing was removed'),
                        TextEntry::make('contact_name')
                            ->label('From')
                            ->formatStateUsing(fn ($state, $record) => $state . ' (' . (BusinessClaim::ROLES[$record->contact_role] ?? 'Contact') . ')'),
                        TextEntry::make('contact_email')->label('Their email')->copyable(),
                        TextEntry::make('contact_phone')->label('Their phone')->placeholder('—'),
                        TextEntry::make('created_at')->label('Received')->dateTime('M j, Y g:i A'),
                    ]),

                Section::make('Review')
                    ->columnSpan(1)
                    ->schema([
                        Select::make('status')
                            ->options(BusinessClaim::STATUSES)
                            ->required(),
                        Textarea::make('internal_notes')
                            ->label('Internal notes')
                            ->rows(4)
                            ->helperText('Only admins see this.'),
                        TextEntry::make('reviewer.name')
                            ->label('Last reviewed by')
                            ->placeholder('—')
                            ->visible(fn ($record) => $record?->reviewed_by),
                    ]),

                Section::make('What they want changed')
                    ->visible(fn ($record) => $record?->isClaim() && $record->business)
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('changes_table')
                            ->hiddenLabel()
                            ->state(fn ($record) => new HtmlString(view('filament.business-claim-changes', ['changes' => $record->changes()])->render())),
                    ]),

                Section::make('Submitted details')
                    ->columnSpanFull()
                    ->columns(2)
                    ->collapsed(fn ($record) => $record?->isClaim())
                    ->schema([
                        TextEntry::make('business_name')->label('Business name'),
                        TextEntry::make('categories')
                            ->label('Categories')
                            ->state(fn ($record) => $record->categoryNames()->implode(', '))
                            ->placeholder('—'),
                        TextEntry::make('address')
                            ->label('Address')
                            ->state(fn ($record) => $record->fullAddress())
                            ->placeholder('—'),
                        TextEntry::make('phone')->label('Business phone')->placeholder('—'),
                        TextEntry::make('email')->label('Business email')->placeholder('—')->copyable(),
                        TextEntry::make('website')->placeholder('—')->url(fn ($state) => $state, true),
                        TextEntry::make('facebook_url')->label('Facebook')->placeholder('—')->url(fn ($state) => $state, true),
                        TextEntry::make('instagram_url')->label('Instagram')->placeholder('—')->url(fn ($state) => $state, true),
                        TextEntry::make('tiktok_url')->label('TikTok')->placeholder('—')->url(fn ($state) => $state, true),
                        TextEntry::make('x_url')->label('X')->placeholder('—')->url(fn ($state) => $state, true),
                        TextEntry::make('description')->placeholder('—')->columnSpanFull()->extraAttributes(['style' => 'white-space: pre-line']),
                        TextEntry::make('hours')->placeholder('—')->extraAttributes(['style' => 'white-space: pre-line']),
                        TextEntry::make('notes')->label('Their note')->placeholder('—')->extraAttributes(['style' => 'white-space: pre-line']),
                    ]),

                Section::make('Logo and photo')
                    ->visible(fn ($record) => $record?->logo || $record?->featured_image)
                    ->description('Kept privately until you use them. "Create listing" copies them onto the new listing.')
                    ->columnSpanFull()
                    ->columns(2)
                    ->schema([
                        ImageEntry::make('logo')->disk('local')->visibility('private')->imageHeight(140)->placeholder('None'),
                        ImageEntry::make('featured_image')->label('Featured photo')->disk('local')->visibility('private')->imageHeight(200)->placeholder('None'),
                    ]),

                Section::make('Spam check')
                    ->columnSpanFull()
                    ->columns(2)
                    ->collapsed(fn ($record) => ! $record?->is_spam)
                    ->schema([
                        TextEntry::make('spam_score')
                            ->label('Result')
                            ->badge()
                            ->formatStateUsing(fn ($state, $record) => $record->is_spam ? "Spam ({$state})" : ($state > 0 ? "Suspicious ({$state})" : 'Clean'))
                            ->color(fn ($record) => $record->is_spam ? 'danger' : ($record->spam_score > 0 ? 'warning' : 'success')),
                        TextEntry::make('spam_reasons')
                            ->label('Reasons')
                            ->state(fn ($record) => $record->spam_reasons ? implode('; ', $record->spam_reasons) : null)
                            ->placeholder('None'),
                        TextEntry::make('ip_address')->label('IP address')->placeholder('—'),
                        TextEntry::make('user_agent')->label('Browser')->placeholder('—'),
                    ]),
            ]);
    }
}
