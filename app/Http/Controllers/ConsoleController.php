<?php
namespace App\Http\Controllers;
use App\Models\Activity;
use App\Models\ActivityHistory;
use Illuminate\Support\Facades\DB;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
class ConsoleController extends Controller {
 private function adminOnly(): void { abort_unless(auth()->user()->role === 'administrator',403); }
 public function loginPage(){return view('login');}
 public function login(Request $r){$c=$r->validate(['username'=>'required|string|max:100','password'=>'required|string']);if(Auth::attempt($c)){$r->session()->regenerate();return redirect()->intended('/');}return back()->withErrors(['username'=>'The provided credentials are incorrect.'])->onlyInput('username');}
 public function logout(Request $r){Auth::logout();$r->session()->invalidate();$r->session()->regenerateToken();return redirect('/login');}
 public function home(Request $r){$query=Activity::query();$now=now();$total=(clone $query)->count();$five=(clone $query)->where('start_at','>=',$now)->where('start_at','<',$now->copy()->addDays(5))->count();$two=(clone $query)->where('start_at','>=',$now)->where('start_at','<',$now->copy()->addDays(2))->count();$this->search($query,$r);return view('activities',['activities'=>$query->orderBy('start_at')->paginate(20)->withQueryString(),'history'=>false,'total'=>$total,'five'=>$five,'two'=>$two]);}
 public function history(Request $r){$query=ActivityHistory::query();$this->search($query,$r);return view('activities',['activities'=>$query->orderByDesc('closed_at')->paginate(20)->withQueryString(),'history'=>true]);}
 private function search($q,Request $r){if($s=$r->query('search')){$q->where(function($w)use($s){foreach(['isp','ticket','client','location','description'] as $column)$w->orWhere($column,'like','%'.$s.'%');});}}
 public function show(Activity $activity){return view('activity_show',['activity'=>$activity,'history'=>false]);}
 public function showHistory(ActivityHistory $history){return view('activity_show',['activity'=>$history,'history'=>true]);}
 private function validated(Request $r){return $r->validate(['isp'=>'required|string|max:255','ticket'=>'required|string|max:255','client'=>'required|string|max:255','location'=>'required|string|max:255','start_at'=>'required|date','end_at'=>'required|date|after:start_at','downtime'=>'required|string|max:255','description'=>'nullable|string|max:10000']);}
 public function store(Request $r){$this->adminOnly();Activity::create($this->validated($r));return redirect('/')->with('success','Activity added.');}
 public function update(Request $r,Activity $activity){$this->adminOnly();$activity->update($this->validated($r));return redirect('/')->with('success','Activity updated.');}
 public function complete(Request $request, Activity $activity){return $this->archive($request, $activity, 'completed');}
 public function cancel(Request $request, Activity $activity){return $this->archive($request, $activity, 'cancelled');}
 private function archive(Request $request, Activity $activity, string $status){$this->adminOnly();$data=$request->validate(['remarks'=>'required|string|max:5000']);DB::transaction(function() use ($activity,$status,$data){$a=Activity::whereKey($activity->id)->lockForUpdate()->firstOrFail();ActivityHistory::create(['original_activity_id'=>$a->id,'isp'=>$a->isp,'ticket'=>$a->ticket,'client'=>$a->client,'location'=>$a->location,'start_at'=>$a->start_at,'end_at'=>$a->end_at,'downtime'=>$a->downtime,'description'=>$a->description,'status'=>$status,'remarks'=>$data['remarks'],'closed_at'=>now(),'closed_by'=>auth()->id()]);$a->delete();});return redirect('/')->with('success','Activity '.$status.' and moved to history.');}
 public function destroy(Activity $activity){$this->adminOnly();$activity->delete();return redirect('/')->with('success','Activity removed.');}
 public function admin(){ $this->adminOnly();return view('admin',['users'=>User::orderBy('name')->paginate(20)]); }
 public function createUser(Request $r){$this->adminOnly();$v=$r->validate(['name'=>'required|string|max:255','username'=>'required|string|alpha_dash|max:100|unique:users,username','email'=>'required|email|max:255|unique:users,email','role'=>'required|in:administrator,viewer','password'=>['required','confirmed',Password::min(12)]]);$u=new User();$u->name=$v['name'];$u->username=$v['username'];$u->email=$v['email'];$u->role=$v['role'];$u->password=Hash::make($v['password']);$u->save();return redirect('/administration')->with('success','User created. Share the password securely.');}
 public function resetPassword(Request $r,User $user){$this->adminOnly();$v=$r->validate(['password'=>['required','confirmed',Password::min(12)]]);$user->password=Hash::make($v['password']);$user->save();return redirect('/administration')->with('success','Password reset. Share it securely.');}
}
