<?php

namespace App\Filament\Widgets;

use App\Models\ArchiveItem;
use App\Models\Book;
use App\Models\Imprint;
use App\Models\Message;
use App\Models\Post;
use App\Models\Subscriber;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ContentOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getColumns(): int|array
    {
        return ['default' => 1, 'md' => 2, 'xl' => 3];
    }

    protected function getStats(): array
    {
        // altı kart: geniş ekranda 3 + 3, orta ekranda 2 + 2 + 2 (boş yuva kalmaz); her kartın bir alt satırı var
        return [
            Stat::make('Yayınevi', Imprint::count())->description(Imprint::active()->count().' tanesi sitede')->icon('heroicon-o-building-library'),
            Stat::make('Kitap', Book::count())->description(Book::where('is_featured', true)->count().' öne çıkan')->icon('heroicon-o-book-open'),
            Stat::make('Yazı', Post::count())->description(Post::published()->count().' yayında')->icon('heroicon-o-pencil-square'),
            Stat::make('Arşiv öğesi', ArchiveItem::count())
                ->description(ArchiveItem::where('visibility', 'private')->count().' tanesi yalnızca size açık')
                ->icon('heroicon-o-archive-box'),
            Stat::make('Okunmamış mesaj', Message::unread()->count())->description('Toplam '.Message::count().' mesaj')->icon('heroicon-o-inbox')
                ->color(Message::unread()->exists() ? 'warning' : 'gray'),
            Stat::make('Bülten abonesi', Subscriber::active()->count())->description('Toplam '.Subscriber::count().' kayıt')->icon('heroicon-o-envelope-open'),
        ];
    }
}
