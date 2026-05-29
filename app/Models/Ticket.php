<?php

namespace App\Models;

use App\Enums\TicketStatus;
use App\Enums\Priority;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;

class Ticket extends Model
{
    protected $attributes = [
        'status' => 'submitted',
        'priority' => 'medium',
    ];

    protected $fillable = [
        'title', 'description', 'status', 'priority',
        'customer_id', 'department_id', 'assigned_to',
        'category_id', 'subcategory_id', 'due_date',
    ];

    protected function casts(): array
    {
        return [
            'status' => TicketStatus::class,
            'priority' => Priority::class,
            'due_date' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function subcategory(): BelongsTo
    {
        return $this->belongsTo(Subcategory::class);
    }

    public function transfers(): HasMany
    {
        return $this->hasMany(DepartmentTransfer::class)->latest();
    }

    public function notes(): HasMany
    {
        return $this->hasMany(TicketNote::class)->latest();
    }

    public function replies(): HasMany
    {
        return $this->hasMany(TicketReply::class)->oldest();
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->hasPermissionTo('view_all_tickets')) {
            return $query;
        }

        if ($user->isCustomer()) {
            return $query->where('customer_id', $user->id);
        }

        $departmentId = $user->department_id;

        return $query->where(function (Builder $q) use ($departmentId, $user) {
            // Unassigned tickets: visible to all staff
            $q->whereNull('department_id');

            // Tickets in user's department
            if ($departmentId) {
                $q->orWhere('department_id', $departmentId);
            }
        });
    }
}
