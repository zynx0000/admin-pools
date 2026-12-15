<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreApiTokenRequest;
use App\Models\ApiToken;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ApiTokenController extends Controller
{
    public function index(Request $request) { return view('admin.api-tokens.index', ['tokens' => ApiToken::where('admin_id',$request->user('admin')->id)->latest()->get()]); }
    public function store(StoreApiTokenRequest $request)
    {
        $data = $request->validated(); $plain = Str::random(64);
        ApiToken::create(['admin_id' => $request->user('admin')->id, 'name' => trim($data['name']), 'token_hash' => hash('sha256',$plain)]);
        return back()->with('new_token',$plain)->with('success','Скопируйте токен сейчас: он показывается один раз.');
    }
    public function destroy(Request $request, ApiToken $token) { abort_unless($token->admin_id === $request->user('admin')->id,403); $token->update(['revoked_at' => now()]); return back()->with('success','Токен отозван.'); }
}
