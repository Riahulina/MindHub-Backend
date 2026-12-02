<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    public const ROLE_USER = 'user';
    public const ROLE_ADMIN = 'admin';

    /**
     * SENGAJA tanpa 'role' dan 'status': kedua kolom ini tidak boleh
     * diisi lewat mass-assignment / request dari browser atau aplikasi.
     * Ubah hanya lewat kode server (mis. Admin\UserController).
     */
    protected $fillable = ['name', 'email', 'password'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    // ---- helper role & status ----
    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isActiveMemberOf(int $communityId): bool
    {
        return $this->communityMemberships()
            ->where('community_id', $communityId)
            ->where('status', 'active')
            ->exists();
    }

    public function isParticipantOf(int $conversationId): bool
    {
        return $this->conversationParticipations()
            ->where('conversation_id', $conversationId)
            ->exists();
    }

    // ---- relasi ----
    public function profile()
    {
        return $this->hasOne(Profile::class);
    }

    public function securitySetting()
    {
        return $this->hasOne(UserSecuritySetting::class);
    }

    public function fields()
    {
        return $this->belongsToMany(Field::class, 'user_fields')->withPivot('selected_at');
    }

    public function materials()
    {
        return $this->hasMany(Material::class, 'created_by');
    }

    public function materialProgress()
    {
        return $this->hasMany(UserMaterialProgress::class);
    }

    public function learningActivities()
    {
        return $this->hasMany(LearningActivity::class);
    }

    public function learningPosts()
    {
        return $this->hasMany(LearningPost::class);
    }

    public function likedLearningPosts()
    {
        return $this->belongsToMany(LearningPost::class, 'learning_post_likes')->withPivot('created_at');
    }

    public function bookmarkedLearningPosts()
    {
        return $this->belongsToMany(LearningPost::class, 'post_bookmarks')->withPivot('created_at');
    }

    public function communityMemberships()
    {
        return $this->hasMany(CommunityMember::class);
    }

    public function communities()
    {
        return $this->belongsToMany(Community::class, 'community_members')
            ->withPivot('status', 'joined_at', 'left_at');
    }

    public function posts()
    {
        return $this->hasMany(Post::class);
    }

    public function comments()
    {
        return $this->hasMany(Comment::class);
    }

    public function postLikes()
    {
        return $this->hasMany(PostLike::class);
    }

    public function reportsMade()
    {
        return $this->hasMany(Report::class, 'reporter_id');
    }

    public function conversationParticipations()
    {
        return $this->hasMany(ConversationParticipant::class);
    }

    public function conversations()
    {
        return $this->belongsToMany(Conversation::class, 'conversation_participants')
            ->withPivot('joined_at', 'last_read_at', 'is_muted');
    }

    public function sentMessages()
    {
        return $this->hasMany(Message::class, 'sender_id');
    }

    public function aiConversations()
    {
        return $this->hasMany(AiConversation::class);
    }

    public function vaultFiles()
    {
        return $this->hasMany(VaultFile::class);
    }

    public function devices()
    {
        return $this->hasMany(UserDevice::class);
    }

    /** Relasi ke tabel `notifications` kustom (bukan Notifiable bawaan Laravel). */
    public function appNotifications()
    {
        return $this->hasMany(UserNotification::class);
    }

    public function portfolioProjects()
    {
        return $this->hasMany(PortfolioProject::class);
    }

    public function certificates()
    {
        return $this->hasMany(Certificate::class);
    }

    public function auditLogs()
    {
        return $this->hasMany(AuditLog::class);
    }
}
