<?php

namespace Modules\Forums\Filament\Resources\Boards;

use Modules\Forums\Models\Board;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;

class BoardResource extends Resource
{
    protected static ?string $model = Board::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static string|UnitEnum|null $navigationGroup = 'Community';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Forum boards';

    protected static ?string $modelLabel = 'board';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            TextInput::make('name')->required()->maxLength(80),
            TextInput::make('description')->maxLength(255),
            TextInput::make('group')->label('Heading')->maxLength(60)->helperText('Boards with the same heading are listed together. Empty: no heading.'),
            Toggle::make('team_only')->label('Only the team opens topics here')->helperText('For announcements. Everyone can still reply.'),
            TextInput::make('sort')->label('Order')->numeric()->default(0),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort')->reorderable('sort')
            ->columns([
                TextColumn::make('name')->weight('bold')->description(fn (Board $record) => $record->description),
                TextColumn::make('group')->label('Heading')->placeholder('-'),
                TextColumn::make('topics_count')->label('Topics')->counts('topics'),
                ToggleColumn::make('team_only')->label('Team only'),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageBoards::route('/')];
    }
}
