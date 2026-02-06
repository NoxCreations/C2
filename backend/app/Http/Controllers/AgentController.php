<?php

namespace App\Http\Controllers;

use App\Services\AgentService;
use Illuminate\Http\Request;

class AgentController extends Controller
{
    protected AgentService $agentService;

    public function __construct(AgentService $agentService)
    {
        $this->agentService = $agentService;
    }

    public function register(Request $request)
    {
        return $this->agentService->registerAgent($request);
    }

    public function create(Request $request)
    {
        return $this->agentService->createAgent($request);
    }

    public function checkin(Request $request)
    {
        return $this->agentService->checkin($request);
    }

    public function index(Request $request)
    {
        return $this->agentService->getAllAgents($request);
    }

    public function show($uuid, Request $request)
    {
        return $this->agentService->getAgentByUuid($uuid, $request);
    }

    public function update(Request $request, $uuid)
    {
        return $this->agentService->updateAgent($request, $uuid);
    }

    public function destroy($uuid)
    {
        return $this->agentService->deleteAgent($uuid);
    }

    public function getMetadata($uuid)
    {
        return $this->agentService->getAgentMetadata($uuid);
    }

    public function setMetadata(Request $request, $uuid)
    {
        return $this->agentService->setAgentMetadata($request, $uuid);
    }

    public function heartbeats($uuid)
    {
        return $this->agentService->getLastSeen($uuid);
    }
}
