<?php

namespace App\Filament\Widgets;

use App\Models\ArchiveItem;
use App\Models\Book;
use App\Models\Message;
use App\Models\Post;
use App\Models\Subscriber;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ContentOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        return [
            Stat::make('Arşiv öğesi', ArchiveItem::count())
                ->description(ArchiveItem::where('visibility', 'private')->count().' tanesi yalnızca size açık')
                ->icon('heroicon-o-archive-box'),
            Stat::make('Kitap', Book::count())->description(Book::where('is_featured', true)->count().' öne çıkan')->icon('heroicon-o-book-open'),
            Stat::make('Yazı', Post::count())->description(Post::published()->count().' yayında')->icon('heroicon-o-pencil-square'),
            Stat::make('Okunmamış mesaj', Message::unread()->count())->icon('heroicon-o-inbox')
                ->color(Message::unread()->exists() ? 'warning' : 'gray'),
            Stat::make('Bülten abonesi', Subscriber::active()->count())->icon('heroicon-o-envelope-open'),
        ];
    }
}
