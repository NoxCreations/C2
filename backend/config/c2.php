<?php

return [

    'broadcast' => [

        /*
        | Maximum number of agents one broadcast may target. Keeps an empty
        | filter (which means "every agent") from silently fanning out to a
        | whole fleet. Dry runs are always allowed so the fan-out can be
        | inspected before narrowing it.
        */
        'max_targets' => (int) env('C2_BROADCAST_MAX_TARGETS', 500),

        /*
        | Only agents seen within this many minutes can receive a broadcast.
        | Commands expire after 15 minutes on the agent's next heartbeat
        | (AgentController::heartbeat), so queuing to a silent agent only
        | creates a false failure. 0 disables the freshness check.
        */
        'freshness_minutes' => (int) env('C2_BROADCAST_FRESHNESS_MINUTES', 15),

        /*
        | Maximum pending/sent commands an agent may already hold before a
        | broadcast skips it, so a long-running script cannot pile up behind
        | a queue of new ones. 0 disables the cap.
        */
        'max_queue_per_agent' => (int) env('C2_BROADCAST_MAX_QUEUE_PER_AGENT', 25),

    ],

];
