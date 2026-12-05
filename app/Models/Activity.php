<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Activity extends Model {
 protected $fillable=['isp','ticket','client','location','start_at','end_at','downtime','description'];
 protected function casts(): array { return ['start_at'=>'datetime','end_at'=>'datetime']; }
}
