<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Ligne de verrou d'une série de numérotation de factures (voir `NumerotationFactures`).
 */
class FactureSequence extends Model
{
    protected $fillable = ['serie'];
}
