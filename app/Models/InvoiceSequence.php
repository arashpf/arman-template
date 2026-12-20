<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

/** Sequential invoice numbering counter (one row per site/prefix/period). */
class InvoiceSequence extends Model
{
    protected $fillable = ['site_key', 'prefix', 'period', 'last_number'];
    protected $casts = ['last_number' => 'integer'];
}
