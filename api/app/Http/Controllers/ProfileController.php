<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateProfileRequest;
use App\Http\Requests\UploadAvatarRequest;
use App\Http\Resources\UserResource;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ProfileController extends Controller
{
    public function update(UpdateProfileRequest $request): UserResource
    {
        $user = $request->user();
        $validated = $request->safe()->only(['ho_ten', 'so_dien_thoai']);

        if ($validated !== []) {
            $user->fill($validated);
            $user->save();
        }

        return new UserResource($user->fresh()->load('socialAccounts'));
    }

    public function uploadAvatar(UploadAvatarRequest $request): UserResource
    {
        $path = Storage::disk('public')->putFile('avatars', $request->file('anh_dai_dien'));
        if (! is_string($path) || $path === '') {
            abort(500, 'Không thể lưu ảnh đại diện.');
        }

        $user = $request->user();

        try {
            $previous = DB::transaction(function () use ($user, $path): ?string {
                $locked = $user->newQuery()->lockForUpdate()->findOrFail($user->getKey());
                $old = $locked->anh_dai_dien;
                $locked->anh_dai_dien = route('avatars.show', ['name' => basename($path)], absolute: false);
                $locked->save();

                return $old;
            });
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($path);
            throw $exception;
        }

        $this->deleteStoredAvatar($previous);

        return new UserResource($user->fresh()->load('socialAccounts'));
    }

    public function avatar(string $name): StreamedResponse
    {
        $disk = Storage::disk('public');
        $path = 'avatars/'.$name;
        abort_unless($disk->exists($path), 404);

        return $disk->response($path, null, ['X-Content-Type-Options' => 'nosniff']);
    }

    private function deleteStoredAvatar(?string $url): void
    {
        if ($url !== null && preg_match('~^/api/v1/avatars/([A-Za-z0-9]{40}\.(?:jpg|jpeg|png|webp))$~D', $url, $matches)) {
            Storage::disk('public')->delete('avatars/'.$matches[1]);
        }
    }
}
