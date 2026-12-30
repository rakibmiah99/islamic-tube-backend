<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QuranSurah extends Model
{
    public function quran_ayahs()
    {
        return $this->hasMany(QuranAyah::class, 'surah_number', 'number')->orderBy('number_in_surah');
    }
}
