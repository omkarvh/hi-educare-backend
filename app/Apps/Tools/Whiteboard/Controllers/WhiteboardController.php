<?php

declare(strict_types=1);

namespace App\Apps\Tools\Whiteboard\Controllers;

use App\Http\Controllers\Controller;
use App\Models\AppsWhiteboard;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;

class WhiteboardController extends Controller
{
    public function index()
    {
        $schoolId = auth()->user()->school_id;
        // Teachers should only see their own boards, admins might see all. For simplicity, scope to user for now.
        $boards = AppsWhiteboard::where('school_id', $schoolId)
            ->where('user_id', auth()->id())
            ->orderBy('updated_at', 'desc')
            ->get();

        return view('apps.whiteboard.index', compact('boards'));
    }

    public function create()
    {
        // Create an empty board entry
        $board = AppsWhiteboard::create([
            'school_id' => auth()->user()->school_id,
            'user_id' => auth()->id(),
            'name' => 'Untitled Board - ' . date('d M Y'),
            'board_data' => null,
            'is_public' => false
        ]);

        return redirect()->route('school.apps.whiteboard.editor', $board->id);
    }

    public function editor(AppsWhiteboard $board)
    {
        $hasAccess = ($board->user_id == auth()->id()) 
                  || (auth()->user()->user_type === 'school_admin') 
                  || (auth()->user()->can('whiteboard.manage'));

        if (!$hasAccess) {
            Log::error('Whiteboard access denied [editor]', [
                'board_id' => $board->id,
                'board_user_id' => $board->user_id,
                'auth_id' => auth()->id(),
                'auth_user_type' => auth()->user()->user_type,
                'can_manage' => auth()->user()->can('whiteboard.manage'),
            ]);
            
            // Return direct response so the user can see the variables on the server
            return response("DEBUG (Please remove later): Access Denied for Editor. BoardUser: {$board->user_id}, AuthUser: " . auth()->id() . ", UserType: " . auth()->user()->user_type . ", ID matches: " . ($board->user_id == auth()->id() ? 'yes' : 'no'), 403);
        }

        return view('apps.whiteboard.editor', compact('board'));
    }

    public function save(Request $request, AppsWhiteboard $board)
    {
        $hasAccess = ($board->user_id == auth()->id()) 
                  || (auth()->user()->user_type === 'school_admin') 
                  || (auth()->user()->can('whiteboard.manage'));

        if (!$hasAccess) {
            Log::error('Whiteboard access denied [save]', [
                'board_id' => $board->id,
                'board_user_id' => $board->user_id,
                'auth_id' => auth()->id(),
                'auth_user_type' => auth()->user()->user_type,
                'can_manage' => auth()->user()->can('whiteboard.manage'),
            ]);
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $request->validate([
            'board_data' => 'nullable|string',
            'name'       => 'nullable|string|max:255',
            'thumbnail'  => 'nullable|string',
        ]);

        $updateData = [];
        if ($request->has('board_data')) {
            $updateData['board_data'] = $request->board_data;
        }
        if ($request->has('name') && !empty($request->name)) {
            $updateData['name'] = $request->name;
        }
        if ($request->has('thumbnail')) {
            $updateData['thumbnail'] = $request->thumbnail;
        }

        $board->update($updateData);

        return response()->json(['success' => true]);
    }

    public function togglePublic(Request $request, AppsWhiteboard $board)
    {
        $hasAccess = ($board->user_id == auth()->id()) 
                  || (auth()->user()->user_type === 'school_admin') 
                  || (auth()->user()->can('whiteboard.manage'));

        if (!$hasAccess) {
            Log::error('Whiteboard access denied [togglePublic]', [
                'board_id' => $board->id,
                'board_user_id' => $board->user_id,
                'auth_id' => auth()->id(),
                'auth_user_type' => auth()->user()->user_type,
                'can_manage' => auth()->user()->can('whiteboard.manage'),
            ]);
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $board->update(['is_public' => $request->is_public ? true : false]);

        return response()->json(['success' => true, 'is_public' => $board->is_public]);
    }

    public function delete(AppsWhiteboard $board)
    {
        $hasAccess = ($board->user_id == auth()->id()) 
                  || (auth()->user()->user_type === 'school_admin') 
                  || (auth()->user()->can('whiteboard.manage'));

        if (!$hasAccess) {
            Log::error('Whiteboard access denied [delete]', [
                'board_id' => $board->id,
                'board_user_id' => $board->user_id,
                'auth_id' => auth()->id(),
                'auth_user_type' => auth()->user()->user_type,
                'can_manage' => auth()->user()->can('whiteboard.manage'),
            ]);
            abort(403);
        }

        $board->delete();
        return redirect()->route('school.apps.whiteboard.index')->with('success', 'Board deleted successfully.');
    }

    public function share(string $uuid)
    {
        $board = AppsWhiteboard::where('uuid', $uuid)->firstOrFail();

        if (!$board->is_public) {
            abort(403, 'This whiteboard is not currently shared publicly.');
        }

        return view('apps.whiteboard.share', compact('board'));
    }

    public function getData($uuid)
    {
        $board = AppsWhiteboard::where('uuid', $uuid)->first();
        
        if (!$board || !$board->is_public) {
            return response()->json(['error' => 'Not found or not public'], 404);
        }

        return response()->json([
            'board_data' => $board->board_data,
            'updated_at' => $board->updated_at->toIso8601String(),
        ]);
    }
}
