<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Article;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\MessageLog;
use App\Models\Project;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $data = ['tiles' => [], 'overdue' => collect(), 'today' => collect(), 'latest' => collect(), 'failed' => 0];

        if ($user->can('leads.view')) {
            $leads = Lead::visibleTo($user);
            $won = (clone $leads)->where('status', 'won')->count();
            $lost = (clone $leads)->where('status', 'lost')->count();
            $data['tiles'] += [
                'New leads' => [(clone $leads)->where('status', 'new')->count(), route('admin.leads.index', ['status' => 'new'])],
                'Leads this month' => [(clone $leads)->where('created_at', '>=', now()->startOfMonth())->count(), route('admin.leads.index', ['from' => now()->startOfMonth()->toDateString()])],
                'Won, of all closed leads' => [$won + $lost ? round($won / ($won + $lost) * 100) . '%' : 'None closed yet', route('admin.leads.index', ['status' => 'won'])],
            ];
            $followUps = FollowUp::visibleTo($user)->with(['lead', 'assignee'])->orderBy('due_at');
            $data['overdue'] = (clone $followUps)->overdue()->limit(10)->get();
            $data['today'] = (clone $followUps)->dueToday()->where('due_at', '>=', now())->get();
            $data['latest'] = (clone $leads)->with('service')->latest()->limit(8)->get();
        }
        if ($user->can('projects.view')) {
            $data['tiles']['Projects in progress'] = [Project::where('status', 'in_progress')->count(), route('admin.resource.index', ['projects', 'status' => 'in_progress'])];
        }
        if ($user->can('journal.view')) {
            $data['tiles']['Published articles'] = [Article::published()->count(), route('admin.resource.index', 'articles')];
        }
        if ($user->can('settings.manage')) {
            $data['failed'] = MessageLog::where('status', 'failed')->where('created_at', '>', now()->subWeek())->count();
        }

        return view('admin.dashboard', $data);
    }

    public function activity(Request $request)
    {
        $this->authorize('users.view');

        return view('admin.activity', ['logs' => ActivityLog::with('user')->latest('id')->paginate(50)]);
    }

    public function notifications(Request $request)
    {
        $notifications = $request->user()->notifications()->paginate(30);
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return view('admin.notifications', compact('notifications'));
    }
}
