<?php

declare(strict_types=1);

namespace App\Apps\Tools\Whiteboard;

use App\Apps\Core\BaseTool;

class WhiteboardTool extends BaseTool
{
    public function key(): string
    {
        return 'digital_whiteboard';
    }

    public function name(): string
    {
        return 'Digital Whiteboard';
    }

    public function description(): string
    {
        return 'Create, save, and share digital whiteboards for teaching and planning using Excalidraw.';
    }

    public function icon(): string
    {
        return 'fas fa-chalkboard-teacher';
    }

    public function route(): string
    {
        return 'school.apps.whiteboard.index';
    }

    public function roles(): array
    {
        return ['school_admin', 'teacher', 'receptionist']; // Roles allowed to create boards
    }

    /** Must be a key from config/apps.php — anything else falls out of every gallery filter. */
    public function category(): string
    {
        return 'academic';
    }
}
