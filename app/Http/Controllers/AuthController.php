<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $request->validate([
            'email'    => 'required|email',
            'password' => 'required',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'error' => 'Credenciales incorrectas'
            ], 401);
        }

        $token = $user->createToken('token_' . $user->role)->plainTextToken;

        return response()->json([
            'mensaje'      => 'Autenticación exitosa',
            'usuario'      => $user->name,
            'role'         => $user->role,
            'access_token' => $token,
            'token_type'   => 'Bearer',
        ], 200);
    }
}
