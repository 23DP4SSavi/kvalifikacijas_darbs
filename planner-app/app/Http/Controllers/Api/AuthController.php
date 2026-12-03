<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Carbon\Carbon;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:254', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(12)],
        ]);

        $user = User::create($data + ['role' => 'user']);

        return response()->json(['user' => $user, 'token' => $user->createToken('web')->plainTextToken], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);
        $user = User::where('email', $data['email'])->first();

        if (!$user || !Hash::check($data['password'], $user->password) || $user->is_blocked) {
            return response()->json(['message' => 'Nepareizs e-pasts vai parole.'], 422);
        }

        return response()->json(['user' => $user, 'token' => $user->createToken('web')->plainTextToken]);
    }

    public function user(Request $request): JsonResponse
    {
        return response()->json($request->user());
    }

    public function profile(Request $request): JsonResponse
    {
        $user = $request->user()->load('groups');
        $tasks = $user->tasks();

        return response()->json([
            'user' => $user,
            'stats' => [
                'completed' => (clone $tasks)->where('status', 'completed')->count(),
                'incomplete' => (clone $tasks)->where('status', '!=', 'completed')->count(),
                'overdue' => (clone $tasks)->where('status', '!=', 'completed')->where('deadline', '<', now())->count(),
            ],
            'quote' => $this->dailyQuote($user->locale ?? 'lv'),
        ]);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'bio' => ['nullable', 'string', 'max:1000'],
            'locale' => ['required', 'in:lv,en,et,lt'],
            'notifications_enabled' => ['required', 'boolean'],
            'work_day_start' => ['required', 'date_format:H:i'],
            'work_day_end' => ['required', 'date_format:H:i', 'after:work_day_start'],
            'daily_work_limit_minutes' => ['required', 'integer', 'min:60', 'max:1440'],
        ]);

        $user = $request->user();
        $user->update($data);

        return response()->json(['user' => $user->fresh(), 'message' => 'Profils saglabāts.']);
    }

    private function dailyQuote(string $locale): array
    {
        $quotes = [
            'lv' => ['Mazs solis katru dienu veido lielu progresu.', 'Skaidrs plāns atbrīvo vietu svarīgākajam.', 'Konsekvence ir stiprāka par steigu.'],
            'en' => ['Small steps each day create great progress.', 'A clear plan makes room for what matters.', 'Consistency is stronger than haste.'],
            'et' => ['Väikesed sammud iga päev loovad suure arengu.', 'Selge plaan jätab ruumi olulisele.', 'Järjepidevus on kiirustamisest tugevam.'],
            'lt' => ['Maži kasdieniai žingsniai kuria didelę pažangą.', 'Aiškus planas suteikia vietos svarbiausiems darbams.', 'Nuoseklumas stipresnis už skubėjimą.'],
        ];
        $today = Carbon::now('Europe/Riga')->dayOfYear;
        $items = $quotes[$locale] ?? $quotes['lv'];

        return ['text' => $items[$today % count($items)], 'date' => Carbon::now('Europe/Riga')->toDateString()];
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();
        return response()->json(['message' => 'Izrakstīšanās veiksmīga.']);
    }
}
