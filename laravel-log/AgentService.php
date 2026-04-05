<?php

// app/Services/AgentService.php

namespace App\Services;

use Jenssegers\Agent\Agent;

class AgentService
{
    protected $agent;

    public function __construct()
    {
        $this->agent = new Agent();
    }

    public function getAgent($request)
    {
        return [
            'device' => $this->agent->isMobile() ? 'mobile' : 'desktop',
            'platform' => $this->agent->platform(),
            'platform_version' => $this->agent->version($this->agent->platform()),
            'browser' => $this->agent->browser(),
            'browser_version' => $this->agent->version($this->agent->browser()),
        ];
    }
}
