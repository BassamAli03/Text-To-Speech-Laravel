<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TTSHistory extends Model
{
    use HasFactory;

    protected $table = 'tts_histories'; // 👈 explicitly set the correct table name

    protected $fillable = [
        'input_text',
        'translated_text',
        'language',
        'audio_url',
    ];
}
