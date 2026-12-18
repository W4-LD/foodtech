<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChatbotMessage extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['chatbot_conversation_id', 'role', 'content', 'payload'];

    protected function casts(): array
    {
        return ['payload' => 'array'];
    }
}
