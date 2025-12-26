<?php

namespace App\Filament\Widgets;

use App\Models\Document;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class LatestPendingDocuments extends BaseWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Dokumen Pending Terbaru';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                // Query ini memanfaatkan composite index idx_documents_status_created
                Document::query()
                    ->where('status', 'pending')
                    ->orderBy('created_at', 'desc')
                    ->limit(10)
            )
            ->columns([
                Tables\Columns\TextColumn::make('villager.name')
                    ->label('Pemohon')
                    ->searchable(),
                Tables\Columns\TextColumn::make('documentType.name')
                    ->label('Jenis Surat')
                    ->badge(),
                Tables\Columns\TextColumn::make('purpose')
                    ->label('Keperluan')
                    ->limit(30),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Diajukan')
                    ->since()
                    ->sortable(),
            ])
            ->actions([
                Tables\Actions\Action::make('process')
                    ->label('Proses')
                    ->icon('heroicon-o-arrow-path')
                    ->color('info')
                    ->url(fn (Document $record): string => route('filament.admin.resources.documents.edit', $record)),
            ])
            ->paginated(false);
    }
}
