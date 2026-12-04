<?php

namespace App\Filament\Desk\Resources\PayoutAccounts\RelationManagers;

use App\Enums\PayoutStatus;
use App\Models\OrganisationPayoutAccount;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Read-only audit trail of status transitions on the payout account.
 * Rows are written by {@see OrganisationPayoutAccount::recordChange()}
 * from the SubaccountEnroller service, never from this UI.
 */
class ChangeHistoryRelationManager extends RelationManager
{
    protected static string $relationship = 'changes';

    protected static ?string $title = 'History';

    public function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')
                    ->label('When')
                    ->dateTime('j M Y H:i'),
                TextColumn::make('old_status')
                    ->label('From')
                    ->badge()
                    ->formatStateUsing(fn ($state): string => $state instanceof PayoutStatus
                        ? $state->getLabel()
                        : (PayoutStatus::tryFrom((string) $state)?->getLabel() ?? '—')),
                TextColumn::make('new_status')
                    ->label('To')
                    ->badge()
                    ->formatStateUsing(fn ($state): string => $state instanceof PayoutStatus
                        ? $state->getLabel()
                        : (PayoutStatus::tryFrom((string) $state)?->getLabel() ?? '—')),
                TextColumn::make('user.name')
                    ->label('By')
                    ->placeholder('—'),
                TextColumn::make('new_last_four')
                    ->label('Account')
                    ->formatStateUsing(fn (?string $state): string => $state ? '••••'.$state : '—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('new_bank_name')
                    ->label('Bank')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
            ]);
    }
}
