<?php

namespace App\Filament\Resources\BusinessClaims\Tables;

use App\Models\BusinessClaim;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class BusinessClaimsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')
                    ->label('Received')
                    ->dateTime('M j, g:i A')
                    ->sortable(),
                TextColumn::make('type')
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state === 'claim' ? 'Claim' : 'New business')
                    ->color(fn ($state) => $state === 'claim' ? 'info' : 'success'),
                TextColumn::make('business_name')
                    ->label('Business')
                    ->searchable()
                    ->weight(fn ($record) => $record->status === 'new' ? 'bold' : 'normal')
                    ->description(fn ($record) => $record->isClaim() && $record->business && $record->business->name !== $record->business_name
                        ? 'Listing: ' . $record->business->name
                        : null),
                TextColumn::make('contact_name')
                    ->label('From')
                    ->searchable()
                    ->description(fn ($record) => $record->contact_email),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn ($state) => BusinessClaim::STATUSES[$state] ?? $state)
                    ->color(fn ($state) => match ($state) {
                        'new' => 'warning',
                        'in_review' => 'primary',
                        'completed' => 'success',
                        default => 'gray',
                    }),
                TextColumn::make('spam_score')
                    ->label('Spam')
                    ->badge()
                    ->formatStateUsing(fn ($state, $record) => $record->is_spam ? "Spam ({$state})" : ($state > 0 ? "Suspicious ({$state})" : 'Clean'))
                    ->color(fn ($record) => $record->is_spam ? 'danger' : ($record->spam_score > 0 ? 'warning' : 'success'))
                    ->tooltip(fn ($record) => $record->spam_reasons ? implode("\n", $record->spam_reasons) : null)
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(BusinessClaim::STATUSES),
                SelectFilter::make('type')->options(BusinessClaim::TYPES),
                TernaryFilter::make('is_spam')
                    ->label('Spam')
                    ->placeholder('Hide spam')
                    ->trueLabel('Spam only')
                    ->falseLabel('Not spam')
                    ->default(false),
            ])
            ->recordActions([
                EditAction::make()->label('Review'),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
