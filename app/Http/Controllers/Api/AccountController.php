<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;
use App\Support\PhMobile;
use App\Support\StorageUrl;
use Illuminate\Validation\ValidationException;


class AccountController extends Controller
{
    //
    /**
     * 🔹 Get current logged-in user
     */
    public function me(Request $request)
    {
        $user = $request->user()->load('roles');

        $role = $user->roles->first();

        return response()->json(array_merge(
            $user->only([
                'id',
                'fname',
                'mname',
                'lname',
                'email',
                'mobile',
                'avatar',
                'birth_date',
                'address_street',
                'address_city',
                'address_municipality',
                'address_province',
                'address_region',
                'address_zip',
                'address_country',
            ]),
            [
                'role' => $user->getRoleNames()->first(),
                'roles' => $user->getRoleNames()->values()->all(),
                'role_description' => $role?->description,
                'permissions' => $user->getAllPermissions()->pluck('name')->values()->all(),
                'avatar_url' => StorageUrl::publicAsset($user->avatar),
            ]
        ));
    }

    /**
     * 🔹 Update personal info (avatar, fname, lname)
     */
    public function updateProfile(Request $request)
    {
        $request->validate([
            'fname'  => 'required|string|max:255',
            'lname'  => 'nullable|string|max:255',
            'mobile' => PhMobile::rule(false),
            'birth_date' => 'nullable|date',
            'address_street' => 'nullable|string|max:255',
            'address_city' => 'nullable|string|max:120',
            'address_municipality' => 'nullable|string|max:120',
            'address_province' => 'nullable|string|max:120',
            'address_region' => 'nullable|string|max:120',
            'address_zip' => 'nullable|string|max:30',
            'address_country' => 'nullable|string|max:120',
            'avatar' => 'nullable|file|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        $user = $request->user();
        $avatarUploaded = false;

        if ($request->hasFile('avatar')) {
            $file = $request->file('avatar');
            if (!$file->isValid()) {
                throw ValidationException::withMessages([
                    'avatar' => ['The avatar upload failed. Try a smaller JPG or PNG file.'],
                ]);
            }

            // 🔥 Delete old avatar if exists
            if ($user->avatar && Storage::disk('public')->exists($user->avatar)) {
                Storage::disk('public')->delete($user->avatar);
            }

            // 🔹 Store new avatar
            $path = $file->store('avatars', 'public');
            $user->avatar = $path;
            $avatarUploaded = true;
        }

        $user->fname = $request->fname;
        $lname = $request->exists('lname')
            ? trim((string) $request->input('lname'))
            : trim((string) ($user->lname ?? ''));
        [$fname, $lname] = User::paynamicsPersonName($request->fname, $lname, $user->mname);
        $user->fname = $fname;
        $user->lname = $lname;
        if ($request->exists('mobile')) {
            $user->mobile = PhMobile::normalize($request->mobile);
        }
        if ($request->exists('birth_date')) {
            $user->birth_date = $request->birth_date;
        }
        if ($request->exists('address_street')) {
            $user->address_street = $request->address_street;
        }
        if ($request->exists('address_city')) {
            $user->address_city = $request->address_city;
        }
        if ($request->exists('address_municipality')) {
            $user->address_municipality = $request->address_municipality;
        }
        if ($request->exists('address_province')) {
            $user->address_province = $request->address_province;
        }
        if ($request->exists('address_region')) {
            $user->address_region = $request->address_region;
        }
        if ($request->exists('address_zip')) {
            $user->address_zip = $request->address_zip;
        }
        if ($request->exists('address_country')) {
            $user->address_country = $request->address_country;
        }
        $user->save();
        $user->refresh();

        return response()->json([
            'message' => 'Profile updated successfully',
            'avatar_uploaded' => $avatarUploaded,
            'user' => array_merge(
                $user->only([
                    'id',
                    'fname',
                    'mname',
                    'lname',
                    'email',
                    'mobile',
                    'avatar',
                    'birth_date',
                    'address_street',
                    'address_city',
                    'address_municipality',
                    'address_province',
                    'address_region',
                    'address_zip',
                    'address_country',
                ]),
                [
                    'role' => $user->getRoleNames()->first(),
                    'roles' => $user->getRoleNames()->values()->all(),
                    'avatar_url' => StorageUrl::publicAsset($user->avatar),
                ]
            ),
        ]);
    }

    /**
     * 🔹 Change email
     */
    public function updateEmail(Request $request)
    {
        $request->validate([
            'email' => 'required|email|unique:users,email,' . $request->user()->id,
        ]);

        $user = $request->user();
        $user->email = $request->email;
        $user->save();

        return response()->json([
            'message' => 'Email updated successfully',
            'user' => $user,
        ]);
    }

    /**
     * 🔹 Change password
     */
    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required',
            'password' => [
                'required',
                'confirmed',
                Password::min(8)
                    ->letters()
                    ->mixedCase()
                    ->numbers()
                    ->symbols(),
            ],
        ]);

        $user = $request->user();

        if (!Hash::check($request->current_password, $user->password)) {
            return response()->json([
                'message' => 'Current password is incorrect',
            ], 422);
        }

        $user->password = Hash::make($request->password);
        $user->save();

        return response()->json([
            'message' => 'Password updated successfully',
        ]);
    }
}
