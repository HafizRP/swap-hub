<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Message;
use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        /** @var User $user */
        $user = Auth::user();

        // 1. Active Projects (Existing)
        $activeProjects = $user->projects()
            ->with(['members', 'owner']) // Eager load
            ->whereIn('projects.status', ['active', 'ongoing']) // Handle varied statuses
            ->latest()
            ->take(5)
            ->get();

        // 2. Stats
        $completedProjectsCount = $user->projects()->where('projects.status', 'completed')->count();
        $collaborationInvitesCount = 0; // Placeholder until Invite model is confirmed

        // 3. Notifications (From Chat Messages)
        // Fetch the latest 5 system chat messages from conversations the user is part of.
        $notifications = Message::whereIn('conversation_id', $user->conversations()->select('conversations.id'))
            ->whereNull('user_id')
            ->latest()
            ->take(5)
            ->get()
            ->map(function ($message) {
                return (object) [
                    'id' => $message->id,
                    'created_at' => $message->created_at,
                    'data' => [
                        'message' => Str::limit($message->content, 60),
                        'avatar' => null,
                        'link' => route('chat', ['conversation' => $message->conversation_id]),
                    ],
                ];
            });

        // 4. Recommended (Latest active projects the user is not a member of)
        $recommendedProjects = Project::with(['owner', 'members'])
            ->whereNotIn('id', $user->projects()->select('projects.id'))
            ->where('status', '!=', 'completed')
            ->orderBy('id', 'desc')
            ->take(3)
            ->get();

        // 5. Upcoming Deadlines
        $upcomingDeadlines = $user->projects()
            ->whereIn('projects.status', ['active', 'ongoing'])
            ->whereNotNull('end_date')
            ->whereDate('end_date', '>=', now())
            ->orderBy('end_date', 'asc')
            ->take(4)
            ->get();

        return view('dashboard', compact(
            'user',
            'activeProjects',
            'completedProjectsCount',
            'collaborationInvitesCount',
            'notifications',
            'recommendedProjects',
            'upcomingDeadlines'
        ));
    }
}
