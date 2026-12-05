<?php

namespace App\Filament\Resources\Posts;

use App\Models\Post;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;

class PostResource extends Resource
{
    protected static ?string $model = Post::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedNewspaper;

    protected static string|UnitEnum|null $navigationGroup = 'Content';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'News';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            TextInput::make('title')->required()->maxLength(255),
            TextInput::make('slug')->label('Address')->alphaDash()->maxLength(255)->unique(ignoreRecord: true)->prefix(url('/news').'/')
                ->helperText('Empty: made from the title.'),
            Textarea::make('excerpt')->label('Short text')->rows(2)->maxLength(400)->helperText('Shown in lists. Empty: the beginning of the text.'),
            MarkdownEditor::make('body')->label('Text')->disableToolbarButtons(['attachFiles']),
            FileUpload::make('cover')->label('Picture')->image()->disk('public')->directory('posts')->maxSize(4096),
            DateTimePicker::make('published_at')->label('Published')->default(now())->seconds(false)
                ->helperText('Empty: a draft, seen by the team only. A time ahead: it appears then.'),
            Toggle::make('pinned')->label('Pinned to the top'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('published_at', 'desc')
            ->columns([
                TextColumn::make('title')->weight('bold')->searchable()->description(fn (Post $record) => '/news/'.$record->slug),
                TextColumn::make('author.name')->label('By')->placeholder('-'),
                IconColumn::make('pinned')->boolean(),
                TextColumn::make('published_at')->label('Published')->dateTime('Y-m-d H:i')->placeholder('Draft')->sortable(),
                TextColumn::make('comments_count')->label('Comments')->counts('comments'),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('open')->icon('heroicon-o-arrow-top-right-on-square')->color('gray')
                    ->url(fn (Post $record) => route('news.show', $record), shouldOpenInNewTab: true),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManagePosts::route('/')];
    }
}
