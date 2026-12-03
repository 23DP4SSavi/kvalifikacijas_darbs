<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GroupController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $userId = $request->user()->id;
        $groups = \App\Models\Group::with('members:id,name,email')
            ->where('user_id', $userId)
            ->orWhereHas('members', fn ($query) => $query->whereKey($userId))
            ->latest()
            ->get();

        return response()->json(['groups' => $groups]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        $group = $request->user()->ownedGroups()->create($data);
        $group->members()->attach($request->user()->id, ['role' => 'owner']);
        return response()->json($group->load('members:id,name,email'), 201);
    }

    public function addMember(Request $request, int $groupId): JsonResponse
    {
        $group = $request->user()->ownedGroups()->findOrFail($groupId);
        $data = $request->validate(['email' => ['required', 'email', 'exists:users,email']]);
        $member = \App\Models\User::where('email', $data['email'])->firstOrFail();
        $group->members()->syncWithoutDetaching([$member->id => ['role' => 'member']]);

        return response()->json($group->fresh('members:id,name,email'));
    }
}
