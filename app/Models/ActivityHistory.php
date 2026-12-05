<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ActivityHistory extends Model {
 protected $table = 'activity_history';
 protected $guarded = [];
 protected function casts(): array { return ['start_at'=>'datetime','end_at'=>'datetime','closed_at'=>'datetime']; }
}
