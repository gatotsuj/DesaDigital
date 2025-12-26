<?php

namespace App\Filament\Resources;

use App\Filament\Resources\VillagerResource\Pages;
use App\Models\Villager;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class VillagerResource extends Resource
{
    protected static ?string $model = Villager::class;

    protected static ?string $navigationIcon = 'heroicon-o-users';

    protected static ?string $navigationLabel = 'Data Warga';

    protected static ?string $modelLabel = 'Warga';

    protected static ?string $pluralModelLabel = 'Data Warga';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Data Pribadi')
                    ->description('Informasi identitas warga')
                    ->schema([
                        Forms\Components\Select::make('family_id')
                            ->label('Keluarga (KK)')
                            ->relationship('family', 'family_card_number')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->createOptionForm([
                                Forms\Components\TextInput::make('family_card_number')
                                    ->label('Nomor KK')
                                    ->required()
                                    ->maxLength(16),
                                Forms\Components\TextInput::make('head_of_family')
                                    ->label('Kepala Keluarga')
                                    ->required(),
                                Forms\Components\Textarea::make('address')
                                    ->label('Alamat')
                                    ->required(),
                                Forms\Components\TextInput::make('rt')
                                    ->label('RT')
                                    ->required()
                                    ->maxLength(3),
                                Forms\Components\TextInput::make('rw')
                                    ->label('RW')
                                    ->required()
                                    ->maxLength(3),
                            ]),
                        Forms\Components\TextInput::make('nik')
                            ->label('NIK')
                            ->required()
                            ->maxLength(16)
                            ->unique(ignoreRecord: true),
                        Forms\Components\TextInput::make('name')
                            ->label('Nama Lengkap')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('birth_place')
                            ->label('Tempat Lahir')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\DatePicker::make('birth_date')
                            ->label('Tanggal Lahir')
                            ->required()
                            ->maxDate(now()),
                    ])->columns(2),

                Forms\Components\Section::make('Informasi Tambahan')
                    ->schema([
                        Forms\Components\Select::make('gender')
                            ->label('Jenis Kelamin')
                            ->options([
                                'male' => 'Laki-laki',
                                'female' => 'Perempuan',
                            ])
                            ->required(),
                        Forms\Components\Select::make('religion')
                            ->label('Agama')
                            ->options([
                                'Islam' => 'Islam',
                                'Kristen' => 'Kristen',
                                'Katolik' => 'Katolik',
                                'Hindu' => 'Hindu',
                                'Buddha' => 'Buddha',
                                'Konghucu' => 'Konghucu',
                            ])
                            ->required(),
                        Forms\Components\Select::make('education')
                            ->label('Pendidikan')
                            ->options([
                                'Tidak/Belum Sekolah' => 'Tidak/Belum Sekolah',
                                'SD/Sederajat' => 'SD/Sederajat',
                                'SMP/Sederajat' => 'SMP/Sederajat',
                                'SMA/Sederajat' => 'SMA/Sederajat',
                                'D1' => 'D1',
                                'D2' => 'D2',
                                'D3' => 'D3',
                                'D4/S1' => 'D4/S1',
                                'S2' => 'S2',
                                'S3' => 'S3',
                            ])
                            ->required(),
                        Forms\Components\TextInput::make('occupation')
                            ->label('Pekerjaan')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\Select::make('marital_status')
                            ->label('Status Perkawinan')
                            ->options([
                                'Belum Kawin' => 'Belum Kawin',
                                'Kawin' => 'Kawin',
                                'Cerai Hidup' => 'Cerai Hidup',
                                'Cerai Mati' => 'Cerai Mati',
                            ])
                            ->required(),
                        Forms\Components\Select::make('blood_type')
                            ->label('Golongan Darah')
                            ->options([
                                'A' => 'A',
                                'B' => 'B',
                                'AB' => 'AB',
                                'O' => 'O',
                            ]),
                        Forms\Components\Toggle::make('is_head_of_family')
                            ->label('Kepala Keluarga')
                            ->default(false),
                        Forms\Components\TextInput::make('phone')
                            ->label('No. Telepon')
                            ->tel()
                            ->maxLength(15),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('nik')
                    ->label('NIK')
                    ->searchable()  // Memanfaatkan unique index pada NIK
                    ->sortable()
                    ->copyable()
                    ->copyMessage('NIK berhasil disalin'),
                Tables\Columns\TextColumn::make('name')
                    ->label('Nama')
                    ->searchable()  // Memanfaatkan index idx_villagers_name
                    ->sortable()
                    ->weight('bold'),
                Tables\Columns\TextColumn::make('family.family_card_number')
                    ->label('No. KK')
                    ->searchable()  // Memanfaatkan unique index pada family_card_number
                    ->sortable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('gender')
                    ->label('L/P')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => $state === 'male' ? 'L' : 'P')
                    ->color(fn (string $state): string => $state === 'male' ? 'info' : 'danger'),
                Tables\Columns\TextColumn::make('birth_place')
                    ->label('Tempat Lahir')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('birth_date')
                    ->label('Tanggal Lahir')
                    ->date('d M Y')
                    ->sortable(),  // Memanfaatkan index idx_villagers_birth_date
                Tables\Columns\TextColumn::make('age')
                    ->label('Umur')
                    ->suffix(' tahun')
                    ->sortable(query: function (Builder $query, string $direction): Builder {
                        return $query->orderBy('birth_date', $direction === 'asc' ? 'desc' : 'asc');
                    }),
                Tables\Columns\TextColumn::make('occupation')
                    ->label('Pekerjaan')
                    ->searchable()  // Memanfaatkan index idx_villagers_occupation
                    ->toggleable(),
                Tables\Columns\TextColumn::make('marital_status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Belum Kawin' => 'gray',
                        'Kawin' => 'success',
                        'Cerai Hidup' => 'warning',
                        'Cerai Mati' => 'danger',
                        default => 'gray',
                    }),
                Tables\Columns\IconColumn::make('is_head_of_family')
                    ->label('KK')
                    ->boolean()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Terdaftar')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                // Filter gender - memanfaatkan composite index idx_villagers_gender_marital
                Tables\Filters\SelectFilter::make('gender')
                    ->label('Jenis Kelamin')
                    ->options([
                        'male' => 'Laki-laki',
                        'female' => 'Perempuan',
                    ]),
                // Filter marital_status - bagian dari composite index
                Tables\Filters\SelectFilter::make('marital_status')
                    ->label('Status Perkawinan')
                    ->options([
                        'Belum Kawin' => 'Belum Kawin',
                        'Kawin' => 'Kawin',
                        'Cerai Hidup' => 'Cerai Hidup',
                        'Cerai Mati' => 'Cerai Mati',
                    ]),
                // Filter kombinasi gender + marital_status untuk memanfaatkan composite index secara optimal
                Tables\Filters\Filter::make('demographic')
                    ->form([
                        Forms\Components\Select::make('gender')
                            ->label('Jenis Kelamin')
                            ->options([
                                'male' => 'Laki-laki',
                                'female' => 'Perempuan',
                            ]),
                        Forms\Components\Select::make('marital_status')
                            ->label('Status Perkawinan')
                            ->options([
                                'Belum Kawin' => 'Belum Kawin',
                                'Kawin' => 'Kawin',
                                'Cerai Hidup' => 'Cerai Hidup',
                                'Cerai Mati' => 'Cerai Mati',
                            ]),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['gender'],
                                fn (Builder $query, $gender): Builder => $query->where('gender', $gender),
                            )
                            ->when(
                                $data['marital_status'],
                                fn (Builder $query, $status): Builder => $query->where('marital_status', $status),
                            );
                    })
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];
                        if ($data['gender'] ?? null) {
                            $indicators['gender'] = 'Gender: '.($data['gender'] === 'male' ? 'Laki-laki' : 'Perempuan');
                        }
                        if ($data['marital_status'] ?? null) {
                            $indicators['marital_status'] = 'Status: '.$data['marital_status'];
                        }

                        return $indicators;
                    }),
                // Filter kepala keluarga
                Tables\Filters\TernaryFilter::make('is_head_of_family')
                    ->label('Kepala Keluarga')
                    ->placeholder('Semua')
                    ->trueLabel('Hanya Kepala Keluarga')
                    ->falseLabel('Bukan Kepala Keluarga'),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc')
            ->striped()
            ->paginated([10, 25, 50, 100]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListVillagers::route('/'),
            'create' => Pages\CreateVillager::route('/create'),
            'edit' => Pages\EditVillager::route('/{record}/edit'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::count();
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'primary';
    }
}
