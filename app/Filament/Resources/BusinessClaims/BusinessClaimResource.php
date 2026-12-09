<?php

namespace App\Filament\Resources\BusinessClaims;

use App\Filament\Resources\BusinessClaims\Pages\EditBusinessClaim;
use App\Filament\Resources\BusinessClaims\Pages\ListBusinessClaims;
use App\Filament\Resources\BusinessClaims\Schemas\BusinessClaimForm;
use App\Filament\Resources\BusinessClaims\Tables\BusinessClaimsTable;
use App\Models\BusinessClaim;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

/**
 * "Claim / add your business" requests from the public form. A review queue:
 * nothing here edits a live listing unless an admin does it on purpose.
 */
class BusinessClaimResource extends Resource
{
    protected static ?string $model = BusinessClaim::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxArrowDown;

    protected static string|UnitEnum|null $navigationGroup = 'Businesses';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Listing Requests';

    protected static ?string $modelLabel = 'Listing Request';

    protected static ?string $recordTitleAttribute = 'business_name';

    public static function getNavigationBadge(): ?string
    {
        $count = BusinessClaim::unread()->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function form(Schema $schema): Schema
    {
        return BusinessClaimForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return BusinessClaimsTable::configure($table);
    }

    public static function canCreate(): bool
    {
        return false; // requests only come from the public form
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBusinessClaims::route('/'),
            'edit' => EditBusinessClaim::route('/{record}/edit'),
        ];
    }
}
