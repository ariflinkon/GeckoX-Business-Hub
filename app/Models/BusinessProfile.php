<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * The letterhead of a customer's business: name, address, licence numbers, logo and signature. Filled in once under My account
 * and read by every online tool that prints papers. The two pictures are in private storage.
 */
class BusinessProfile extends Model
{
    public const TEXTS = ['name' => 190, 'name_en' => 190, 'address' => 300, 'address_en' => 300, 'phone' => 60, 'email' => 190, 'website' => 190, 'licence_no' => 60, 'hajj_licence_no' => 60, 'umrah_licence_no' => 60, 'signatory' => 190];

    public const PICTURES = ['logo', 'signature'];

    protected $guarded = ['id'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /** The saved form, or an empty one that starts from the account. */
    public static function of(User $user): self
    {
        return self::firstWhere('user_id', $user->id) ?? new self(['user_id' => $user->id, 'name' => $user->company, 'phone' => $user->phone, 'email' => $user->email]);
    }

    /** @return array<string, string|null> what a tool gets: texts, and pictures as data so that no address of this website is needed */
    public function letterhead(): array
    {
        return $this->only(array_keys(self::TEXTS)) + ['logo' => $this->picture('logo'), 'signature' => $this->picture('signature')];
    }

    public function picture(string $name): ?string
    {
        $path = $this->{$name.'_path'};
        $bytes = $path ? Storage::disk('local')->get($path) : null;

        return $bytes === null ? null : 'data:image/'.(str_starts_with($bytes, "\x89PNG") ? 'png' : 'jpeg').';base64,'.base64_encode($bytes);
    }
}
