<?php

namespace App\Http\Controllers;

use App\Services\CommandService;
use Illuminate\Http\Request;

class CommandController extends Controller
{
    protected $commandService;

    public function __construct(CommandService $commandService)
    {
        $this->commandService = $commandService;
    }

    public function send(Request $request)
    {
        return $this->commandService->sendCommand($request);
    }

    public function result(Request $request)
    {
        return $this->commandService->submitCommandResult($request);
    }

    public function history(string $uuid)
    {
        return $this->commandService->getAgentCommandHistory($uuid);
    }

    public function status(int $id)
    {
        return $this->commandService->getCommandStatus($id);
    }
}
