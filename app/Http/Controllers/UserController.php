<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateOrganizationSettingsRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class UserController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): View
    {
        $this->authorize('viewAny', User::class);
        $users = User::query()->where('organization_id', auth()->user()->organization_id)->orderBy('name')->paginate(20);

        return view('users.index', compact('users'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreUserRequest $request): RedirectResponse
    {
        User::query()->create($request->validated() + ['organization_id' => $request->user()->organization_id]);

        return back()->with('status', 'ユーザーを追加しました。');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();
        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }
        $user->update($data);

        return back()->with('status', 'ユーザーを更新しました。');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(User $user): RedirectResponse
    {
        $this->authorize('delete', $user);
        $user->delete();

        return back()->with('status', 'ユーザーを削除しました。');
    }

    public function updateOrganizationSettings(UpdateOrganizationSettingsRequest $request): RedirectResponse
    {
        $request->user()->organization->update($request->validated());

        return back()->with('status', '集計設定を更新しました。');
    }
}
