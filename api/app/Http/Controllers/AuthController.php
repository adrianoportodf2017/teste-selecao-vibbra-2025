<?php
// app/Http/Controllers/AuthController.php
namespace App\Http\Controllers;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
  public function login(Request $r) {
    $r->validate(['login'=>'required','password'=>'required']);
    $user = User::where('email',$r->login)->orWhere('login',$r->login)->first();
    if (!$user || !Hash::check($r->password, $user->password)) {
      return response()->json(['message'=>'Invalid credentials'], 401);
    }
    $token = $user->createToken('api')->plainTextToken;
    return response()->json([
      'token' => $token,
      'user' => $this->userPayload($user),
    ]);
  }

  public function sso(Request $r) {
    // simples: aceita login + app_token e autentica
    $r->validate(['login'=>'required','app_token'=>'required']);
    $user = User::where('email',$r->login)->orWhere('login',$r->login)->first();
    if (!$user) return response()->json(['message'=>'User not found'], 404);
    $token = $user->createToken('api')->plainTextToken;
    return response()->json(['token'=>$token,'user'=>$this->userPayload($user)]);
  }

  public function show($id) {
    $user = User::findOrFail($id);
    return response()->json(['user'=>$this->userPayload($user)]);
  }

  public function store(Request $r) {
    $data = $r->validate([
      'name'=>'required','email'=>'required|email|unique:users',
      'login'=>'nullable|unique:users',
      'password'=>'required|min:6',
      'lat'=>'nullable','lng'=>'nullable','address'=>'nullable','city'=>'nullable','state'=>'nullable','zip_code'=>'nullable','avatar_url'=>'nullable',
    ]);
    $data['password'] = Hash::make($data['password']);
    $u = User::create($data);
    return response()->json(['user'=>$this->userPayload($u)]);
  }

  public function update(Request $r, $id) {
    $u = User::findOrFail($id);
    $data = $r->validate([
      'name'=>'sometimes','login'=>'sometimes|nullable|unique:users,login,'.$u->id,
      'password'=>'sometimes|min:6',
      'lat'=>'nullable','lng'=>'nullable','address'=>'nullable','city'=>'nullable','state'=>'nullable','zip_code'=>'nullable','avatar_url'=>'nullable',
    ]);
    if (isset($data['password'])) $data['password'] = Hash::make($data['password']);
    $u->update($data);
    return response()->json(['user'=>$this->userPayload($u->refresh())]);
  }

  private function userPayload(User $u) {
    return [
      'id'=>$u->id,
      'name'=>$u->name,
      'email'=>$u->email,
      'login'=>$u->login,
      'avatar_url'=>$u->avatar_url,
      'location'=>[
        'lat'=>$u->lat,'lng'=>$u->lng,'address'=>$u->address,'city'=>$u->city,'state'=>$u->state,'zip_code'=>$u->zip_code,
      ],
    ];
  }
}
