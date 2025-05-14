<?php

namespace App\Constants;

class RouteConstants
{
    // Auth Routes
    const REGISTER = '/register';

    const LOGIN = '/login';

    const LOGOUT = '/logout';

    const LOGOUT_ALL_SESSIONS = '/logoutAllSessions';

    const FORGOT_PASSWORD = '/forgot-password';

    const RESET_PASSWORD = '/reset-password';

    const VERIFY_EMAIL = '/verify/email';

    const VERIFY_EMAIL_CONFIRM = '/verify/email/confirm';

    const VERIFY_PHONE = '/verify/phone';

    const VERIFY_PHONE_CONFIRM = '/verify/phone/confirm';

    // User Routes
    const USERS = '/users';

    const USERS_EXPORT = '/users/export';

    const USERS_ME = '/users/me';

    const USERS_DETAIL = '/users/{id}';

    const USERS_CREATE = '/users';

    const USERS_UPDATE = '/users/{id}';

    const USERS_PATCH = '/users/{id}';

    const USERS_DESTROY = '/users/{id}';

    const USERS_AVATAR = '/users/{id}/avatar';

    const USERS_DISABLE = '/users/{id}/disable';

    const USERS_ENABLE = '/users/{id}/enable';

    const USERS_BULK = '/users/bulk';

    const USERS_ADMIN_CHECK = '/users/is_admin';

    // Error Routes
    const ERRORS = '/errors';

    const ERROR_DETAIL = '/errors/{id}';

    const ERROR_CREATE = '/errors';

    const ERROR_UPDATE = '/errors/{id}';

    const ERROR_PATCH = '/errors/{id}';

    const ERROR_DELETE = '/errors/{id}';

    // Post Routes
    const POSTS = '/posts';

    const POST_DETAIL = '/posts/{id}';

    const POST_CREATE = '/posts';

    const POST_UPADTE = '/posts/{id}';

    const POST_PATCH = '/posts/{id}';

    const POST_DELETE = '/posts/{id}';

    // Agent Routes

    const AGENT_REGISTER = '/agent/register';

    const AGENT_CHECKIN = '/agent/checkin';

    const AGENT_LIST = '/agent';

    const AGENT_DETAIL = '/agent/{uuid}';

    const AGENT_UPDATE = '/agent/{uuid}';

    const AGENT_DELETE = '/agent/{uuid}';

    const AGENT_METADATA_GET = 'agents/{uuid}/metadata';

    const AGENT_METADATA_SET = 'agents/{uuid}/metadata';

    const AGENT_HEARTBEAT_GET = 'agents/{uuid}/heartbeat';

    // Command Routes

    const COMMAND_SEND = '/commands/send';

    const COMMAND_RESULT = '/commands/result';

    const COMMAND_HISTORY = '/commands/{uuid}';

    const COMMAND_SHOW = '/commands/detail/{id}';
}
