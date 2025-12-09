<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class User extends Model
{
    protected $fillable = ["username"];

    public function chats(): BelongsToMany
    {
        return $this->belongsToMany(Chat::class)->withTimestamps();
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class, "author_id");
    }
}