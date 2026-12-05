<?php

namespace App\Filament\Resources\SitePages;

use App\Models\Page;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;

class SitePageResource extends Resource
{
    protected static ?string $model = Page::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static string|UnitEnum|null $navigationGroup = 'Content';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Pages';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            TextInput::make('title')->required()->maxLength(255),
            TextInput::make('slug')->label('Address')->required()->alphaDash()->maxLength(80)->unique(ignoreRecord: true)->prefix(url('/page').'/'),
            MarkdownEditor::make('body')->label('Text')->disableToolbarButtons(['attachFiles'])
                ->helperText('{realmlist}, {site} and {discord} are replaced by the values in Settings.'),
            Toggle::make('in_menu')->label('In the top menu'),
            Toggle::make('published')->label('Shown on the website')->default(true),
            TextInput::make('sort')->label('Order in the menu')->numeric()->default(0),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort')
            ->columns([
                TextColumn::make('title')->weight('bold')->searchable()->description(fn (Page $record) => '/page/'.$record->slug),
                ToggleColumn::make('in_menu')->label('In the menu'),
                ToggleColumn::make('published')->label('Shown'),
                TextColumn::make('updated_at')->label('Changed')->since(),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('open')->icon('heroicon-o-arrow-top-right-on-square')->color('gray')
                    ->url(fn (Page $record) => route('page', $record), shouldOpenInNewTab: true),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageSitePages::route('/')];
    }
}
