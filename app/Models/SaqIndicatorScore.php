<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Agregat skor SAQ per indikator (submission final) kiriman pusat. Kunci komposit: id_submission + id_indicators.
 */
class SaqIndicatorScore extends Model
{
    protected $table = 'saq_indicator_scores';
    protected $primaryKey = null;
    public $incrementing = false;
    public $timestamps = false;

    protected $fillable = ['id_submission', 'id_indicators', 'earned'];

    protected function casts(): array
    {
        return ['earned' => 'float'];
    }
}
