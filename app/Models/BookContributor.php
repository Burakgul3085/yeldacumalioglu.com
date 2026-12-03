<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** book_person pivot'u; admin'de sıralanabilir tekrarlayıcı için model. */
class BookContributor extends Model
{
    protected $table = 'book_person';

    public $timestamps = false;

    protected $guarded = ['id'];

    public function book()
    {
        return $this->belongsTo(Book::class);
    }

    public function person()
    {
        return $this->belongsTo(Person::class);
    }
}
