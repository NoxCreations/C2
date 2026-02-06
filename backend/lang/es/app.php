<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Líneas de Idioma de la Aplicación
    |--------------------------------------------------------------------------
    |
    | Las siguientes líneas de idioma se utilizan en toda la aplicación.
    |
    */

    // Navegación
    'nav' => [
        'dashboard' => 'Panel de Control',
        'agents' => 'Agentes',
        'commands' => 'Comandos',
        'settings' => 'Configuración',
        'logout' => 'Cerrar Sesión',
    ],

    // Panel de Control
    'dashboard' => [
        'title' => 'C2 Comando y Control',
        'subtitle' => 'Plataforma Profesional de Gestión de Agentes',
        'active_agents' => 'Agentes Activos',
        'pending_commands' => 'Comandos Pendientes',
        'system_status' => 'Estado del Sistema',
        'uptime' => 'Tiempo Activo',
        'connected' => 'Conectados',
        'queued' => 'En Cola',
        'recent_activity' => 'Actividad Reciente de Comandos',
        'no_recent_commands' => 'No hay comandos recientes',
        'refresh' => 'Actualizar',
        'view_all_agents' => 'Ver Todos los Agentes',
    ],

    // Agentes
    'agents' => [
        'title' => 'Gestión de Agentes',
        'subtitle' => 'Monitorear y controlar agentes conectados',
        'create_agent' => 'Crear Agente',
        'total_agents' => 'Total de Agentes',
        'active' => 'Activos',
        'offline' => 'Desconectados',
        'lost' => 'Perdidos',
        'no_agents' => 'No se encontraron agentes',
        'no_agents_desc' => 'Inicia un agente para verlo aquí',
        'hostname' => 'Nombre del Host',
        'ip_address' => 'Dirección IP',
        'platform' => 'Plataforma',
        'status' => 'Estado',
        'last_seen' => 'Última Vez Visto',
        'actions' => 'Acciones',
        'delete_confirm' => '¿Estás seguro de que quieres eliminar el agente ":hostname"?',
    ],

    // Comandos
    'commands' => [
        'execute' => 'Ejecutar Comando',
        'execute_btn' => 'Ejecutar',
        'executing' => 'Ejecutando...',
        'target_agent' => 'Agente Objetivo',
        'command' => 'Comando',
        'command_placeholder' => 'Ingresa el comando (ej: whoami, ipconfig, ls -la)',
        'press_enter' => 'Presiona Enter o haz clic en Ejecutar',
        'success' => 'Éxito',
        'error' => 'Error',
        'queued_success' => 'Comando en cola exitosamente. El agente lo ejecutará en el próximo latido.',
        'execution_failed' => 'Error al ejecutar el comando',
        'history' => 'Historial de Comandos',
        'view_history' => 'Historial',
        'no_history' => 'No se han ejecutado comandos aún',
        'no_history_desc' => 'Ejecuta un comando para verlo aquí',
        'executed_at' => 'Ejecutado En',
        'executed_by' => 'Por',
        'output' => 'Salida',
        'user' => 'Usuario',
        'agent' => 'Agente',
    ],

    // Modal de Crear Agente
    'create_agent' => [
        'title' => 'Crear Nuevo Agente',
        'name_label' => 'Nombre del Agente (Opcional)',
        'name_placeholder' => 'ej: Mi Agente de PC',
        'name_help' => 'Un nombre amigable para este agente',
        'notes_label' => 'Notas (Opcional)',
        'notes_placeholder' => 'Notas adicionales sobre este agente...',
        'creating' => 'Creando...',
        'create' => 'Crear Agente',
        'success_title' => '¡Agente Creado Exitosamente!',
        'success_message' => 'Copia el UUID a continuación y configúralo en tu agente de PC.',
        'uuid_label' => 'UUID del Agente',
        'copy' => 'Copiar',
        'next_steps' => 'Próximos Pasos:',
        'step_1' => 'Copia el UUID de arriba',
        'step_2' => 'Configúralo en tu agente de PC',
        'step_3' => 'Inicia el agente - aparecerá como "activo" una vez conectado',
    ],

    // Común
    'common' => [
        'cancel' => 'Cancelar',
        'close' => 'Cerrar',
        'save' => 'Guardar',
        'delete' => 'Eliminar',
        'edit' => 'Editar',
        'loading' => 'Cargando...',
        'never' => 'Nunca',
        'just_now' => 'Justo ahora',
        'minutes_ago' => 'hace :count minutos',
        'hours_ago' => 'hace :count horas',
        'days_ago' => 'hace :count días',
        'unknown' => 'Desconocido',
        'system' => 'Sistema',
        'copied' => '¡Copiado al portapapeles!',
    ],

    // Estado
    'status' => [
        'active' => 'Activo',
        'offline' => 'Desconectado',
        'lost' => 'Perdido',
        'pending' => 'Pendiente',
        'executed' => 'Ejecutado',
        'failed' => 'Fallido',
    ],

    // Mensajes
    'messages' => [
        'success' => 'Operación completada exitosamente',
        'error' => 'Ocurrió un error',
        'not_found' => 'Recurso no encontrado',
        'unauthorized' => 'Acceso no autorizado',
        'validation_error' => 'Por favor verifica tu entrada',
    ],
];
